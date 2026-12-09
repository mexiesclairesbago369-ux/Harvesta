<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Exceptions\CreditException;
use App\Http\Requests\StoreCreditPaymentRequest;
use App\Models\Customer;
use App\Services\CreditService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CreditController extends Controller
{
    public function __construct(private readonly CreditService $credit) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Customer::class);

        $status = $request->query('status') === 'overdue' ? 'overdue' : 'all';
        $q = trim((string) $request->query('q', ''));

        $all = $this->credit->customersWithBalances();
        $outstanding = $all->reduce(fn (string $sum, Customer $c): string => bcadd($sum, (string) $c->getAttribute('balance'), 2), '0.00');
        $overdueCount = $all->filter(fn (Customer $c) => $c->getAttribute('overdue'))->count();

        $rows = $all
            ->when($status === 'overdue', fn ($rows) => $rows->filter(fn (Customer $c) => $c->getAttribute('overdue')))
            ->when($q !== '', fn ($rows) => $rows->filter(fn (Customer $c) => Str::contains(Str::lower($c->name), Str::lower($q))))
            ->values();

        $page = LengthAwarePaginator::resolveCurrentPage();
        $customers = new LengthAwarePaginator(
            $rows->forPage($page, 20)->values(),
            $rows->count(),
            20,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        return view('utang.index', [
            'customers' => $customers,
            'status' => $status,
            'q' => $q,
            'outstanding' => $outstanding,
            'customerCount' => $all->count(),
            'overdueCount' => $overdueCount,
        ]);
    }

    public function storePayment(StoreCreditPaymentRequest $request, Customer $customer): RedirectResponse
    {
        $data = $request->validated();

        try {
            $payment = $this->credit->recordPayment(
                $customer,
                $data['amount'],
                PaymentMethod::from($data['method']),
                $data['reference'] ?? null,
                $data['notes'] ?? null,
                $request->user(),
            );
        } catch (CreditException $e) {
            return redirect()->to(route('customers.show', $customer).'#pay')->withInput()->withErrors(['amount' => $e->getMessage()]);
        }

        return redirect()->route('customers.show', $customer)->with(
            'success',
            'Payment of '.Money::format($payment->amount).' recorded. New balance: '.Money::format($this->credit->balance($customer)).'.',
        );
    }

    public function statement(Customer $customer): View
    {
        $this->authorize('viewStatement', $customer);

        $rows = $this->credit->statement($customer);

        return view('customers.statement', [
            'customer' => $customer,
            'rows' => $rows,
            'balance' => $this->credit->balance($customer),
            'aging' => $this->credit->aging($customer),
            'overdue' => $this->credit->isOverdue($customer),
        ]);
    }
}
