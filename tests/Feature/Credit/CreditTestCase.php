<?php

namespace Tests\Feature\Credit;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\CreditService;
use App\Services\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class CreditTestCase extends TestCase
{
    use RefreshDatabase;

    protected SaleService $sales;

    protected CreditService $credit;

    protected User $cashier;

    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sales = app(SaleService::class);
        $this->credit = app(CreditService::class);
        $this->cashier = User::factory()->cashier()->create();
        $this->product = Product::factory()->create(['cost_price' => 50, 'selling_price' => 100, 'stock_on_hand' => 1000]);
    }

    protected function customer(float $limit = 10000): Customer
    {
        return Customer::factory()->create(['credit_limit' => $limit]);
    }

    /** Sell $qty units at 100 each on utang, so the total is qty * 100. */
    protected function utang(Customer $customer, int $qty): Sale
    {
        return $this->sales->checkout($this->cashier, [['product_id' => $this->product->id, 'quantity' => $qty]], 0, ['type' => 'utang'], $customer);
    }
}
