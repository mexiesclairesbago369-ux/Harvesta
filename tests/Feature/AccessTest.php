<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        foreach (['/', '/pos', '/dashboard'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_cashier_cannot_see_dashboard(): void
    {
        $this->actingAs(User::factory()->cashier()->create())->get('/dashboard')->assertForbidden();
    }

    public function test_admin_sees_dashboard(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/dashboard')->assertOk()->assertSee('Dashboard');
    }

    public function test_both_roles_see_pos(): void
    {
        foreach ([User::factory()->admin()->create(), User::factory()->cashier()->create()] as $user) {
            $this->actingAs($user)->get('/pos')->assertOk()->assertSee('Point of sale');
        }
    }

    public function test_home_redirects_by_role(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/')->assertRedirect(route('dashboard'));
        $this->actingAs(User::factory()->cashier()->create())->get('/')->assertRedirect(route('pos.index'));
    }

    public function test_deactivated_user_is_signed_out_on_next_request(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/pos')->assertOk();
        $user->update(['is_active' => false]);

        $this->get('/pos')->assertRedirect('/login')->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_navigation_hides_dashboard_from_cashier(): void
    {
        $url = route('dashboard');
        $this->actingAs(User::factory()->cashier()->create())->get('/pos')->assertDontSee('href="'.$url.'"', false);
        $this->actingAs(User::factory()->admin()->create())->get('/pos')->assertSee('href="'.$url.'"', false);
    }
}
