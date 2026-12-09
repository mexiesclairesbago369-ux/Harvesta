<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders_without_register_or_forgot_links(): void
    {
        $this->get('/login')->assertOk()->assertSee('Sign in')->assertSee(config('app.name'))
            ->assertDontSee('Register')->assertDontSee('Forgot');
    }

    public function test_admin_lands_on_dashboard(): void
    {
        $user = User::factory()->admin()->create();
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_cashier_lands_on_pos(): void
    {
        $user = User::factory()->cashier()->create();
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/pos');
        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_is_refused(): void
    {
        $user = User::factory()->create();
        $this->post('/login', ['email' => $user->email, 'password' => 'nope'])
            ->assertSessionHasErrors(['email' => "Those details don't match an account."]);
        $this->assertGuest();
    }

    public function test_inactive_user_is_refused(): void
    {
        $user = User::factory()->inactive()->create();
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'This account has been deactivated. Ask an admin to turn it back on.']);
        $this->assertGuest();
    }

    public function test_login_is_throttled_after_five_failures(): void
    {
        $user = User::factory()->create();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'nope']);
        }
        $response = $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many sign-in attempts', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_attempts_on_a_deactivated_account_count_towards_the_throttle(): void
    {
        $user = User::factory()->inactive()->create();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        }
        $this->assertTrue(RateLimiter::tooManyAttempts(Str::lower($user->email).'|127.0.0.1', 5));

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_logout(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
        $this->actingAs($user)->get('/logout')->assertStatus(405);
    }

    public function test_signed_in_user_visiting_login_goes_home(): void
    {
        $this->actingAs(User::factory()->create())->get('/login')->assertRedirect('/');
    }
}
