<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Product $product): bool
    {
        return $user->is_active;
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function update(User $user, Product $product): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function deactivate(User $user, Product $product): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function adjustStock(User $user, Product $product): bool
    {
        return $user->is_active && $user->isAdmin();
    }
}
