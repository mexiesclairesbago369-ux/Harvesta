<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use App\Exceptions\CreditException;
use App\Models\CreditPayment;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Collection;

/**
 * Utang (store credit) rules. The balance is always derived, never stored:
 * completed utang sales minus credit payments.
 *
 * Payments are applied FIFO: they pay off the oldest utang sale first, then the
 * next, and so on. That is computed in PHP (see openSales) and drives overdue
 * status and the aging buckets.
 */
final class CreditService
{
    /** Largest amount a decimal(10,2) money column holds. */
    private const MAX_AMOUNT = '99999999.99';

    public function __construct(private readonly DatabaseManager $db) {}

    public function balance(Customer $customer): string
    {
        $utang = $customer->sales()->completed()->where('payment_type', PaymentType::Utang->value)->sum('total');
        $paid = $customer->creditPayments()->sum('amount');

        return bcsub($this->money($utang), $this->money($paid), 2);
    }

    public function remainingLimit(Customer $customer): string
    {
        $remaining = bcsub($this->money($customer->credit_limit), $this->balance($customer), 2);

        return bccomp($remaining, '0', 2) === -1 ? '0.00' : $remaining;
    }

    /**
     * @throws CreditException
     */
    public function recordPayment(
        Customer $customer,
        string|int|float $amount,
        PaymentMethod $method,
        ?string $reference,
        ?string $notes,
        User $user,
        ?CarbonInterface $paidAt = null,
    ): CreditPayment {
        if (! is_numeric($amount) || (float) $amount <= 0) {
            throw new CreditException('Enter an amount greater than zero.');
        }

        $amount = number_format((float) $amount, 2, '.', '');
        if ($amount === '0.00') {
            throw new CreditException('Enter an amount greater than zero.');
        }
        if (bccomp($amount, self::MAX_AMOUNT, 2) === 1) {
            throw new CreditException('That amount is too large to record.');
        }

        $reference = trim((string) $reference);
        if ($method === PaymentMethod::Gcash && $reference === '') {
            throw new CreditException('Enter the GCash reference number.');
        }
        if (mb_strlen($reference) > 50) {
            throw new CreditException('The reference number can be at most 50 characters.');
        }

        $notes = trim((string) $notes);

        return $this->db->transaction(function () use ($customer, $amount, $method, $reference, $notes, $user, $paidAt): CreditPayment {
            $locked = Customer::query()->whereKey($customer->id)->lockForUpdate()->firstOrFail();
            $balance = $this->balance($locked);

            if (bccomp($balance, '0', 2) <= 0) {
                throw new CreditException('This customer has no utang to pay.');
            }
            if (bccomp($amount, $balance, 2) === 1) {
                throw new CreditException("That's more than the utang balance of ".Money::format($balance).'.');
            }

            return CreditPayment::create([
                'customer_id' => $locked->id,
                'amount' => $amount,
                'method' => $method,
                'paid_at' => $paidAt ?? now(),
                'reference' => $reference !== '' ? $reference : null,
                'received_by' => $user->id,
                'notes' => $notes !== '' ? $notes : null,
            ]);
        });
    }

    /**
     * Completed utang sales that still have an unpaid remainder, oldest first.
     *
     * @return Collection<int, array{sale: Sale, remaining: string, due_on: CarbonInterface|null}>
     */
    public function openSales(Customer $customer): Collection
    {
        return $this->allocate(
            $customer->utangSales()->get(),
            $this->money($customer->creditPayments()->sum('amount')),
        );
    }

    public function overdueSince(Customer $customer, ?CarbonInterface $today = null): ?CarbonInterface
    {
        return $this->oldestOverdue($this->openSales($customer), $today);
    }

    public function isOverdue(Customer $customer, ?CarbonInterface $today = null): bool
    {
        return $this->overdueSince($customer, $today) !== null;
    }

    /**
     * Unpaid utang by days past due: current, 1_30, 31_60, 61_90, 90_plus.
     *
     * @return array{current: string, '1_30': string, '31_60': string, '61_90': string, '90_plus': string}
     */
    public function aging(Customer $customer, ?CarbonInterface $today = null): array
    {
        $today = ($today ?? now())->copy()->startOfDay();
        $buckets = ['current' => '0.00', '1_30' => '0.00', '31_60' => '0.00', '61_90' => '0.00', '90_plus' => '0.00'];

        foreach ($this->openSales($customer) as $open) {
            $days = $this->daysPastDue($open['due_on'], $today);
            $key = match (true) {
                $days <= 0 => 'current',
                $days <= 30 => '1_30',
                $days <= 60 => '31_60',
                $days <= 90 => '61_90',
                default => '90_plus',
            };
            $buckets[$key] = bcadd($buckets[$key], $open['remaining'], 2);
        }

        return $buckets;
    }

