<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentType: string
{
    case Cash = 'cash';
    case Gcash = 'gcash';
    case Utang = 'utang';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Cash',
            self::Gcash => 'GCash',
            self::Utang => 'Utang',
        };
    }

    /** Status badge tone. */
    public function tone(): string
    {
        return match ($this) {
            self::Cash => 'success',
            self::Gcash => 'neutral',
            self::Utang => 'gold',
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
