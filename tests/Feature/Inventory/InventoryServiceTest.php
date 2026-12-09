<?php

namespace Tests\Feature\Inventory;

use App\Enums\AdjustmentReason;
use App\Enums\MovementType;
use App\Exceptions\InventoryException;
use App\Models\Delivery;
use App\Models\Product;
use App\Models\StockAdjustment;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryServiceTest extends TestCase
{
    use RefreshDatabase;

    private InventoryService $service;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(InventoryService::class);
        $this->admin = User::factory()->admin()->create();
    }

    private function header(): array
    {
        return ['reference' => 'DR-1001', 'received_on' => '2026-12-06', 'notes' => 'Morning truck'];
    }

    public function test_delivery_increases_stock_updates_cost_and_writes_ledger(): void
    {
        $supplier = Supplier::factory()->create();
        $a = Product::factory()->create(['stock_on_hand' => 4, 'cost_price' => 100]);
        $b = Product::factory()->outOfStock()->create(['cost_price' => 10]);

        $delivery = $this->service->receiveDelivery($supplier, $this->header(), [
            ['product_id' => $a->id, 'quantity' => 10, 'unit_cost' => '120.50'],
            ['product_id' => $b->id, 'quantity' => 3, 'unit_cost' => 33.333],
        ], $this->admin);

        $this->assertSame(14, $a->fresh()->stock_on_hand);
        $this->assertSame(3, $b->fresh()->stock_on_hand);
        $this->assertSame('120.50', $a->fresh()->cost_price);
        $this->assertSame('33.33', $b->fresh()->cost_price);
        $this->assertSame('1304.99', $delivery->total_cost); // 1205.00 + 99.99
        $this->assertCount(2, $delivery->items);
        $this->assertSame($this->admin->id, $delivery->received_by);
        $this->assertSame('1205.00', $delivery->items->firstWhere('product_id', $a->id)->line_cost);

        $this->assertSame(2, StockMovement::count());
        $movement = StockMovement::where('product_id', $a->id)->firstOrFail();
        $this->assertSame(MovementType::Delivery, $movement->type);
        $this->assertSame(10, $movement->quantity_change);
        $this->assertSame(14, $movement->balance_after);
        $this->assertSame($delivery->id, $movement->delivery_id);
    }

    public function test_invalid_deliveries_are_refused_and_write_nothing(): void
    {
        $supplier = Supplier::factory()->create();
        $p = Product::factory()->create();
        $line = fn (array $o = []) => array_merge(['product_id' => $p->id, 'quantity' => 1, 'unit_cost' => '10'], $o);

        $cases = [
            ['Add at least one product to the delivery.', []],
            ['Each line needs a quantity of at least 1.', [$line(['quantity' => 0])]],
            ['Each line needs a quantity of at least 1.', [$line(['quantity' => -2])]],
            ['Each product can appear only once in a delivery.', [$line(), $line()]],
            ['Each line needs a unit cost of zero or more.', [$line(['unit_cost' => '-1'])]],
        ];

        foreach ($cases as [$message, $lines]) {
            try {
                $this->service->receiveDelivery($supplier, $this->header(), $lines, $this->admin);
                $this->fail("Expected: {$message}");
            } catch (InventoryException $e) {
                $this->assertSame($message, $e->getMessage());
            }
        }

        $this->assertSame(0, Delivery::count());
        $this->assertSame(0, StockMovement::count());
        $this->assertSame(10, $p->fresh()->stock_on_hand);
    }

    public function test_adjust_up_and_down_links_the_movement(): void
    {
        $p = Product::factory()->create(['stock_on_hand' => 10]);

        $down = $this->service->adjustStock($p, -4, AdjustmentReason::Damaged, 'Torn sacks', $this->admin);
        $this->assertSame(6, $p->fresh()->stock_on_hand);
        $this->assertSame(-4, $down->quantity_change);
        $this->assertSame(AdjustmentReason::Damaged, $down->reason);

        $up = $this->service->adjustStock($p, 5, AdjustmentReason::CountCorrection, null, $this->admin);
        $this->assertSame(11, $p->fresh()->stock_on_hand);

        $movement = $up->movement;
        $this->assertSame(MovementType::Adjustment, $movement->type);
        $this->assertSame($up->id, $movement->stock_adjustment_id);
        $this->assertSame(11, $movement->balance_after);
        $this->assertSame(5, $movement->quantity_change);
    }

    public function test_removing_more_than_in_stock_is_refused(): void
    {
        $p = Product::factory()->create(['stock_on_hand' => 3]);

        try {
            $this->service->adjustStock($p, -4, AdjustmentReason::Other, null, $this->admin);
            $this->fail('Expected refusal');
        } catch (InventoryException $e) {
            $this->assertSame('Only 3 sacks in stock, so you can remove at most 3.', $e->getMessage());
        }

        $this->assertSame(3, $p->fresh()->stock_on_hand);
        $this->assertSame(0, StockAdjustment::count());
        $this->assertSame(0, StockMovement::count());
    }

    public function test_zero_adjustment_is_refused(): void
    {
        $p = Product::factory()->create();

        $this->expectException(InventoryException::class);
        $this->expectExceptionMessage('Enter a quantity to add or remove.');
        $this->service->adjustStock($p, 0, AdjustmentReason::Other, null, $this->admin);
    }

    public function test_ledger_stays_consistent_over_a_mixed_sequence(): void
    {
        $supplier = Supplier::factory()->create();
        $a = Product::factory()->outOfStock()->create();
        $b = Product::factory()->outOfStock()->create();

        $this->service->receiveDelivery($supplier, $this->header(), [
            ['product_id' => $a->id, 'quantity' => 20, 'unit_cost' => 50],
            ['product_id' => $b->id, 'quantity' => 8, 'unit_cost' => 70],
        ], $this->admin);
        $this->service->adjustStock($a, -7, AdjustmentReason::Expired, null, $this->admin);
        $this->service->receiveDelivery($supplier, $this->header(), [
            ['product_id' => $a->id, 'quantity' => 5, 'unit_cost' => 55],
        ], $this->admin);
        $this->service->adjustStock($b, 2, AdjustmentReason::CountCorrection, null, $this->admin);

        foreach ([$a, $b] as $product) {
            $fresh = $product->fresh();
            $last = $fresh->movements()->latestFirst()->first();
            $this->assertSame($fresh->stock_on_hand, $last->balance_after);
            $this->assertSame($fresh->stock_on_hand, (int) $fresh->movements()->sum('quantity_change'));
        }
        $this->assertSame(18, $a->fresh()->stock_on_hand);
        $this->assertSame(10, $b->fresh()->stock_on_hand);
    }

    public function test_record_movement_refuses_going_negative(): void
    {
        $p = Product::factory()->create(['stock_on_hand' => 2]);

        try {
            $this->service->recordMovement($p, -3, MovementType::Sale, $this->admin);
            $this->fail('Expected refusal');
        } catch (InventoryException $e) {
            $this->assertSame('Only 2 sacks in stock, so you can remove at most 2.', $e->getMessage());
        }

        $this->assertSame(2, $p->fresh()->stock_on_hand);
        $this->assertSame(0, StockMovement::count());
    }
}
