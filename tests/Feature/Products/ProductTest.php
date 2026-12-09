<?php

namespace Tests\Feature\Products;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'sku' => 'ure-50',
            'name' => 'Urea 46-0-0',
            'category_id' => Category::factory()->create()->id,
            'brand' => 'AgriPlus',
            'unit' => 'sack',
            'unit_size' => '50 kg',
            'cost_price' => '1200.00',
            'selling_price' => '1350.00',
            'reorder_level' => 10,
            'notes' => null,
        ], $overrides);
    }

    public function test_cashier_can_view_but_not_change_products(): void
    {
        $cashier = User::factory()->cashier()->create();
        $product = Product::factory()->create();

        $this->actingAs($cashier)->get(route('products.index'))->assertOk()->assertSee($product->name);
        $this->actingAs($cashier)->get(route('products.show', $product))->assertOk();
        $this->actingAs($cashier)->get(route('products.create'))->assertForbidden();
        $this->actingAs($cashier)->post(route('products.store'), $this->payload())->assertForbidden();
        $this->actingAs($cashier)->get(route('products.edit', $product))->assertForbidden();
        $this->actingAs($cashier)->patch(route('products.update', $product), $this->payload())->assertForbidden();
        $this->actingAs($cashier)->patch(route('products.deactivate', $product))->assertForbidden();
        $this->actingAs($cashier)->patch(route('products.activate', $product))->assertForbidden();
        $this->assertTrue($product->fresh()->is_active);
    }

    public function test_cost_and_margin_are_shown_to_admins_only(): void
    {
        $product = Product::factory()->create();

        $this->actingAs(User::factory()->cashier()->create())->get(route('products.show', $product))
            ->assertOk()->assertSee('Selling price')->assertDontSee('Cost price')->assertDontSee('Margin');
        $this->actingAs(User::factory()->admin()->create())->get(route('products.show', $product))
            ->assertOk()->assertSee('Cost price')->assertSee('Margin');
    }

    public function test_admin_can_open_all_product_pages(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create();

        $this->actingAs($admin)->get(route('products.create'))->assertOk();
        $this->actingAs($admin)->get(route('products.edit', $product))->assertOk();
        $this->actingAs($admin)->get(route('products.show', $product))->assertOk()->assertSee('Deactivate');
    }

    public function test_store_creates_product_with_zero_stock_and_uppercase_sku(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post(route('products.store'), $this->payload());

        $product = Product::firstOrFail();
        $response->assertRedirect(route('products.show', $product))->assertSessionHas('success', 'Product added.');
        $this->assertSame('URE-50', $product->sku);
        $this->assertSame(0, $product->stock_on_hand);
        $this->assertTrue($product->is_active);
    }

    public function test_duplicate_sku_is_rejected_with_plain_message(): void
    {
        $admin = User::factory()->admin()->create();
        Product::factory()->create(['sku' => 'URE-50']);

        $this->actingAs($admin)->post(route('products.store'), $this->payload(['sku' => 'ure-50']))
            ->assertSessionHasErrors(['sku' => 'Another product already uses this SKU. Choose a different one.']);
        $this->assertSame(1, Product::count());
    }

    public function test_validation_messages(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('products.store'), $this->payload([
            'name' => '', 'cost_price' => '-5', 'selling_price' => 'abc', 'reorder_level' => -1, 'unit' => 'crate', 'category_id' => 9999,
        ]))->assertSessionHasErrors([
            'name' => 'Enter the product name.',
            'cost_price' => 'The cost price cannot be negative.',
            'selling_price' => 'The selling price must be a number.',
            'reorder_level' => 'The reorder level cannot be negative.',
            'unit' => 'Choose a unit from the list.',
            'category_id' => 'Choose a category from the list.',
        ]);
    }

    public function test_update_keeps_own_sku_and_saves_changes(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['sku' => 'URE-50']);

        $this->actingAs($admin)->patch(route('products.update', $product), $this->payload([
            'sku' => 'URE-50', 'name' => 'Urea Prilled', 'category_id' => $product->category_id,
        ]))->assertRedirect(route('products.show', $product))->assertSessionHas('success', 'Changes saved.');

        $this->assertSame('Urea Prilled', $product->fresh()->name);
    }

    public function test_stock_on_hand_cannot_be_set_through_store_or_update(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('products.store'), $this->payload(['stock_on_hand' => 500]));
        $product = Product::firstOrFail();
        $this->assertSame(0, $product->stock_on_hand);

        $this->actingAs($admin)->patch(route('products.update', $product), $this->payload([
            'sku' => $product->sku, 'category_id' => $product->category_id, 'stock_on_hand' => 700,
        ]));
        $this->assertSame(0, $product->fresh()->stock_on_hand);
    }

    public function test_deactivate_and_reactivate_and_inactive_listing(): void
    {
        $admin = User::factory()->admin()->create();
        $cashier = User::factory()->cashier()->create();
        $product = Product::factory()->create(['name' => 'Layer Mash Special']);

        $this->actingAs($admin)->patch(route('products.deactivate', $product))->assertRedirect();
        $this->assertFalse($product->fresh()->is_active);

        $this->actingAs($admin)->get(route('products.index'))->assertDontSee('Layer Mash Special');
        $this->actingAs($admin)->get(route('products.index', ['status' => 'inactive']))->assertSee('Layer Mash Special');
        $this->actingAs($cashier)->get(route('products.index', ['status' => 'inactive']))->assertDontSee('Layer Mash Special');

        $this->actingAs($admin)->patch(route('products.activate', $product))->assertRedirect();
        $this->assertTrue($product->fresh()->is_active);
    }

    public function test_scopes_low_stock_out_of_stock_and_search(): void
    {
        // Fixed names so the search assertions below can't match these rows by chance.
        $ok = Product::factory()->create(['name' => 'Layer Mash', 'stock_on_hand' => 20, 'reorder_level' => 5]);
        $low = Product::factory()->create(['name' => 'Urea 46-0-0', 'stock_on_hand' => 5, 'reorder_level' => 5]);
        $out = Product::factory()->create(['name' => 'Knapsack Sprayer', 'stock_on_hand' => 0, 'reorder_level' => 5]);

        $this->assertEqualsCanonicalizing([$low->id, $out->id], Product::lowStock()->pluck('id')->all());
        $this->assertSame([$out->id], Product::outOfStock()->pluck('id')->all());
        $this->assertSame('in', $ok->stockStatus());
        $this->assertSame('low', $low->stockStatus());
        $this->assertSame('out', $out->stockStatus());

        $a = Product::factory()->create(['name' => 'Hybrid Rice Seed', 'sku' => 'SD-001', 'brand' => 'Verdant Co']);
        $this->assertSame([$a->id], Product::search('rice')->pluck('id')->all());
        $this->assertSame([$a->id], Product::search('sd-001')->pluck('id')->all());
        $this->assertSame([$a->id], Product::search('verdant')->pluck('id')->all());
    }

    public function test_margin_accessors(): void
    {
        $p = Product::factory()->make(['cost_price' => 100, 'selling_price' => 125]);
        $this->assertSame('25.00', $p->margin);
        $this->assertSame(20.0, $p->margin_percent);
    }

    public function test_category_filter_and_pagination_without_lazy_loading(): void
    {
        $admin = User::factory()->admin()->create();
        $seeds = Category::factory()->create(['name' => 'Seeds']);
        Product::factory()->count(25)->create();
        $match = Product::factory()->create(['category_id' => $seeds->id, 'name' => 'Corn Seed Yellow']);

        $this->actingAs($admin)->get(route('products.index', ['category' => $seeds->id]))
            ->assertOk()->assertSee('Corn Seed Yellow')->assertDontSee('Urea 46-0-0');

        $response = $this->actingAs($admin)->get(route('products.index'))->assertOk();
        $this->assertCount(20, $response->viewData('products')->items());
        $this->assertSame(26, $response->viewData('products')->total());
        $this->actingAs($admin)->get(route('products.index', ['page' => 2]))->assertOk();
    }

    public function test_no_matches_message(): void
    {
        $admin = User::factory()->admin()->create();
        Product::factory()->create();

        $this->actingAs($admin)->get(route('products.index', ['q' => 'zzzz']))
            ->assertOk()->assertSee('No products match your search.');
    }

    public function test_category_seeder_creates_five_and_is_idempotent(): void
    {
        $this->seed(CategorySeeder::class);
        $this->seed(CategorySeeder::class);

        $this->assertSame(5, Category::count());
        $this->assertTrue(Category::where('name', 'Tools & Equipment')->exists());
    }
}
