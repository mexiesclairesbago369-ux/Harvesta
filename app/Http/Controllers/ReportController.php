<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Queries\InventoryReport;
use App\Queries\SalesReport;
use App\Services\CreditService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Printable reports. Admin only (enforced by the route group). */
class ReportController extends Controller
{
    public function index(CreditService $credit): View
    {
        return view('reports.index', ['debtors' => $credit->customersWithBalances()]);
    }

    public function sales(Request $request): View
    {
        $report = SalesReport::forRange($request->query('from'), $request->query('to'));

        return view('reports.sales', ['from' => $report->from, 'to' => $report->to] + $report->build());
    }

    public function inventory(Request $request): View
    {
        $stock = in_array($request->query('stock'), ['low', 'out'], true) ? $request->query('stock') : 'all';
        $categoryId = is_numeric($request->query('category')) ? (int) $request->query('category') : null;
        $includeInactive = $request->boolean('inactive');

        return view('reports.inventory', (new InventoryReport($categoryId, $stock, $includeInactive))->build() + [
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'categoryId' => $categoryId,
            'stock' => $stock,
            'includeInactive' => $includeInactive,
        ]);
    }

    public function stockCard(Request $request): View
    {
        $products = Product::query()->with('category:id,name')->orderBy('name')->get(['id', 'name', 'sku', 'category_id']);
        $product = is_numeric($request->query('product')) ? Product::query()->with('category:id,name')->find((int) $request->query('product')) : null;
        $from = SalesReport::parseDate($request->query('from'));
        $to = SalesReport::parseDate($request->query('to'));

        $data = ['products' => $products->groupBy(fn (Product $p) => $p->category->name)->sortKeys(), 'product' => $product, 'from' => $from, 'to' => $to];

        if ($product) {
            $opening = $from
                ? (int) ($product->movements()->where('created_at', '<', $from->startOfDay())->orderByDesc('id')->value('balance_after') ?? 0)
                : 0;
            $movements = $product->movements()
                ->with(['delivery:id,reference', 'stockAdjustment', 'sale:id,number', 'user:id,name'])
                ->when($from, fn ($q) => $q->where('created_at', '>=', $from->startOfDay()))
                ->when($to, fn ($q) => $q->where('created_at', '<=', $to->endOfDay()))
                ->orderBy('id')
                ->get();

            $data += [
                'opening' => $opening,
                'movements' => $movements,
                'in' => $movements->where('quantity_change', '>', 0)->sum('quantity_change'),
                'out' => abs($movements->where('quantity_change', '<', 0)->sum('quantity_change')),
                'closing' => $movements->isNotEmpty() ? $movements->last()->balance_after : $opening,
            ];
        }

        return view('reports.stock-card', $data);
    }

    public function utang(CreditService $credit): View
    {
        $keys = ['current', '1_30', '31_60', '61_90', '90_plus'];
        $totals = array_fill_keys($keys, '0.00');

        // Small dataset (customers who owe money), so aging is computed per customer in PHP.
        $customers = $credit->customersWithBalances()->each(function (Customer $c) use ($credit, &$totals, $keys): void {
            $aging = $credit->aging($c);
            $c->setAttribute('aging', $aging);
            foreach ($keys as $key) {
                $totals[$key] = bcadd($totals[$key], $aging[$key], 2);
            }
        });

        return view('reports.utang', [
            'customers' => $customers,
            'totals' => $totals,
            'outstanding' => $customers->reduce(fn (string $c, Customer $x) => bcadd($c, (string) $x->getAttribute('balance'), 2), '0.00'),
            'overdueCount' => $customers->filter(fn (Customer $c) => $c->getAttribute('overdue'))->count(),
        ]);
    }
}
