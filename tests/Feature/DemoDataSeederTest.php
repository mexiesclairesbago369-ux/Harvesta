<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PaymentType;
use App\Enums\SaleStatus;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockAdjustment;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Services\CreditService;
use Database\Seeders\CategorySeeder;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\DemoUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // A shorter, lighter window keeps the test fast; it is still long enough for overdue utang.
        DemoDataSeeder::$window = 125;
        DemoDataSeeder::$volume = 0.4;
    }

    private function seedDemo(): void
    {
        $this->seed([CategorySeeder::class, DemoUserSeeder::class, DemoDataSeeder::class]);
    }

    protected function tearDown(): void
    {
        DemoDataSeeder::$window = null;
        DemoDataSeeder::$volume = 1.0;

        parent::tearDown();
    }

    public function test_it_creates_a_realistic_catalogue_and_contacts(): void
    {
        $this->seedDemo();

        $this->assertGreaterThanOrEqual(50, Product::count());
        $this->assertLessThanOrEqual(70, Product::count());
        $this->assertSame(Category::count(), Product::query()->distinct()->count('category_id'));
        $this->assertSame(8, Supplier::count());
        $this->assertSame(40, Customer::count());
        $this->assertSame(Product::count(), Product::query()->distinct()->count('sku'));
    }

    public function test_it_builds_sales_voids_and_adjustments(): void
    {
        $this->seedDemo();

        $this->assertGreaterThan(100, Sale::count());
        $this->assertGreaterThanOrEqual(1, Sale::where('status', SaleStatus::Voided)->count());
        $this->assertGreaterThanOrEqual(4, StockAdjustment::count());
        $this->assertTrue(Sale::where('payment_type', PaymentType::Utang)->exists());
        $this->assertTrue(Sale::where('payment_type', PaymentType::Gcash)->exists());

        $this->assertLedgerMatchesStock();
        $this->assertUtangState();
        $this->assertStockState();
    }

    private function assertLedgerMatchesStock(): void
    {
        foreach (Product::all() as $product) {
            $movements = StockMovement::where('product_id', $product->id)->orderBy('id')->get();

            $this->assertGreaterThan(0, $movements->count(), $product->sku);
            $this->assertSame($product->stock_on_hand, $movements->last()->balance_after, $product->sku);
            $this->assertSame($product->stock_on_hand, (int) $movements->sum('quantity_change'), $product->sku);
            $this->assertGreaterThanOrEqual(0, $product->stock_on_hand);
        }
    }

    private function assertUtangState(): void
    {
        $credit = app(CreditService::class);
        $customers = Customer::all();

        $withBalance = $customers->filter(fn (Customer $c) => bccomp($credit->balance($c), '0', 2) === 1);
        $this->assertGreaterThanOrEqual(3, $withBalance->count());

        $this->assertGreaterThanOrEqual(1, $customers->filter(fn (Customer $c) => $credit->isOverdue($c))->count());

        $nearLimit = $customers->filter(function (Customer $c) use ($credit): bool {
            $balance = $credit->balance($c);

            return bccomp($balance, bcmul((string) $c->credit_limit, '0.9', 2), 2) >= 0;
        });
        $this->assertGreaterThanOrEqual(1, $nearLimit->count());

        foreach ($customers as $customer) {
            $this->assertLessThanOrEqual(0, bccomp($credit->balance($customer), (string) $customer->credit_limit, 2), $customer->name);
        }
    }

    private function assertStockState(): void
    {
        $this->assertGreaterThanOrEqual(3, Product::active()->lowStock()->count());
        $this->assertGreaterThanOrEqual(1, Product::active()->outOfStock()->count());
        $this->assertGreaterThanOrEqual(1, Product::inactive()->count());
    }

    public function test_it_refuses_to_run_in_production(): void
    {
        $this->seed([CategorySeeder::class, DemoUserSeeder::class]);
        $this->app['env'] = 'production';

        $this->expectException(RuntimeException::class);
        (new DemoDataSeeder)->run();
    }

    public function test_running_it_twice_does_not_duplicate(): void
    {
        $this->seedDemo();

        $products = Product::count();
        $sales = Sale::count();

        $this->seed(DemoDataSeeder::class);

        $this->assertSame($products, Product::count());
        $this->assertSame($sales, Sale::count());
        $this->assertSame(8, Supplier::count());
    }
}
