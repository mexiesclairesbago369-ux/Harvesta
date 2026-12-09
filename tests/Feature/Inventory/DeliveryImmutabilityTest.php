<?php

namespace Tests\Feature\Inventory;

use App\Enums\AdjustmentReason;
use App\Models\Delivery;
use App\Models\DeliveryItem;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class DeliveryImmutabilityTest extends TestCase
{
    use RefreshDatabase;

    private const MESSAGE = 'Deliveries cannot be changed after saving. Use a stock adjustment instead.';

    public function test_delivery_cannot_be_updated_or_deleted(): void
    {
        $delivery = Delivery::factory()->create();

        try {
            $delivery->update(['reference' => 'CHANGED']);
            $this->fail('Update should throw');
        } catch (LogicException $e) {
            $this->assertSame(self::MESSAGE, $e->getMessage());
        }

        $this->expectException(LogicException::class);
        $delivery->delete();
    }

    public function test_delivery_item_cannot_be_updated_or_deleted(): void
    {
        $item = DeliveryItem::factory()->create();

        try {
            $item->update(['quantity' => 99]);
            $this->fail('Update should throw');
        } catch (LogicException $e) {
            $this->assertSame(self::MESSAGE, $e->getMessage());
        }

        $this->expectException(LogicException::class);
        $item->delete();
    }

    public function test_records_are_unchanged_after_refusal(): void
    {
        $delivery = Delivery::factory()->create(['reference' => 'DR-1']);

        try {
            $delivery->update(['reference' => 'DR-2']);
        } catch (LogicException) {
        }

        $this->assertSame('DR-1', $delivery->fresh()->reference);
    }

    public function test_stock_movements_are_append_only(): void
    {
        $product = Product::factory()->create(['stock_on_hand' => 0]);
        $admin = User::factory()->admin()->create();
        app(InventoryService::class)->adjustStock($product, 5, AdjustmentReason::CountCorrection, null, $admin);
        $movement = StockMovement::firstOrFail();

        try {
            $movement->update(['quantity_change' => 99]);
            $this->fail('Updating a stock movement should throw.');
        } catch (LogicException) {
        }

        try {
            $movement->delete();
            $this->fail('Deleting a stock movement should throw.');
        } catch (LogicException) {
        }

        $this->assertSame(5, StockMovement::firstOrFail()->quantity_change);
    }
}
