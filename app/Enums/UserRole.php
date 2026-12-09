<?php

declare(strict_types=1);

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Cashier = 'cashier';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Cashier => 'Cashier',
        };
    }

    public function homeRoute(): string
    {
        return match ($this) {
            self::Admin => 'dashboard',
            self::Cashier => 'pos.index',
        };
    }
}
