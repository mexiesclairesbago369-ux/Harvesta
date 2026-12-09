<?php

declare(strict_types=1);

namespace App\Queries;

use App\Enums\PaymentType;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Services\CreditService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Numbers for the admin dashboard. Everything is fetched with Eloquent and
 * bucketed in PHP collections (the datasets are small), so it is portable to
 * MySQL and SQLite. Voided sales are always excluded.
 */
final class DashboardMetrics
{
    private readonly CarbonImmutable $now;

    /** @var array<string, Collection<int, mixed>> */
    private array $cache = [];

    public function __construct(private readonly CreditService $credit, ?CarbonInterface $now = null)
    {
        $this->now = CarbonImmutable::instance($now ?? now());
    }

    /**
     * @return array<string, mixed>
     */
    public function kpis(): array
    {
        $monthSales = $this->salesBetween($this->now->startOfMonth(), $this->now);
        $todaySales = $monthSales->filter(fn (Sale $s) => $s->sold_at->isSameDay($this->now));

        $itemProfit = $this->itemsBetween($this->now->startOfMonth(), $this->now)
            ->reduce(fn (string $sum, SaleItem $i) => bcadd($sum, $i->lineProfit(), 2), '0.00');
        $discounts = $this->sum($monthSales, 'discount');

        $balances = $this->balances();
        $outstanding = $balances->reduce(fn (string $sum, $c) => bcadd($sum, (string) $c->getAttribute('balance'), 2), '0.00');

        // All products, active or not: stock on the shelf is inventory either way.
        $inventory = Product::query()->get(['id', 'stock_on_hand', 'cost_price'])
            ->reduce(fn (string $sum, Product $p) => bcadd($sum, bcmul((string) $p->cost_price, (string) $p->stock_on_hand, 2), 2), '0.00');

        return [
            'sales_today' => $this->sum($todaySales, 'total'),
            'transactions_today' => $todaySales->count(),
            'sales_month' => $this->sum($monthSales, 'total'),
            'gross_profit_month' => bcsub($itemProfit, $discounts, 2),
            'utang_outstanding' => $outstanding,
            'utang_overdue_count' => $balances->where('overdue', true)->count(),
            'inventory_value' => $inventory,
            'low_stock_count' => Product::query()->active()->lowStock()->count(),
            'out_of_stock_count' => Product::query()->active()->outOfStock()->count(),
        ];
    }

    /**
     * Last 12 months including the current one.
     *
     * @return list<array{label: string, sales: float, profit: float}>
     */
    public function monthlySeries(): array
    {
        $start = $this->now->startOfMonth()->subMonths(11);
        $sales = $this->salesBetween($start, $this->now)->groupBy(fn (Sale $s) => $s->sold_at->format('Y-m'));
        $items = $this->itemsBetween($start, $this->now)->groupBy(fn (SaleItem $i) => $i->sale->sold_at->format('Y-m'));

        $series = [];
        for ($m = $start; $m->lte($this->now); $m = $m->addMonth()) {
            $key = $m->format('Y-m');
            $monthSales = $sales->get($key, collect());
            $profit = ($items->get($key, collect()))
                ->reduce(fn (string $sum, SaleItem $i) => bcadd($sum, $i->lineProfit(), 2), '0.00');

            $series[] = [
                'label' => $m->format('M Y'),
                'sales' => (float) $this->sum($monthSales, 'total'),
                'profit' => (float) bcsub($profit, $this->sum($monthSales, 'discount'), 2),
            ];
        }

        return $series;
    }

    /**
     * Last 30 days including today.
     *
     * @return list<array{label: string, sales: float}>
     */
    public function dailySeries(): array
    {
        $start = $this->now->startOfDay()->subDays(29);
        $sales = $this->salesBetween($start, $this->now)->groupBy(fn (Sale $s) => $s->sold_at->format('Y-m-d'));

        $series = [];
        for ($d = $start; $d->lte($this->now); $d = $d->addDay()) {
            $series[] = [
                'label' => $d->format('M j'),
                'sales' => (float) $this->sum($sales->get($d->format('Y-m-d'), collect()), 'total'),
            ];
        }

        return $series;
    }

