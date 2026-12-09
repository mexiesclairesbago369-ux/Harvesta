<?php

declare(strict_types=1);

namespace App\Enums;

enum MovementType: string
{
    case Delivery = 'delivery';
    case Sale = 'sale';
    case SaleVoid = 'sale_void';
    case Adjustment = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            self::Delivery => 'Delivery',
            self::Sale => 'Sale',
            self::SaleVoid => 'Sale voided',
            self::Adjustment => 'Adjustment',
        };
    }
}
