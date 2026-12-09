<?php

declare(strict_types=1);

namespace App\Queries;

use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Inventory report: stock, value at cost and retail value. Totals are summed in PHP
 * with bcmath.
 */
final class InventoryReport
{
    public function __construct(
        public readonly ?int $categoryId = null,
        public readonly string $stock = 'all',
        public readonly bool $includeInactive = false,
    ) {}

    /**
     * @return array{
     *     products: Collection<int, array{product: Product, stock_value: string, retail_value: string}>,
     *     stock_value: string,
     *     retail_value: string,
     *     low: int,
     *     out: int
     * }
     */
    public function build(): array
    {
        $products = Product::query()
            ->with('category:id,name')
            ->when(! $this->includeInactive, fn ($q) => $q->active())
            ->when($this->categoryId, fn ($q) => $q->where('category_id', $this->categoryId))
            ->when($this->stock === 'low', fn ($q) => $q->lowStock())
            ->when($this->stock === 'out', fn ($q) => $q->outOfStock())
            ->orderBy('name')
            ->get();

        $rows = $products->map(fn (Product $p): array => [
            'product' => $p,
            'stock_value' => bcmul((string) $p->cost_price, (string) $p->stock_on_hand, 2),
            'retail_value' => bcmul((string) $p->selling_price, (string) $p->stock_on_hand, 2),
        ]);

        return [
            'products' => $rows,
            'stock_value' => $rows->reduce(fn (string $c, array $r) => bcadd($c, $r['stock_value'], 2), '0.00'),
            'retail_value' => $rows->reduce(fn (string $c, array $r) => bcadd($c, $r['retail_value'], 2), '0.00'),
            // Low stock follows the app rule (at or below the reorder level), so it includes out of stock.
            'low' => $products->filter(fn (Product $p) => $p->stock_on_hand <= $p->reorder_level)->count(),
            'out' => $products->filter(fn (Product $p) => $p->stock_on_hand <= 0)->count(),
        ];
    }
}