    /**
     * Revenue by category this month, largest first.
     *
     * @return list<array{label: string, value: float}>
     */
    public function categoryBreakdown(): array
    {
        return $this->itemsBetween($this->now->startOfMonth(), $this->now)
            ->groupBy(fn (SaleItem $i) => $i->product?->category?->name ?? 'Uncategorized')
            ->map(fn (Collection $rows, string $name) => ['label' => $name, 'value' => (float) $this->sum($rows, 'line_total')])
            ->sortByDesc('value')
            ->values()
            ->all();
    }

    /**
     * Top 10 products by revenue this month.
     *
     * @return list<array{label: string, value: float}>
     */
    public function topProducts(): array
    {
        return $this->itemsBetween($this->now->startOfMonth(), $this->now)
            ->groupBy('product_id')
            ->map(fn (Collection $rows) => ['label' => $this->productLabel($rows->first()->product), 'value' => (float) $this->sum($rows, 'line_total')])
            ->sortByDesc('value')
            ->take(10)
            ->values()
            ->all();
    }

    /**
     * @return list<array{label: string, value: float}>
     */
    public function paymentMix(): array
    {
        $sales = $this->salesBetween($this->now->startOfMonth(), $this->now)->groupBy(fn (Sale $s) => $s->payment_type->value);

        return collect(PaymentType::cases())
            ->map(fn (PaymentType $t) => ['label' => $t->label(), 'value' => (float) $this->sum($sales->get($t->value, collect()), 'total')])
            ->all();
    }

    /**
     * @return Collection<int, Product>
     */
    public function lowStockProducts(int $limit = 8): Collection
    {
        return Product::query()->active()->lowStock()
            ->orderBy('stock_on_hand')->orderBy('name')
            ->limit($limit)->get();
    }

    /**
     * @return Collection<int, Customer>
     */
    public function topUtangBalances(int $limit = 6): Collection
    {
        return $this->balances()->take($limit)->values();
    }

    /**
     * @return Collection<int, Sale>
     */
    public function recentSales(int $limit = 8): Collection
    {
        return Sale::query()->with('customer:id,name')
            ->orderByDesc('sold_at')->orderByDesc('id')
            ->limit($limit)->get();
    }

    public function hasSales(): bool
    {
        return Sale::query()->completed()->exists();
    }

    /**
     * @return Collection<int, Sale>
     */
    private function salesBetween(CarbonInterface $from, CarbonInterface $to): Collection
    {
        // Memoized: several widgets read the same range on one page load.
        return $this->cache['sales:'.$from->toIso8601String().'|'.$to->toIso8601String()] ??= Sale::query()->completed()->between($from, $to)
            ->get(['id', 'sold_at', 'total', 'discount', 'payment_type']);
    }

    /**
     * @return Collection<int, SaleItem>
     */
    private function itemsBetween(CarbonInterface $from, CarbonInterface $to): Collection
    {
        return $this->cache['items:'.$from->toIso8601String().'|'.$to->toIso8601String()] ??= SaleItem::query()
            ->whereHas('sale', fn ($q) => $q->completed()->between($from, $to))
            ->with(['sale:id,sold_at,discount', 'product:id,name,brand,unit_size,category_id', 'product.category:id,name'])
            ->get(['id', 'sale_id', 'product_id', 'quantity', 'unit_price', 'unit_cost', 'line_total']);
    }

    /**
     * @return Collection<int, Customer>
     */
    private function balances(): Collection
    {
        return $this->cache['balances'] ??= $this->credit->customersWithBalances($this->now);
    }

    /**
     * @param  Collection<int, mixed>  $rows
     */
    private function sum(Collection $rows, string $column): string
    {
        return $rows->reduce(fn (string $sum, $row) => bcadd($sum, (string) $row->{$column}, 2), '0.00');
    }

    /** Name, size and brand: the catalog has several sizes and brands of the same product. */
    private function productLabel(?Product $product): string
    {
        if ($product === null) {
            return 'Unknown product';
        }

        $label = trim($product->name.' '.$product->unit_size);

        return $product->brand ? "{$label} ({$product->brand})" : $label;
    }
}
