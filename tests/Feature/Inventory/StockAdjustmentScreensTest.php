<?php

namespace Tests\Feature\Inventory;

use App\Models\Product;
use App\Models\StockAdjustment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockAdjustmentScreensTest extends TestCase
{
    use RefreshDatabase;

    private function submit(User $user, Product $product, array $data)
    {
        return $this->actingAs($user)->post(route('products.adjustments.store', $product), $data);
    }

    public function test_cashier_is_forbidden(): void
    {
        $cashier = User::factory()->cashier()->create();
        $product = Product::factory()->create();

        $this->actingAs($cashier)->get(route('products.adjustments.create', $product))->assertForbidden();
        $this->submit($cashier, $product, ['direction' => 'add', 'quantity' => 1, 'reason' => 'damaged'])->assertForbidden();
    }

    public function test_admin_sees_form(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['stock_on_hand' => 7]);

        $this->actingAs($admin)->get(route('products.adjustments.create', $product))
            ->assertOk()->assertSee('Save adjustment')->assertSee('Add to stock');
    }

    public function test_add_and_remove_work(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['stock_on_hand' => 10]);

        $this->submit($admin, $product, ['direction' => 'add', 'quantity' => 5, 'reason' => 'count_correction'])
            ->assertRedirect(route('products.show', $product))
            ->assertSessionHas('success', 'Stock adjusted. New balance: 15 sacks.');
        $this->submit($admin, $product, ['direction' => 'remove', 'quantity' => 3, 'reason' => 'damaged']);

        $this->assertSame(12, $product->fresh()->stock_on_hand);
        $this->assertSame(2, StockAdjustment::count());
    }

    public function test_over_removal_gives_quantity_error_not_500(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['stock_on_hand' => 2]);

        $this->submit($admin, $product, ['direction' => 'remove', 'quantity' => 5, 'reason' => 'damaged'])
            ->assertStatus(302)
            ->assertSessionHasErrors('quantity')
            ->assertSessionHasInput('quantity', 5);

        $this->assertSame(2, $product->fresh()->stock_on_hand);
        $this->assertSame(0, StockAdjustment::count());
    }

    public function test_notes_required_for_other(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create();

        $this->submit($admin, $product, ['direction' => 'add', 'quantity' => 1, 'reason' => 'other'])
            ->assertSessionHasErrors('notes');
        $this->submit($admin, $product, ['direction' => 'add', 'quantity' => 1, 'reason' => 'other', 'notes' => 'Found behind shelf'])
            ->assertSessionDoesntHaveErrors();
    }
}
