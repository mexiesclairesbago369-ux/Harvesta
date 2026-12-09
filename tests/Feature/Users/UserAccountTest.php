<?php

declare(strict_types=1);

namespace Tests\Feature\Users;

use App\Enums\UserRole;
use App\Exceptions\UserAccountException;
use App\Models\User;
use App\Services\UserAccountService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserAccountTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $over = []): array
    {
        return array_merge([
            'name' => 'Maria Santos',
            'email' => 'maria@example.test',
            'role' => 'cashier',
            'password' => 'secret-pass-1',
            'password_confirmation' => 'secret-pass-1',
        ], $over);
    }

    public function test_cashier_gets_403_on_every_users_route(): void
    {
        $cashier = User::factory()->cashier()->create();
        $other = User::factory()->cashier()->create();

        $this->actingAs($cashier);
        $this->get(route('users.index'))->assertForbidden();
        $this->get(route('users.create'))->assertForbidden();
        $this->post(route('users.store'), $this->payload())->assertForbidden();
        $this->get(route('users.edit', $other))->assertForbidden();
        $this->put(route('users.update', $other), $this->payload())->assertForbidden();
        $this->patch(route('users.deactivate', $other))->assertForbidden();
        $this->patch(route('users.activate', $other))->assertForbidden();
    }

    public function test_admin_can_list_and_search(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Owner Boss']);
        User::factory()->cashier()->create(['name' => 'Juan Dela Cruz', 'email' => 'juan@example.test']);
        User::factory()->cashier()->inactive()->create(['name' => 'Pedro Penduko']);

        $this->actingAs($admin)->get(route('users.index'))
            ->assertOk()->assertSee('Juan Dela Cruz')->assertSee('Pedro Penduko')->assertSee('You');

        $this->actingAs($admin)->get(route('users.index', ['q' => 'juan@']))
            ->assertSee('Juan Dela Cruz')->assertDontSee('Pedro Penduko');

        $this->actingAs($admin)->get(route('users.index', ['status' => 'inactive']))
            ->assertSee('Pedro Penduko')->assertDontSee('Juan Dela Cruz');
    }

    public function test_admin_creates_user_who_can_log_in(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('users.store'), $this->payload())
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success', 'Account created for Maria Santos.');

        $user = User::where('email', 'maria@example.test')->firstOrFail();
        $this->assertNotSame('secret-pass-1', $user->password);
        $this->assertTrue($user->is_active);
        $this->assertSame(UserRole::Cashier, $user->role);

        auth()->logout();
        $this->post(route('login'), ['email' => 'maria@example.test', 'password' => 'secret-pass-1'])
            ->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }

    public function test_email_must_be_unique_and_password_validated(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->cashier()->create(['email' => 'taken@example.test']);

        $this->actingAs($admin)->post(route('users.store'), $this->payload(['email' => 'taken@example.test']))
            ->assertSessionHasErrors('email');
        $this->post(route('users.store'), $this->payload(['password' => 'short', 'password_confirmation' => 'short']))
            ->assertSessionHasErrors('password');
        $this->post(route('users.store'), $this->payload(['password_confirmation' => 'different']))
            ->assertSessionHasErrors('password');
    }

    public function test_edit_keeps_password_when_blank_and_changes_it_when_given(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->cashier()->create(['email' => 'old@example.test', 'password' => 'original-pass']);
        $hash = $user->password;

        $this->actingAs($admin)->put(route('users.update', $user), [
            'name' => 'New Name', 'email' => 'old@example.test', 'role' => 'cashier',
            'password' => '', 'password_confirmation' => '',
        ])->assertRedirect(route('users.index'));

        $user->refresh();
        $this->assertSame('New Name', $user->name);
        $this->assertSame($hash, $user->password);

        $this->put(route('users.update', $user), $this->payload(['email' => 'old@example.test', 'password' => 'brand-new-pass', 'password_confirmation' => 'brand-new-pass']))
            ->assertRedirect();
        $this->assertTrue(\Hash::check('brand-new-pass', $user->refresh()->password));
    }

    public function test_admin_cannot_deactivate_or_demote_themselves(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->admin()->create();

        $this->actingAs($admin)->patch(route('users.deactivate', $admin))
            ->assertSessionHas('error', "You can't deactivate your own account.");
        $this->put(route('users.update', $admin), $this->payload(['email' => $admin->email, 'role' => 'cashier']))
            ->assertSessionHas('error', "You can't remove your own admin role.");

        $admin->refresh();
        $this->assertTrue($admin->is_active);
        $this->assertSame(UserRole::Admin, $admin->role);
    }

    public function test_last_active_admin_cannot_be_demoted_or_deactivated_by_another_user(): void
    {
        $lastAdmin = User::factory()->admin()->create();
        User::factory()->admin()->inactive()->create();
        // The actor must be an admin to pass the policy, so run the service directly with a different actor.
        $actor = User::factory()->admin()->inactive()->create();
        $service = app(UserAccountService::class);

        try {
            $service->deactivate($actor, $lastAdmin);
            $this->fail('Expected exception');
        } catch (UserAccountException $e) {
            $this->assertSame('There must be at least one active admin.', $e->getMessage());
        }

        try {
            $service->update($actor, $lastAdmin, ['name' => 'X', 'email' => $lastAdmin->email, 'role' => 'cashier']);
            $this->fail('Expected exception');
        } catch (UserAccountException $e) {
            $this->assertSame('There must be at least one active admin.', $e->getMessage());
        }

        $lastAdmin->refresh();
        $this->assertTrue($lastAdmin->is_active);
        $this->assertSame(UserRole::Admin, $lastAdmin->role);
    }

    public function test_admin_can_deactivate_and_demote_another_admin_when_two_are_active(): void
    {
        $a = User::factory()->admin()->create();
        $b = User::factory()->admin()->create();
        $c = User::factory()->admin()->create();

        $this->actingAs($a)->patch(route('users.deactivate', $b))->assertSessionHas('success');
        $this->assertFalse($b->refresh()->is_active);

        $this->put(route('users.update', $c), $this->payload(['email' => $c->email, 'role' => 'cashier']))
            ->assertSessionHasNoErrors()->assertSessionMissing('error');
        $this->assertSame(UserRole::Cashier, $c->refresh()->role);
    }

    public function test_deactivate_then_activate_toggles_flag(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->cashier()->create();

        $this->actingAs($admin)->patch(route('users.deactivate', $user));
        $this->assertFalse($user->refresh()->is_active);
        $this->patch(route('users.activate', $user));
        $this->assertTrue($user->refresh()->is_active);
    }

    public function test_deactivated_user_is_signed_out_on_next_request(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->cashier()->create();

        $this->actingAs($user)->get(route('pos.index'))->assertOk();
        $this->actingAs($admin)->patch(route('users.deactivate', $user));

        $this->actingAs($user->refresh())->get(route('pos.index'))->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
