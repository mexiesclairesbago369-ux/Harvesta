<?php

namespace Tests\Feature\Reports;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class ReportTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $cashier;

    protected SaleService $sales;

    protected Product $a;

    protected Product $b;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
        $this->cashier = User::factory()->cashier()->create();
        $this->sales = app(SaleService::class);
        $this->a = Product::factory()->create(['cost_price' => 50, 'selling_price' => 100, 'stock_on_hand' => 1000]);
        $this->b = Product::factory()->create(['cost_price' => 20, 'selling_price' => 40, 'stock_on_hand' => 1000]);
    }

    protected function sell(Product $product, int $qty, string $type = 'cash', float $discount = 0, ?Customer $customer = null): Sale
    {
        $payment = ['type' => $type, 'amount_tendered' => 100000, 'gcash_reference' => 'REF123'];

        return $this->sales->checkout($this->cashier, [['product_id' => $product->id, 'quantity' => $qty]], $discount, $payment, $customer);
    }
}
