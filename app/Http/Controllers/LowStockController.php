<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\View\View;

class LowStockController extends Controller
{
    public function __invoke(): View
    {
        $this->authorize('viewAny', Product::class);

        $products = Product::query()
            ->with('category')
            ->active()
            ->lowStock()
            ->orderBy('stock_on_hand')
            ->orderBy('name')
            ->paginate(20);

        return view('stock.low', ['products' => $products]);
    }
}
