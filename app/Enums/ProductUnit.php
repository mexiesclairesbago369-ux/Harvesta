<?php

declare(strict_types=1);

namespace App\Enums;

enum ProductUnit: string
{
    case Sack = 'sack';
    case Bag = 'bag';
    case Kg = 'kg';
    case Liter = 'liter';
    case Bottle = 'bottle';
    case Pack = 'pack';
    case Piece = 'piece';

    public function label(): string
    {
        return match ($this) {
            self::Sack => 'Sack',
            self::Bag => 'Bag',
            self::Kg => 'Kilogram',
            self::Liter => 'Liter',
            self::Bottle => 'Bottle',
            self::Pack => 'Pack',
            self::Piece => 'Piece',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
