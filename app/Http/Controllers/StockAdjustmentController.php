<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\AdjustmentReason;
use App\Exceptions\InventoryException;
use App\Http\Requests\StoreStockAdjustmentRequest;
use App\Models\Product;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StockAdjustmentController extends Controller
{
    public function create(Product $product): View
    {
        $this->authorize('adjustStock', $product);

        return view('stock-adjustments.create', [
            'product' => $product,
            'reasons' => AdjustmentReason::options(),
        ]);
    }

    public function store(StoreStockAdjustmentRequest $request, Product $product, InventoryService $inventory): RedirectResponse
    {
        $data = $request->validated();
        $change = (int) $data['quantity'] * ($data['direction'] === 'remove' ? -1 : 1);

        try {
            $inventory->adjustStock(
                $product,
                $change,
                AdjustmentReason::from($data['reason']),
                $data['notes'] ?? null,
                $request->user(),
            );
        } catch (InventoryException $e) {
            return back()->withInput()->withErrors(['quantity' => $e->getMessage()]);
        }

        // adjustStock() refreshes $product, so stock_on_hand is the new balance.
        $unit = Str::plural(strtolower($product->unit->label()), $product->stock_on_hand);

        return redirect()->route('products.show', $product)
            ->with('success', "Stock adjusted. New balance: {$product->stock_on_hand} {$unit}.");
    }
}
