<?php

namespace Tests\Feature;

use Tests\TestCase;

class ComponentsRenderTest extends TestCase
{
    public function test_badge_shows_its_text(): void
    {
        $this->blade('<x-status-badge tone="danger">Out of stock</x-status-badge>')
            ->assertSee('Out of stock')->assertSee('bg-danger-soft', false);
    }

    public function test_money_component(): void
    {
        $this->blade('<x-money :amount="1250" class="font-bold" />')
            ->assertSee('₱1,250.00')->assertSee('num', false)->assertSee('font-bold', false);
    }

    public function test_field_error_wiring(): void
    {
        $this->withViewErrors(['sku' => 'That SKU is already used.'])
            ->blade('<x-field label="SKU" name="sku" />')
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('aria-describedby="sku-error"', false)
            ->assertSee('id="sku-error"', false)
            ->assertSee('That SKU is already used.');
    }

    public function test_field_hint_and_password_never_filled(): void
    {
        $this->blade('<x-field label="Name" name="name" hint="As on the ID" value="Juan" />')
            ->assertSee('id="name-hint"', false)->assertSee('aria-describedby="name-hint"', false)
            ->assertSee('value="Juan"', false);

        $this->blade('<x-field label="Password" name="password" type="password" value="secret" />')
            ->assertDontSee('secret');
    }

    public function test_field_renders_slot_instead_of_input(): void
    {
        $this->blade('<x-field label="Unit" name="unit"><select id="unit" name="unit"></select></x-field>')
            ->assertSee('<select', false)->assertDontSee('<input', false);
    }

    public function test_button_variants(): void
    {
        $this->blade('<x-button href="/x">Go</x-button>')->assertSee('<a href="/x"', false);
        $this->blade('<x-button type="submit">Save</x-button>')->assertSee('<button type="submit"', false);
    }

    public function test_flash(): void
    {
        $this->withSession(['success' => 'Product saved.'])->blade('<x-flash />')
            ->assertSee('role="status"', false)->assertSee('Product saved.')->assertSee('Dismiss');
        $this->withSession(['error' => 'Not enough stock.'])->blade('<x-flash />')
            ->assertSee('role="alert"', false)->assertSee('Not enough stock.');
        $this->flushSession();
        $this->assertSame('', trim((string) $this->blade('<x-flash />')));
    }

    public function test_layout_pieces_render(): void
    {
        $this->blade('<x-card title="Recent sales">Body</x-card>')->assertSee('Recent sales')->assertSee('Body');
        $this->blade('<x-stat-tile label="Sales today" value="₱10.00" :accent="true" />')->assertSee('Sales today')->assertSee('border-l-gold', false);
        $this->blade('<x-page-header title="Products" description="All items" />')->assertSee('Products')->assertSee('All items');
        $this->blade('<x-table><x-slot:head><th>Name</th></x-slot:head><tr><td>Urea</td></tr></x-table>')->assertSee('Urea');
        $this->blade('<x-table empty="Nothing here yet."><x-slot:head><th>Name</th></x-slot:head></x-table>')->assertSee('Nothing here yet.');
    }

    public function test_empty_state(): void
    {
        $this->blade('<x-empty-state title="No products yet">Add your first product.</x-empty-state>')
            ->assertSee('No products yet')->assertSee('Add your first product.');
    }

    public function test_confirm_dialog(): void
    {
        $this->blade('<x-confirm-dialog title="Void sale?" message="Stock will be restored." confirm-label="Void sale" variant="danger" trigger-label="Void" action="/sales/1/void" method="PATCH" />')
            ->assertSee('<dialog', false)->assertSee('Void sale?')->assertSee('name="_token"', false)
            ->assertSee('name="_method" value="PATCH"', false)->assertSee('aria-labelledby', false);
    }

    public function test_guest_layout(): void
    {
        $this->blade('<x-layouts.guest title="Sign in"><p>Slot content</p></x-layouts.guest>')
            ->assertSee(config('app.name'))->assertSee('Slot content')->assertSee('Sign in - ');
    }
}
