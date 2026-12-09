<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\PaymentType;
use App\Enums\SaleStatus;
use App\Exceptions\SaleException;
use App\Http\Requests\StoreSaleRequest;
use App\Http\Requests\VoidSaleRequest;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\User;
use App\Services\SaleService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function __construct(private readonly SaleService $sales) {}

    public function store(StoreSaleRequest $request): RedirectResponse
    {
        $data = $request->validated();

        // Only ids and quantities go to the service; prices always come from the database.
        $lines = collect($data['lines'])
            ->map(fn (array $l): array => ['product_id' => (int) $l['product_id'], 'quantity' => (int) $l['quantity']])
            ->all();

        try {
            $sale = $this->sales->checkout(
                $request->user(),
                $lines,
                $data['discount'] ?? 0,
                [
                    'type' => $data['payment_type'],
                    'amount_tendered' => $data['amount_tendered'] ?? null,
                    'gcash_reference' => $data['gcash_reference'] ?? null,
                ],
                $data['payment_type'] === 'utang' ? Customer::find($data['customer_id'] ?? null) : null,
            );
        } catch (SaleException $e) {
            return back()->withInput()->withErrors(['sale' => $e->getMessage()]);
        }

        return redirect()->route('sales.receipt', $sale)->with('success', "Sale {$sale->number} completed.");
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Sale::class);

        $isAdmin = (bool) $request->user()?->isAdmin();
        $today = Carbon::today(config('app.timezone'));
        $from = $request->has('from') ? $this->parseDate($request->query('from')) : $today;
        $to = $request->has('to') ? $this->parseDate($request->query('to')) : $today;
        $paymentType = PaymentType::tryFrom((string) $request->query('payment_type'));
        $status = SaleStatus::tryFrom((string) $request->query('status'));
        $cashierId = $isAdmin && is_numeric($request->query('cashier')) ? (int) $request->query('cashier') : null;
        $term = trim((string) $request->query('q'));

        $filtered = fn () => Sale::query()
            ->between($from, $to)
            ->ofPaymentType($paymentType)
            ->forCashier($cashierId)
            ->search($term)
            ->when($status, fn ($q) => $q->where('status', $status->value));

        $sales = $filtered()
            ->with(['customer', 'cashier'])
            ->withCount('items')
            ->orderByDesc('sold_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        // Summary counts only completed sales within the filters.
        $completed = $filtered()->completed();
        $count = $completed->count();
        $sum = (string) $completed->sum('total');

        return view('sales.index', [
            'sales' => $sales,
            'summary' => [
                'total' => $sum,
                'count' => $count,
                'average' => $count > 0 ? bcdiv($sum, (string) $count, 2) : '0.00',
            ],
            'from' => $from?->toDateString(),
            'to' => $to?->toDateString(),
            'paymentType' => $paymentType?->value,
            'status' => $status?->value,
            'cashierId' => $cashierId,
            'term' => $term,
            'cashiers' => $isAdmin ? User::query()->orderBy('name')->pluck('name', 'id')->all() : [],
            'hasAny' => Sale::query()->exists(),
            'filtersActive' => ! ($from?->isSameDay($today) && $to?->isSameDay($today))
                || $paymentType !== null || $status !== null || $cashierId !== null || $term !== '',
        ]);
    }

    public function show(Sale $sale): View
    {
        $this->authorize('view', $sale);

        return view('sales.show', [
            'sale' => $sale->load(['items.product', 'customer', 'cashier', 'voidedBy']),
        ]);
    }

    public function receipt(Request $request, Sale $sale): View
    {
        $this->authorize('view', $sale);

        return view('sales.receipt', [
            'sale' => $sale->load(['items.product', 'customer', 'cashier']),
            'format' => $request->query('format') === 'a4' ? 'a4' : '80mm',
        ]);
    }

    public function void(VoidSaleRequest $request, Sale $sale): RedirectResponse
    {
        try {
            $this->sales->void($sale, $request->user(), $request->validated('reason'));
        } catch (SaleException $e) {
            return back()->withErrors(['reason' => $e->getMessage()]);
        }

        return redirect()->route('sales.show', $sale)->with('success', "Sale {$sale->number} voided. Stock has been restored.");
    }

    private function parseDate(mixed $value): ?Carbon
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            $date = Carbon::createFromFormat('!Y-m-d', $value, config('app.timezone'));
        } catch (\Throwable) {
            return null;
        }

        return $date->toDateString() === $value ? $date : null;
    }
}
