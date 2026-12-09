<?php

namespace Tests\Feature\Sales;

use App\Enums\MovementType;
use App\Enums\SaleStatus;
use App\Exceptions\SaleException;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaleVoidTest extends TestCase
{
    use RefreshDatabase;

    private SaleService $service;

    private User $admin;

    private Product $product;

    private Sale $sale;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(SaleService::class);
        $this->admin = User::factory()->admin()->create();
        $this->product = Product::factory()->create(['selling_price' => 150, 'cost_price' => 100, 'stock_on_hand' => 10]);
        $this->sale = $this->service->checkout(User::factory()->cashier()->create(), [['product_id' => $this->product->id, 'quantity' => 4]], 0, ['type' => 'cash', 'amount_tendered' => 600]);
    }

    public function test_void_restores_stock_with_a_ledger_row(): void
    {
        $voided = $this->service->void($this->sale, $this->admin, '  Wrong item  ');

        $this->assertSame(10, $this->product->fresh()->stock_on_hand);
        $movement = StockMovement::where('type', MovementType::SaleVoid)->firstOrFail();
        $this->assertSame(4, $movement->quantity_change);
        $this->assertSame(10, $movement->balance_after);
        $this->assertSame($this->sale->id, $movement->sale_id);
        $this->assertSame($this->admin->id, $movement->user_id);

        $this->assertSame(SaleStatus::Voided, $voided->status);
        $this->assertTrue($voided->isVoided());
        $this->assertSame($this->admin->id, $voided->voided_by);
        $this->assertSame('Wrong item', $voided->void_reason);
        $this->assertNotNull($voided->voided_at);
    }

    public function test_voided_sale_leaves_the_completed_scope(): void
    {
        $this->assertSame(1, Sale::completed()->count());

        $this->service->void($this->sale, $this->admin, 'Mistake');

        $this->assertSame(0, Sale::completed()->count());
        $this->assertSame(1, Sale::voided()->count());
    }

    public function test_reason_is_required(): void
    {
        $this->expectException(SaleException::class);
        $this->expectExceptionMessage('Enter the reason for voiding this sale.');

        try {
            $this->service->void($this->sale, $this->admin, '   ');
        } finally {
            $this->assertSame(6, $this->product->fresh()->stock_on_hand);
        }
    }

    public function test_cannot_void_twice(): void
    {
        $this->service->void($this->sale, $this->admin, 'Mistake');

        try {
            $this->service->void($this->sale->fresh(), $this->admin, 'Again');
            $this->fail('Expected a SaleException.');
        } catch (SaleException $e) {
            $this->assertSame('This sale is already voided.', $e->getMessage());
        }

        $this->assertSame(10, $this->product->fresh()->stock_on_hand);
        $this->assertSame(1, StockMovement::where('type', MovementType::SaleVoid)->count());
    }

    public function test_cashier_cannot_void(): void
    {
        try {
            $this->service->void($this->sale, User::factory()->cashier()->create(), 'Mistake');
            $this->fail('Expected a SaleException.');
        } catch (SaleException $e) {
            $this->assertSame('Only an admin can void a sale.', $e->getMessage());
        }

        $this->assertSame(SaleStatus::Completed, $this->sale->fresh()->status);
        $this->assertSame(6, $this->product->fresh()->stock_on_hand);
    }
}
