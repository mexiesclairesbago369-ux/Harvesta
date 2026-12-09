<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Sale;
use App\Models\User;

class SalePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Sale $sale): bool
    {
        return $user->is_active;
    }

    public function create(User $user): bool
    {
        return $user->is_active;
    }

    public function void(User $user, Sale $sale): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    /** Unit cost and profit are admin-only. */
    public function viewCost(User $user, Sale $sale): bool
    {
        return $user->is_active && $user->isAdmin();
    }
}
