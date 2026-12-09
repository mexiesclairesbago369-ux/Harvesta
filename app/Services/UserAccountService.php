<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Exceptions\UserAccountException;
use App\Models\User;
use Illuminate\Database\DatabaseManager;
use Illuminate\Pagination\LengthAwarePaginator;

final class UserAccountService
{
    public function __construct(private readonly DatabaseManager $db) {}

    /**
     * @return LengthAwarePaginator<int, User>
     */
    public function list(string $q, string $status): LengthAwarePaginator
    {
        return User::query()
            ->when($q !== '', fn ($query) => $query->where(
                fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")
            ))
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();
    }

    /**
     * @param  array{name: string, email: string, role: string, password?: string|null}  $data
     */
    public function create(array $data): User
    {
        return User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $data['role'],
            'password' => $data['password'],
            'is_active' => true,
        ]);
    }

    /**
     * @param  array{name: string, email: string, role: string, password?: string|null}  $data
     */
    public function update(User $actor, User $user, array $data): User
    {
        return $this->db->transaction(function () use ($actor, $user, $data): User {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            $newRole = UserRole::from($data['role']);

            if ($user->role === UserRole::Admin && $newRole !== UserRole::Admin) {
                if ($actor->is($user)) {
                    throw new UserAccountException("You can't remove your own admin role.");
                }
                $this->assertNotLastActiveAdmin($user);
            }

            $attributes = [
                'name' => $data['name'],
                'email' => $data['email'],
                'role' => $newRole,
            ];
            if (! empty($data['password'])) {
                $attributes['password'] = $data['password'];
            }

            $user->update($attributes);

            return $user;
        });
    }

    public function deactivate(User $actor, User $user): User
    {
        return $this->db->transaction(function () use ($actor, $user): User {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);

            if ($actor->is($user)) {
                throw new UserAccountException("You can't deactivate your own account.");
            }
            if ($user->isAdmin()) {
                $this->assertNotLastActiveAdmin($user);
            }

            $user->update(['is_active' => false]);

            return $user;
        });
    }

    public function activate(User $actor, User $user): User
    {
        $user->update(['is_active' => true]);

        return $user;
    }

    private function assertNotLastActiveAdmin(User $user): void
    {
        if (! $user->is_active) {
            return;
        }

        // Lock every active admin row so two admins can't demote or deactivate each other at once.
        $otherActiveAdmins = User::query()->active()
            ->where('role', UserRole::Admin)
            ->lockForUpdate()
            ->get(['id'])
            ->where('id', '!=', $user->id)
            ->count();

        if ($otherActiveAdmins === 0) {
            throw new UserAccountException('There must be at least one active admin.');
        }
    }
}
