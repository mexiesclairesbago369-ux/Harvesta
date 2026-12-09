<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\MovementType;
use App\Enums\PaymentType;
use App\Enums\SaleStatus;
use App\Exceptions\InventoryException;
use App\Exceptions\SaleException;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Support\Money;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Str;

final class SaleService
{
    /** Largest amount a decimal(10,2) money column holds. */
    private const MAX_AMOUNT = '99999999.99';

    public function __construct(
        private readonly DatabaseManager $db,
        private readonly InventoryService $inventory,
        private readonly CreditService $credit,
    ) {}

    /**
     * Ring up a sale: validates under row locks, snapshots prices, takes stock out.
     *
     * @param  list<array{product_id: int|string, quantity: int}>  $lines
     * @param  array{type: string|PaymentType, amount_tendered?: mixed, gcash_reference?: string|null}  $payment
     *
     * @throws SaleException
     */
    public function checkout(User $cashier, array $lines, string|int|float $discount, array $payment, ?Customer $customer = null): Sale
    {
        $lines = $this->mergeLines($lines);
        $type = $payment['type'] instanceof PaymentType ? $payment['type'] : PaymentType::tryFrom((string) $payment['type']);

        if ($type === null) {
            throw new SaleException('Choose how the customer is paying.');
        }

        return $this->db->transaction(function () use ($cashier, $lines, $discount, $payment, $customer, $type): Sale {
            $ids = array_keys($lines);
            $products = Product::query()->whereKey($ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            if ($products->count() !== count($ids)) {
                throw new SaleException('One of the products in this sale no longer exists.');
            }

            $subtotal = '0.00';
            $priced = [];
            foreach ($lines as $productId => $quantity) {
                /** @var Product $product */
                $product = $products[$productId];

                if (! $product->is_active) {
                    throw new SaleException("{$product->name} is no longer sold.");
                }

                if ($product->stock_on_hand < $quantity) {
                    $stock = $product->stock_on_hand;
                    $unit = Str::plural(strtolower($product->unit->label()), $stock);

                    throw new SaleException("Only {$stock} {$unit} of {$product->name} left.");
                }

                $lineTotal = bcmul((string) $quantity, (string) $product->selling_price, 2);
                $subtotal = bcadd($subtotal, $lineTotal, 2);
                $priced[] = [$product, $quantity, $lineTotal];
            }

            $discountAmount = $this->validateDiscount($discount, $subtotal);
            $total = bcsub($subtotal, $discountAmount, 2);

            if (bccomp($total, self::MAX_AMOUNT, 2) === 1) {
                throw new SaleException('This sale is too large to record.');
            }

            $soldAt = now();
            $creditDueOn = null;

            if ($type === PaymentType::Utang) {
                $customer = $this->checkUtangLimit($customer, $total);
                $creditDueOn = $soldAt->copy()->startOfDay()->addDays((int) config('harvesta.credit_days'));
                $details = ['amount_tendered' => null, 'change_due' => null, 'gcash_reference' => null];
            } else {
                $details = $this->paymentDetails($type, $payment, $total);
            }

            $sale = Sale::create([
                'number' => 'HV-PENDING-'.Str::random(8), // replaced with the id-based number just below
                'customer_id' => $customer?->id,
                'sold_at' => $soldAt,
                'subtotal' => $subtotal,
                'discount' => $discountAmount,
                'total' => $total,
                'payment_type' => $type,
                'amount_tendered' => $details['amount_tendered'],
                'change_due' => $details['change_due'],
                'gcash_reference' => $details['gcash_reference'],
                'credit_due_on' => $creditDueOn,
                'status' => SaleStatus::Completed,
                'cashier_id' => $cashier->id,
            ]);
            $sale->number = 'HV-'.str_pad((string) $sale->id, 6, '0', STR_PAD_LEFT);
            $sale->save();

            foreach ($priced as [$product, $quantity, $lineTotal]) {
                $sale->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'unit_price' => $product->selling_price,
                    'unit_cost' => $product->cost_price,
                    'line_total' => $lineTotal,
                ]);

                try {
                    $this->inventory->recordMovement($product, -$quantity, MovementType::Sale, $cashier, ['sale_id' => $sale->id]);
                } catch (InventoryException $e) {
                    throw new SaleException($e->getMessage(), 0, $e);
                }
            }

            return $sale->fresh(['items.product']);
        });
    }

    /**
     * Void a sale (admin only): stock comes back through sale_void movements.
     *
     * @throws SaleException
     */
    public function void(Sale $sale, User $admin, string $reason): Sale
    {
        if (! $admin->isAdmin()) {
            throw new SaleException('Only an admin can void a sale.');
        }

        $reason = trim($reason);
        if ($reason === '') {
            throw new SaleException('Enter the reason for voiding this sale.');
        }

        return $this->db->transaction(function () use ($sale, $admin, $reason): Sale {
            $locked = Sale::query()->whereKey($sale->id)->lockForUpdate()->firstOrFail();

            if ($locked->isVoided()) {
                throw new SaleException('This sale is already voided.');
            }

            // An utang sale that payments already cover can't simply disappear from the balance:
            // the balance would go negative with no refund flow. Lock the customer against a payment racing in.
            if ($locked->payment_type === PaymentType::Utang && $locked->customer_id !== null) {
                $customer = Customer::query()->whereKey($locked->customer_id)->lockForUpdate()->firstOrFail();
                if (bccomp(bcsub($this->credit->balance($customer), (string) $locked->total, 2), '0', 2) === -1) {
                    throw new SaleException("Utang payments already cover part of this sale, so it can't be voided. Record a stock adjustment for any returned items instead.");
                }
            }

            $items = $locked->items()->get();
            $products = Product::query()->whereKey($items->pluck('product_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            foreach ($items as $item) {
                try {
                    $this->inventory->recordMovement($products[$item->product_id], $item->quantity, MovementType::SaleVoid, $admin, ['sale_id' => $locked->id]);
                } catch (InventoryException $e) {
                    throw new SaleException($e->getMessage(), 0, $e);
                }
            }

            $locked->forceFill([
                'status' => SaleStatus::Voided,
                'voided_at' => now(),
                'voided_by' => $admin->id,
                'void_reason' => $reason,
            ])->save();

            $sale->refresh();

            return $sale;
        });
    }

    /**
     * Validate quantities and merge duplicate products.
     *
     * @param  list<array<string, mixed>>  $lines
     * @return array<int, int> product_id => quantity
     *
     * @throws SaleException
     */
    private function mergeLines(array $lines): array
    {
        if ($lines === []) {
            throw new SaleException('Add at least one product to the sale.');
        }

        $merged = [];
        foreach ($lines as $line) {
            $quantity = $line['quantity'] ?? null;
            if (is_string($quantity) && ctype_digit($quantity)) {
                $quantity = (int) $quantity;
            }
            if (! is_int($quantity) || $quantity < 1) {
                throw new SaleException('Each item needs a quantity of at least 1.');
            }

            $productId = (int) ($line['product_id'] ?? 0);
            $merged[$productId] = ($merged[$productId] ?? 0) + $quantity;
        }

        return $merged;
    }

    /**
     * @throws SaleException
     */
    private function validateDiscount(string|int|float $discount, string $subtotal): string
    {
        if (! is_numeric($discount) || (float) $discount < 0) {
            throw new SaleException('Enter a discount of zero or more.');
        }

        $amount = number_format((float) $discount, 2, '.', '');
        if (bccomp($amount, $subtotal, 2) === 1) {
            throw new SaleException("The discount can't be more than the subtotal.");
        }

        return $amount;
    }

    /**
     * Lock the customer and refuse the sale if it would go over their utang limit.
     *
     * @throws SaleException
     */
    private function checkUtangLimit(?Customer $customer, string $total): Customer
    {
        if ($customer === null) {
            throw new SaleException('Choose the customer for this utang sale.');
        }

        // Locked so two utang sales cannot both slip under the limit.
        $locked = Customer::query()->whereKey($customer->id)->lockForUpdate()->first();
        if ($locked === null) {
            throw new SaleException('Choose the customer for this utang sale.');
        }

        $balance = $this->credit->balance($locked);
        if (bccomp(bcadd($balance, $total, 2), number_format((float) $locked->credit_limit, 2, '.', ''), 2) === 1) {
            throw new SaleException("This sale would put {$locked->name} over the utang limit. Remaining limit: ".Money::format($this->credit->remainingLimit($locked)).'.');
        }

        return $locked;
    }

    /**
     * @param  array<string, mixed>  $payment
     * @return array{amount_tendered: ?string, change_due: ?string, gcash_reference: ?string}
     *
     * @throws SaleException
     */
    private function paymentDetails(PaymentType $type, array $payment, string $total): array
    {
        if ($type === PaymentType::Gcash) {
            $reference = trim((string) ($payment['gcash_reference'] ?? ''));
            if ($reference === '') {
                throw new SaleException('Enter the GCash reference number.');
            }
            if (mb_strlen($reference) > 50) {
                throw new SaleException('The GCash reference number can be at most 50 characters.');
            }

            return ['amount_tendered' => null, 'change_due' => null, 'gcash_reference' => $reference];
        }

        $tendered = $payment['amount_tendered'] ?? null;
        if (! is_numeric($tendered)) {
            throw new SaleException('Enter the amount tendered.');
        }

        $tendered = number_format((float) $tendered, 2, '.', '');
        if (bccomp($tendered, self::MAX_AMOUNT, 2) === 1) {
            // Refuse rather than clamp: clamping would record the wrong change.
            throw new SaleException('The amount tendered is too large.');
        }
        if (bccomp($tendered, $total, 2) === -1) {
            throw new SaleException('Amount tendered is '.Money::format(bcsub($total, $tendered, 2)).' short.');
        }

        return [
            'amount_tendered' => $tendered,
            'change_due' => bcsub($tendered, $total, 2),
            'gcash_reference' => null,
        ];
    }
}
