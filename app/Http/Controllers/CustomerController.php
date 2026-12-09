<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Exceptions\DeletionBlockedException;
use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\UpdateCustomerRequest;
use App\Models\Customer;
use App\Services\ContactDeletionService;
use App\Services\CreditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Customer::class);

        $q = trim((string) $request->query('q', ''));
        $customers = Customer::query()->withCreditTotals()->search($q)->orderBy('name')->paginate(20)->withQueryString();

        return view('customers.index', [
            'customers' => $customers,
            'q' => $q,
            'hasAny' => $q !== '' ? Customer::query()->exists() : $customers->total() > 0,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Customer::class);

        return view('customers.create', ['customer' => new Customer]);
    }

    public function store(StoreCustomerRequest $request): RedirectResponse
    {
        $customer = Customer::create($this->data($request->validated()));

        return redirect()->route('customers.show', $customer)->with('success', 'Customer added.');
    }

    public function show(Customer $customer, CreditService $credit): View
    {
        $this->authorize('view', $customer);

        $balance = $credit->balance($customer);
        $openSales = $credit->openSales($customer)->keyBy(fn (array $o) => $o['sale']->id);
        $today = now()->startOfDay();

        return view('customers.show', [
            'customer' => $customer,
            'balance' => $balance,
            'remaining' => $credit->remainingLimit($customer),
            'overdueSince' => $credit->overdueSince($customer),
            'aging' => $credit->aging($customer),
            'recentSales' => $customer->utangSales()->reorder()->latest('sold_at')->latest('id')->limit(10)->get(),
            'openSales' => $openSales,
            'today' => $today,
            'recentPayments' => $customer->creditPayments()->with('receivedBy')->latest('paid_at')->latest('id')->limit(10)->get(),
        ]);
    }

    public function edit(Customer $customer): View
    {
        $this->authorize('update', $customer);

        return view('customers.edit', ['customer' => $customer]);
    }

    public function update(UpdateCustomerRequest $request, Customer $customer): RedirectResponse
    {
        $customer->update($this->data($request->validated()));

        return redirect()->route('customers.show', $customer)->with('success', 'Changes saved.');
    }

    public function destroy(Customer $customer, ContactDeletionService $service): RedirectResponse
    {
        $this->authorize('delete', $customer);

        try {
            $service->delete($customer);
        } catch (DeletionBlockedException $e) {
            return redirect()->route('customers.show', $customer)->with('error', $e->getMessage());
        }

        return redirect()->route('customers.index')->with('success', 'Customer deleted.');
    }

    /**
     * A blank utang limit means "leave it alone" (the model default applies on create).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function data(array $data): array
    {
        if (($data['credit_limit'] ?? null) === null) {
            unset($data['credit_limit']);
        }

        return $data;
    }
}
