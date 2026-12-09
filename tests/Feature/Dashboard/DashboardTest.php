<?php

namespace Tests\Feature\Dashboard;

use App\Enums\PaymentType;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use App\Queries\DashboardMetrics;
use App\Services\SaleService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private Category $fert;

    private Category $seeds;

    private Product $urea;

    private Product $rice;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 6, 15)->setTime(12, 0));
        $this->fert = Category::factory()->create(['name' => 'Fertilizers']);
        $this->seeds = Category::factory()->create(['name' => 'Seeds']);
        $this->urea = Product::factory()->create(['category_id' => $this->fert->id, 'name' => 'Urea', 'cost_price' => 80, 'selling_price' => 100, 'stock_on_hand' => 50, 'reorder_level' => 5]);
        $this->rice = Product::factory()->create(['category_id' => $this->seeds->id, 'name' => 'Rice Seed', 'cost_price' => 150, 'selling_price' => 200, 'stock_on_hand' => 0, 'reorder_level' => 5]);
    }

    private function metrics(): DashboardMetrics
    {
        return app(DashboardMetrics::class);
    }

    /** Record a sale directly with one line. */
    private function sale(Product $product, int $qty, string $when = 'now', float $discount = 0, PaymentType $type = PaymentType::Cash, bool $voided = false): Sale
    {
        $price = (float) $product->selling_price;
        $subtotal = $price * $qty;
        $factory = Sale::factory();
        if ($voided) {
            $factory = $factory->voided();
        }
        $sale = $factory->create([
            'sold_at' => $when === 'now' ? now() : now()->parse($when),
            'subtotal' => $subtotal, 'discount' => $discount, 'total' => $subtotal - $discount,
            'payment_type' => $type,
        ]);
        SaleItem::factory()->create([
            'sale_id' => $sale->id, 'product_id' => $product->id, 'quantity' => $qty,
            'unit_price' => $price, 'unit_cost' => $product->cost_price, 'line_total' => $subtotal,
        ]);

        return $sale;
    }

    private function seedSales(): void
    {
        $this->sale($this->urea, 10);                                  // today 1000, profit 200
        $this->sale($this->urea, 5, discount: 50);                     // today 500 - 50 = 450, profit 100 - 50
        $this->sale($this->rice, 2, '2026-06-03 09:00:00');            // earlier this month 400, profit 100
        $this->sale($this->urea, 100, voided: true);                   // voided, excluded
        $this->sale($this->urea, 3, '2026-04-10 09:00:00');            // 300, profit 60
    }

    public function test_admin_sees_dashboard_and_cashier_is_forbidden(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(route('dashboard'))->assertOk()->assertSee('Dashboard');
        $this->actingAs(User::factory()->cashier()->create())->get(route('dashboard'))->assertForbidden();
    }

    public function test_kpis_match_hand_computed_values_and_exclude_voided(): void
    {
        $this->seedSales();
        $k = $this->metrics()->kpis();

        $this->assertSame('1450.00', $k['sales_today']);
        $this->assertSame(2, $k['transactions_today']);
        $this->assertSame('1850.00', $k['sales_month']);
        // (200 + 100 + 100) - 50 discount
        $this->assertSame('350.00', $k['gross_profit_month']);
    }

    public function test_inventory_value_and_stock_counts(): void
    {
        Product::factory()->create(['cost_price' => 10, 'stock_on_hand' => 3, 'reorder_level' => 5]);      // low
        Product::factory()->inactive()->create(['cost_price' => 1000, 'stock_on_hand' => 0]);              // ignored
        $k = $this->metrics()->kpis();

        $this->assertSame('4030.00', $k['inventory_value']); // 50*80 + 0 + 3*10
        $this->assertSame(2, $k['low_stock_count']); // lowStock() includes out-of-stock items
        $this->assertSame(1, $k['out_of_stock_count']);
    }

    public function test_utang_outstanding_and_overdue_count(): void
    {
        $cashier = User::factory()->cashier()->create();
        $customer = Customer::factory()->create(['credit_limit' => 10000]);
        $this->urea->update(['stock_on_hand' => 100]);
        app(SaleService::class)->checkout($cashier, [['product_id' => $this->urea->id, 'quantity' => 4]], 0, ['type' => 'utang'], $customer);

        $k = $this->metrics()->kpis();
        $this->assertSame('400.00', $k['utang_outstanding']);
        $this->assertSame(0, $k['utang_overdue_count']);

        $this->travelTo(now()->addDays((int) config('harvesta.credit_days') + 5));
        $k = app(DashboardMetrics::class)->kpis();
        $this->assertSame(1, $k['utang_overdue_count']);
        $this->assertTrue($this->metrics()->topUtangBalances()->first()->overdue);
    }

    public function test_monthly_series_has_twelve_months_with_zero_gaps(): void
    {
        $this->seedSales();
        $series = $this->metrics()->monthlySeries();

        $this->assertCount(12, $series);
        $this->assertSame('Jul 2025', $series[0]['label']);
        $this->assertSame('Jun 2026', $series[11]['label']);
        $this->assertSame(1850.0, $series[11]['sales']);
        $this->assertSame(350.0, $series[11]['profit']);
        $this->assertSame(300.0, $series[9]['sales']); // Apr 2026
        $this->assertSame(60.0, $series[9]['profit']);
        $this->assertSame(0.0, $series[10]['sales']);  // May 2026
        $this->assertSame(0.0, $series[0]['profit']);
    }

    public function test_daily_series_has_thirty_days(): void
    {
        $this->seedSales();
        $series = $this->metrics()->dailySeries();

        $this->assertCount(30, $series);
        $this->assertSame('Jun 15', $series[29]['label']);
        $this->assertSame(1450.0, $series[29]['sales']);
        $this->assertSame(400.0, collect($series)->firstWhere('label', 'Jun 3')['sales']);
        $this->assertSame(0.0, $series[0]['sales']);
    }

    public function test_category_products_and_payment_mix_sum_correctly(): void
    {
        $this->seedSales();
        $this->sale($this->urea, 1, type: PaymentType::Gcash);
        $this->sale($this->rice, 1, type: PaymentType::Utang);
        $m = $this->metrics();

        $cats = collect($m->categoryBreakdown())->pluck('value', 'label');
        $this->assertSame(1600.0, $cats['Fertilizers']);
        $this->assertSame(600.0, $cats['Seeds']);

        $top = $m->topProducts();
        // Labelled with size and brand, since the catalog has several sizes and brands of one product.
        $this->assertSame(trim("Urea {$this->urea->unit_size}").($this->urea->brand ? " ({$this->urea->brand})" : ''), $top[0]['label']);
        $this->assertSame(1600.0, $top[0]['value']);
        $this->assertSame(600.0, $top[1]['value']);

        $mix = collect($m->paymentMix())->pluck('value', 'label');
        $this->assertSame(1850.0, $mix['Cash']);
        $this->assertSame(100.0, $mix['GCash']);
        $this->assertSame(200.0, $mix['Utang']);
    }

    public function test_top_products_limited_to_ten(): void
    {
        foreach (range(1, 12) as $i) {
            $this->sale(Product::factory()->create(['selling_price' => 10 * $i, 'category_id' => $this->fert->id]), 1);
        }
        $this->assertCount(10, $this->metrics()->topProducts());
    }

    public function test_page_renders_with_data_without_lazy_loading_errors(): void
    {
        Model::preventLazyLoading();
        $this->seedSales();
        $this->urea->update(['stock_on_hand' => 2]);
        $customer = Customer::factory()->create();
        Sale::factory()->create(['customer_id' => $customer->id, 'payment_type' => PaymentType::Utang, 'sold_at' => now()->subMonths(2), 'total' => 100, 'subtotal' => 100]);

        $this->actingAs(User::factory()->admin()->create())->get(route('dashboard'))
            ->assertOk()
            ->assertSee('₱1,450.00')
            ->assertSee('Receive delivery')
            ->assertSee('Voided')
            ->assertSee('chart-monthly', false)
            ->assertDontSee('No sales yet');
    }

    public function test_empty_database_shows_zero_tiles_and_empty_state(): void
    {
        Product::query()->delete();
        $this->actingAs(User::factory()->admin()->create())->get(route('dashboard'))
            ->assertOk()
            ->assertSee('₱0.00')
            ->assertSee('No sales yet')
            ->assertDontSee('id="chart-monthly"', false);
    }
}
