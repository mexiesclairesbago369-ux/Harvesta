<?php

declare(strict_types=1);

namespace App\Enums;

/** How an utang payment is made. */
enum PaymentMethod: string
{
    case Cash = 'cash';
    case Gcash = 'gcash';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Cash',
            self::Gcash => 'GCash',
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