    /**
     * Chronological utang sales (debit) and payments (credit) with a running balance.
     *
     * @return Collection<int, array{date: CarbonInterface, type: string, description: string, debit: string, credit: string, balance: string, model: Sale|CreditPayment}>
     */
    public function statement(Customer $customer): Collection
    {
        $rows = collect();

        foreach ($customer->utangSales()->get() as $sale) {
            $rows->push(['date' => $sale->sold_at, 'type' => 'sale', 'order' => 0, 'id' => $sale->id,
                'description' => "Sale {$sale->number}", 'debit' => $this->money($sale->total), 'credit' => '0.00', 'model' => $sale]);
        }
        foreach ($customer->creditPayments()->get() as $payment) {
            $rows->push(['date' => $payment->paid_at, 'type' => 'payment', 'order' => 1, 'id' => $payment->id,
                'description' => "Payment ({$payment->method->label()})", 'debit' => '0.00', 'credit' => $this->money($payment->amount), 'model' => $payment]);
        }

        $running = '0.00';

        return $rows
            ->sortBy([['date', 'asc'], ['order', 'asc'], ['id', 'asc']])
            ->values()
            ->map(function (array $row) use (&$running): array {
                $running = bcsub(bcadd($running, $row['debit'], 2), $row['credit'], 2);
                unset($row['order'], $row['id']);
                $row['balance'] = $running;

                return $row;
            });
    }

    /**
     * Customers who owe money, overdue first and then by balance. Each is annotated
     * with balance, overdue, oldest_due_on and days_overdue.
     *
     * @return Collection<int, Customer>
     */
    public function customersWithBalances(?CarbonInterface $today = null): Collection
    {
        $startOfToday = ($today ?? now())->copy()->startOfDay();

        return Customer::query()
            ->withCreditTotals()
            ->with('utangSales')
            ->whereHas('sales', fn ($q) => $q->completed()->where('payment_type', PaymentType::Utang->value))
            ->get()
            ->filter(fn (Customer $c) => bccomp($c->credit_balance, '0', 2) === 1)
            ->each(function (Customer $c) use ($startOfToday): void {
                $open = $this->allocate($c->utangSales, $this->money($c->getAttribute('paid_total')));
                $oldest = $this->oldestOverdue($open, $startOfToday);

                $c->setAttribute('balance', $c->credit_balance);
                $c->setAttribute('overdue', $oldest !== null);
                $c->setAttribute('oldest_due_on', $oldest);
                $c->setAttribute('days_overdue', $oldest ? $this->daysPastDue($oldest, $startOfToday) : 0);
            })
            ->sort(fn (Customer $a, Customer $b): int => $b->getAttribute('overdue') <=> $a->getAttribute('overdue')
                ?: bccomp((string) $b->getAttribute('balance'), (string) $a->getAttribute('balance'), 2)
                ?: $a->id <=> $b->id)
            ->values();
    }

    /**
     * Apply payments to the oldest sales first.
     *
     * @param  iterable<Sale>  $sales  oldest first
     * @return Collection<int, array{sale: Sale, remaining: string, due_on: CarbonInterface|null}>
     */
    private function allocate(iterable $sales, string $paid): Collection
    {
        $open = collect();

        foreach ($sales as $sale) {
            $total = $this->money($sale->total);

            if (bccomp($paid, $total, 2) >= 0) {
                $paid = bcsub($paid, $total, 2);

                continue;
            }

            $open->push(['sale' => $sale, 'remaining' => bcsub($total, $paid, 2), 'due_on' => $sale->credit_due_on]);
            $paid = '0.00';
        }

        return $open;
    }

    /**
     * Due date of the oldest open sale that is past due, or null.
     *
     * @param  Collection<int, array{sale: Sale, remaining: string, due_on: CarbonInterface|null}>  $open
     */
    private function oldestOverdue(Collection $open, ?CarbonInterface $today): ?CarbonInterface
    {
        $today = ($today ?? now())->copy()->startOfDay();

        return $open
            ->pluck('due_on')
            ->filter(fn (?CarbonInterface $due) => $due !== null && $due->copy()->startOfDay()->lt($today))
            ->sortBy(fn (CarbonInterface $due) => $due->getTimestamp())
            ->first();
    }

    private function daysPastDue(?CarbonInterface $due, CarbonInterface $today): int
    {
        if ($due === null) {
            return 0;
        }

        return (int) $due->copy()->startOfDay()->diffInDays($today->copy()->startOfDay(), false);
    }

    private function money(mixed $value): string
    {
        return number_format((float) ($value ?? 0), 2, '.', '');
    }
}
