<?php

namespace Tests\Feature\Sales;

use App\Enums\PaymentType;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesListTest extends TestCase
{
    use RefreshDatabase;

    private function sale(array $attrs = [], int $items = 1): Sale
    {
        $sale = Sale::factory()->create($attrs);
        SaleItem::factory()->count($items)->create(['sale_id' => $sale->id, 'product_id' => Product::factory()]);

        return $sale;
    }

    public function test_defaults_to_today(): void
    {
        $today = $this->sale(['number' => 'HV-000001']);
        $old = $this->sale(['number' => 'HV-000002', 'sold_at' => now()->subDays(5)]);

        $this->actingAs(User::factory()->cashier()->create())->get(route('sales.index'))
            ->assertOk()->assertSee($today->number)->assertDontSee($old->number);
    }

    public function test_payment_and_status_filters_work(): void
    {
        $cash = $this->sale(['number' => 'HV-000010']);
        $gcash = $this->sale(['number' => 'HV-000011', 'payment_type' => PaymentType::Gcash, 'gcash_reference' => 'X1']);
        $voided = $this->sale(['number' => 'HV-000012']);
        $voided->forceFill(['status' => 'voided'])->save();
        $user = User::factory()->admin()->create();

        $this->actingAs($user)->get(route('sales.index', ['payment_type' => 'gcash']))
            ->assertSee('HV-000011')->assertDontSee('HV-000010');
        $this->actingAs($user)->get(route('sales.index', ['status' => 'voided']))
            ->assertSee('HV-000012')->assertDontSee('HV-000010');
    }

    public function test_summary_excludes_voided_sales(): void
    {
        $this->sale(['total' => 100, 'subtotal' => 100]);
        $this->sale(['total' => 300, 'subtotal' => 300]);
        $voided = $this->sale(['total' => 9999, 'subtotal' => 9999]);
        $voided->forceFill(['status' => 'voided'])->save();

        $response = $this->actingAs(User::factory()->cashier()->create())->get(route('sales.index'))->assertOk();

        $this->assertSame('400', (string) (float) $response->viewData('summary')['total']);
        $this->assertSame(2, $response->viewData('summary')['count']);
        $this->assertSame('200.00', $response->viewData('summary')['average']);
        $response->assertSee('₱400.00');
    }

    public function test_page_renders_without_lazy_loading_and_with_customers(): void
    {
        foreach (range(1, 3) as $i) {
            $this->sale([], 2);
        }

        $this->actingAs(User::factory()->admin()->create())->get(route('sales.index'))->assertOk()->assertSee('Walk-in');
    }

    public function test_cashier_filter_is_admin_only(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(route('sales.index'))->assertSee('All cashiers');
        $this->actingAs(User::factory()->cashier()->create())->get(route('sales.index'))->assertDontSee('All cashiers');
    }

    public function test_invalid_dates_are_ignored(): void
    {
        $this->sale(['number' => 'HV-000020', 'sold_at' => now()->subDays(9)]);

        $this->actingAs(User::factory()->cashier()->create())->get(route('sales.index', ['from' => 'nonsense', 'to' => '2020-99-99']))
            ->assertOk()->assertSee('HV-000020');
    }

    public function test_show_hides_cost_from_cashiers(): void
    {
        $sale = $this->sale();

        $this->actingAs(User::factory()->cashier()->create())->get(route('sales.show', $sale))
            ->assertOk()->assertDontSee('Unit cost')->assertDontSee('Profit')->assertDontSee('Void sale');
        $this->actingAs(User::factory()->admin()->create())->get(route('sales.show', $sale))
            ->assertOk()->assertSee('Unit cost')->assertSee('Profit')->assertSee('Void sale');
    }
}
