<?php

namespace Tests\Feature\Sales;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosScreenTest extends TestCase
{
    use RefreshDatabase;

    public function test_pos_renders_for_both_roles(): void
    {
        foreach ([User::factory()->admin()->create(), User::factory()->cashier()->create()] as $user) {
            $this->actingAs($user)->get(route('pos.index'))->assertOk()->assertSee('Complete sale');
        }
    }

    public function test_catalog_json_has_active_products_only(): void
    {
        $active = Product::factory()->create(['name' => 'Urea Active Test']);
        $inactive = Product::factory()->inactive()->create(['name' => 'Hidden Inactive Test']);

        $response = $this->actingAs(User::factory()->cashier()->create())->get(route('pos.index'))->assertOk();

        $response->assertSee('Urea Active Test')->assertDontSee('Hidden Inactive Test');
        $catalog = $response->viewData('catalog');
        $this->assertSame([$active->id], array_column($catalog, 'id'));
        $this->assertNotContains($inactive->id, array_column($catalog, 'id'));
    }

    public function test_search_field_is_focused_on_load(): void
    {
        $this->actingAs(User::factory()->cashier()->create())->get(route('pos.index'))
            ->assertOk()->assertSee('id="pos-search"', false)->assertSee('autofocus', false);
    }

    public function test_guests_are_redirected(): void
    {
        $this->get(route('pos.index'))->assertRedirect(route('login'));
    }
}
