<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Services\CreditService;
use Illuminate\View\View;

class PosController extends Controller
{
    public function __invoke(CreditService $credit): View
    {
        $this->authorize('create', Sale::class);

        $catalog = Product::query()
            ->active()
            ->orderBy('name')
            ->get()
            ->map(fn (Product $p): array => [
                'id' => $p->id,
                'name' => $p->name,
                'sku' => $p->sku,
                'brand' => $p->brand,
                'category_id' => $p->category_id,
                'unit' => strtolower($p->unit->label()),
                'unit_size' => $p->unit_size,
                'price' => (float) $p->selling_price,
                'stock' => (int) $p->stock_on_hand,
            ])
            ->values()
            ->all();

        // Only customers with a balance can be overdue.
        $overdueIds = $credit->customersWithBalances()
            ->filter(fn (Customer $c) => $c->getAttribute('overdue'))
            ->pluck('id')
            ->flip();

        $customers = Customer::query()
            ->withCreditTotals()
            ->orderBy('name')
            ->get()
            ->map(function (Customer $c) use ($overdueIds): array {
                $balance = $c->credit_balance;
                $remaining = bcsub((string) $c->credit_limit, $balance, 2);

                return [
                    'id' => $c->id,
                    'name' => $c->name,
                    'address' => $c->address,
                    'phone' => $c->phone,
                    'balance' => (float) $balance,
                    'limit' => (float) $c->credit_limit,
                    'remaining' => max((float) $remaining, 0.0),
                    'overdue' => $overdueIds->has($c->id),
                ];
            })
            ->values()
            ->all();

        return view('pos.index', [
            'catalog' => $catalog,
            'customers' => $customers,
            'creditDays' => (int) config('harvesta.credit_days'),
            'categories' => Category::ordered()->get(['id', 'name']),
        ]);
    }
}
