<?php

namespace Tests\Feature\Sales;

use App\Enums\MovementType;
use App\Enums\PaymentType;
use App\Enums\SaleStatus;
use App\Exceptions\SaleException;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaleServiceTest extends TestCase
{
    use RefreshDatabase;

    private SaleService $service;

    private User $cashier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(SaleService::class);
        $this->cashier = User::factory()->cashier()->create();
    }

    private function product(array $attrs = []): Product
    {
        return Product::factory()->create($attrs + ['cost_price' => 100, 'selling_price' => 150, 'stock_on_hand' => 10]);
    }

    private function cash(string|int $tendered): array
    {
        return ['type' => 'cash', 'amount_tendered' => $tendered];
    }

    private function refused(callable $fn, string $message): void
    {
        try {
            $fn();
            $this->fail('Expected a SaleException.');
        } catch (SaleException $e) {
            $this->assertSame($message, $e->getMessage());
        }
    }

    public function test_checkout_takes_stock_out_and_writes_the_ledger(): void
    {
        $a = $this->product();
        $b = $this->product(['selling_price' => '20.50', 'stock_on_hand' => 4]);

        $sale = $this->service->checkout($this->cashier, [
            ['product_id' => $a->id, 'quantity' => 3],
            ['product_id' => $b->id, 'quantity' => 2],
        ], 0, $this->cash(500));

        $this->assertSame(7, $a->fresh()->stock_on_hand);
        $this->assertSame(2, $b->fresh()->stock_on_hand);
        $this->assertSame('491.00', $sale->subtotal);
        $this->assertSame('491.00', $sale->total);
        $this->assertSame('9.00', $sale->change_due);
        $this->assertSame(SaleStatus::Completed, $sale->status);
        $this->assertSame($this->cashier->id, $sale->cashier_id);
        $this->assertCount(2, $sale->items);

        $this->assertSame(2, StockMovement::count());
        foreach ([$a, $b] as $product) {
            $movement = StockMovement::where('product_id', $product->id)->firstOrFail();
            $this->assertSame(MovementType::Sale, $movement->type);
            $this->assertSame($sale->id, $movement->sale_id);
            $this->assertLessThan(0, $movement->quantity_change);
            $this->assertSame($product->fresh()->stock_on_hand, $movement->balance_after);
        }
    }

    public function test_sale_number_format(): void
    {
        $sale = $this->service->checkout($this->cashier, [['product_id' => $this->product()->id, 'quantity' => 1]], 0, $this->cash(150));

        $this->assertMatchesRegularExpression('/^HV-\d{6}$/', $sale->number);
        $this->assertSame('HV-'.str_pad((string) $sale->id, 6, '0', STR_PAD_LEFT), $sale->number);
    }

    public function test_prices_and_costs_are_snapshotted(): void
    {
        $product = $this->product();
        $sale = $this->service->checkout($this->cashier, [['product_id' => $product->id, 'quantity' => 2]], 0, $this->cash(300));

        $product->update(['selling_price' => 999, 'cost_price' => 888]);

        $item = $sale->fresh('items')->items->first();
        $this->assertSame('150.00', $item->unit_price);
        $this->assertSame('100.00', $item->unit_cost);
        $this->assertSame('300.00', $item->line_total);
        $this->assertSame('100.00', $item->lineProfit());
    }

    public function test_discount_bounds(): void
    {
        $product = $this->product();
        $line = [['product_id' => $product->id, 'quantity' => 2]]; // 300

        $sale = $this->service->checkout($this->cashier, $line, 0, $this->cash(300));
        $this->assertSame('0.00', $sale->discount);

        $sale = $this->service->checkout($this->cashier, $line, '300.00', $this->cash(0));
        $this->assertSame('0.00', $sale->total);
        $this->assertSame('0.00', $sale->change_due);

        $this->refused(fn () => $this->service->checkout($this->cashier, $line, '300.01', $this->cash(300)), "The discount can't be more than the subtotal.");
        $this->refused(fn () => $this->service->checkout($this->cashier, $line, -5, $this->cash(300)), 'Enter a discount of zero or more.');
        $this->refused(fn () => $this->service->checkout($this->cashier, $line, 'abc', $this->cash(300)), 'Enter a discount of zero or more.');

        $this->assertSame(6, $product->fresh()->stock_on_hand);
    }

    public function test_discount_reduces_the_total(): void
    {
        $product = $this->product();
        $sale = $this->service->checkout($this->cashier, [['product_id' => $product->id, 'quantity' => 2]], '50', $this->cash(300));

        $this->assertSame('300.00', $sale->subtotal);
        $this->assertSame('250.00', $sale->total);
        $this->assertSame('50.00', $sale->change_due);
    }

    public function test_cash_requirements(): void
    {
        $line = [['product_id' => $this->product()->id, 'quantity' => 1]]; // 150

        $this->refused(fn () => $this->service->checkout($this->cashier, $line, 0, $this->cash('149.50')), 'Amount tendered is ₱0.50 short.');
        $this->refused(fn () => $this->service->checkout($this->cashier, $line, 0, ['type' => 'cash']), 'Enter the amount tendered.');

        $exact = $this->service->checkout($this->cashier, $line, 0, $this->cash(150));
        $this->assertSame('0.00', $exact->change_due);

        $over = $this->service->checkout($this->cashier, $line, 0, $this->cash(200));
        $this->assertSame('50.00', $over->change_due);
        $this->assertSame('200.00', $over->amount_tendered);
        $this->assertSame(PaymentType::Cash, $over->payment_type);

        // Too large to store is refused, never clamped (clamping would record the wrong change).
        $this->refused(fn () => $this->service->checkout($this->cashier, $line, 0, $this->cash('100000000')), 'The amount tendered is too large.');
    }

    public function test_gcash_needs_a_reference(): void
    {
        $line = [['product_id' => $this->product()->id, 'quantity' => 1]];

        $this->refused(fn () => $this->service->checkout($this->cashier, $line, 0, ['type' => 'gcash', 'gcash_reference' => '  ']), 'Enter the GCash reference number.');

        $sale = $this->service->checkout($this->cashier, $line, 0, ['type' => PaymentType::Gcash, 'gcash_reference' => ' 1234567890 ']);
        $this->assertSame('1234567890', $sale->gcash_reference);
        $this->assertNull($sale->amount_tendered);
        $this->assertNull($sale->change_due);
    }

    public function test_utang_without_a_customer_is_refused(): void
    {
        $line = [['product_id' => $this->product()->id, 'quantity' => 1]];

        $this->refused(fn () => $this->service->checkout($this->cashier, $line, 0, ['type' => 'utang']), 'Choose the customer for this utang sale.');
        $this->assertSame(0, Sale::count());
    }

    public function test_inactive_product_is_refused(): void
    {
        $product = $this->product(['name' => 'Urea 46-0-0', 'is_active' => false]);

        $this->refused(fn () => $this->service->checkout($this->cashier, [['product_id' => $product->id, 'quantity' => 1]], 0, $this->cash(150)), 'Urea 46-0-0 is no longer sold.');
    }

    public function test_insufficient_stock_is_refused_and_nothing_is_written(): void
    {
        $ok = $this->product();
        $short = $this->product(['name' => 'Urea 46-0-0', 'stock_on_hand' => 2]);

        $this->refused(fn () => $this->service->checkout($this->cashier, [
            ['product_id' => $ok->id, 'quantity' => 1],
            ['product_id' => $short->id, 'quantity' => 3],
        ], 0, $this->cash(1000)), 'Only 2 sacks of Urea 46-0-0 left.');

        $this->assertSame(0, Sale::count());
        $this->assertSame(0, StockMovement::count());
        $this->assertSame(10, $ok->fresh()->stock_on_hand);
        $this->assertSame(2, $short->fresh()->stock_on_hand);
    }

    /**
     * Two cashiers selling the last sack: the second checkout re-reads stock under the row
     * lock (lockForUpdate) and is refused. SQLite runs these one after the other, which is
     * the order the lock forces on MySQL.
     */
    public function test_the_last_item_cannot_be_sold_twice(): void
    {
        $product = $this->product(['stock_on_hand' => 1, 'name' => 'Hybrid Rice Seed']);
        $line = [['product_id' => $product->id, 'quantity' => 1]];

        $this->service->checkout($this->cashier, $line, 0, $this->cash(150));

        $this->refused(fn () => $this->service->checkout($this->cashier, $line, 0, $this->cash(150)), 'Only 0 sacks of Hybrid Rice Seed left.');
        $this->assertSame(0, $product->fresh()->stock_on_hand);
        $this->assertSame(1, Sale::count());
    }

    public function test_duplicate_lines_are_merged(): void
    {
        $product = $this->product();

        $sale = $this->service->checkout($this->cashier, [
            ['product_id' => $product->id, 'quantity' => 2],
            ['product_id' => $product->id, 'quantity' => 3],
        ], 0, $this->cash(750));

        $this->assertCount(1, $sale->items);
        $this->assertSame(5, $sale->items->first()->quantity);
        $this->assertSame(5, $product->fresh()->stock_on_hand);
        $this->assertSame(1, StockMovement::count());
    }

    public function test_line_validation(): void
    {
        $product = $this->product();

        $this->refused(fn () => $this->service->checkout($this->cashier, [], 0, $this->cash(0)), 'Add at least one product to the sale.');
        $this->refused(fn () => $this->service->checkout($this->cashier, [['product_id' => $product->id, 'quantity' => 0]], 0, $this->cash(0)), 'Each item needs a quantity of at least 1.');
        $this->refused(fn () => $this->service->checkout($this->cashier, [['product_id' => $product->id, 'quantity' => -2]], 0, $this->cash(0)), 'Each item needs a quantity of at least 1.');
        $this->refused(fn () => $this->service->checkout($this->cashier, [['product_id' => 99999, 'quantity' => 1]], 0, $this->cash(150)), 'One of the products in this sale no longer exists.');
    }
}
