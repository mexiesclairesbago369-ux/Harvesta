<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AdjustmentReason;
use App\Enums\MovementType;
use App\Exceptions\InventoryException;
use App\Models\Delivery;
use App\Models\Product;
use App\Models\StockAdjustment;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Str;

final class InventoryService
{
    /** Largest amount a decimal(10,2) money column holds. */
    private const MAX_AMOUNT = '99999999.99';

    public function __construct(private readonly DatabaseManager $db) {}

    /**
     * Receive a delivery: stock goes up, cost_price follows the latest unit cost.
     *
     * @param  array{reference: string, received_on: string|CarbonInterface, notes?: string|null}  $header
     * @param  list<array{product_id: int, quantity: int, unit_cost: numeric-string|float|int}>  $lines
     *
     * @throws InventoryException
     */
    public function receiveDelivery(Supplier $supplier, array $header, array $lines, User $user): Delivery
    {
        $lines = $this->validateDeliveryLines($lines);

        return $this->db->transaction(function () use ($supplier, $header, $lines, $user): Delivery {
            $ids = array_column($lines, 'product_id');
            $products = Product::query()->whereKey($ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            if ($products->count() !== count($ids)) {
                throw new InventoryException('One of the products in this delivery no longer exists.');
            }

            $total = '0.00';
            foreach ($lines as $i => $line) {
                $lines[$i]['line_cost'] = bcmul((string) $line['quantity'], $line['unit_cost'], 2);
                $total = bcadd($total, $lines[$i]['line_cost'], 2);
            }

            // Money columns are decimal(10,2); refuse rather than let the database reject it.
            if (bccomp($total, self::MAX_AMOUNT, 2) === 1) {
                throw new InventoryException('This delivery total is too large to record. Split it into smaller deliveries.');
            }

            $delivery = Delivery::create([
                'reference' => $header['reference'],
                'supplier_id' => $supplier->id,
                'received_on' => $header['received_on'],
                'total_cost' => $total,
                'notes' => $header['notes'] ?? null,
                'received_by' => $user->id,
            ]);

            foreach ($lines as $line) {
                $product = $products[$line['product_id']];

                $delivery->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $line['quantity'],
                    'unit_cost' => $line['unit_cost'],
                    'line_cost' => $line['line_cost'],
                ]);

                $product->forceFill(['cost_price' => $line['unit_cost']]);
                $this->recordMovement($product, $line['quantity'], MovementType::Delivery, $user, ['delivery_id' => $delivery->id]);
            }

            return $delivery->fresh('items');
        });
    }

    /**
     * Add or remove stock with a reason (damaged, count correction, ...).
     *
     * @throws InventoryException
     */
    public function adjustStock(Product $product, int $change, AdjustmentReason $reason, ?string $notes, User $user): StockAdjustment
    {
        if ($change === 0) {
            throw new InventoryException('Enter a quantity to add or remove.');
        }

        return $this->db->transaction(function () use ($product, $change, $reason, $notes, $user): StockAdjustment {
            $locked = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();

            $this->guardNotNegative($locked, $change);

            $adjustment = StockAdjustment::create([
                'product_id' => $locked->id,
                'quantity_change' => $change,
                'reason' => $reason,
                'notes' => $notes,
                'created_by' => $user->id,
            ]);

            $this->recordMovement($locked, $change, MovementType::Adjustment, $user, ['stock_adjustment_id' => $adjustment->id]);

            $product->refresh();

            return $adjustment;
        });
    }

    /**
     * Call inside a transaction with the product locked (lockForUpdate).
     * This is the only place stock_on_hand changes.
     *
     * @param  array{delivery_id?: int, stock_adjustment_id?: int, sale_id?: int}  $links
     *
     * @throws InventoryException
     */
    public function recordMovement(Product $lockedProduct, int $change, MovementType $type, User $user, array $links = []): StockMovement
    {
        $this->guardNotNegative($lockedProduct, $change);

        $balance = $lockedProduct->stock_on_hand + $change;
        $lockedProduct->forceFill(['stock_on_hand' => $balance])->save();

        return StockMovement::create([
            'product_id' => $lockedProduct->id,
            'type' => $type,
            'quantity_change' => $change,
            'balance_after' => $balance,
            'user_id' => $user->id,
        ] + $links);
    }

    private function guardNotNegative(Product $product, int $change): void
    {
        $stock = $product->stock_on_hand;

        if ($stock + $change < 0) {
            $unit = Str::plural(strtolower($product->unit->label()), $stock);

            throw new InventoryException("Only {$stock} {$unit} in stock, so you can remove at most {$stock}.");
        }
    }

    /**
     * @param  list<array<string, mixed>>  $lines
     * @return list<array{product_id: int, quantity: int, unit_cost: string}>
     *
     * @throws InventoryException
     */
    private function validateDeliveryLines(array $lines): array
    {
        if ($lines === []) {
            throw new InventoryException('Add at least one product to the delivery.');
        }

        $clean = [];
        $seen = [];
        foreach ($lines as $line) {
            $quantity = $line['quantity'] ?? null;
            if (! is_int($quantity) || $quantity < 1) {
                throw new InventoryException('Each line needs a quantity of at least 1.');
            }

            $cost = $line['unit_cost'] ?? null;
            if (! is_numeric($cost) || (float) $cost < 0) {
                throw new InventoryException('Each line needs a unit cost of zero or more.');
            }

            $productId = (int) ($line['product_id'] ?? 0);
            if (isset($seen[$productId])) {
                throw new InventoryException('Each product can appear only once in a delivery.');
            }
            $seen[$productId] = true;

            $clean[] = [
                'product_id' => $productId,
                'quantity' => $quantity,
                'unit_cost' => number_format((float) $cost, 2, '.', ''),
            ];
        }

        return $clean;
    }
}
