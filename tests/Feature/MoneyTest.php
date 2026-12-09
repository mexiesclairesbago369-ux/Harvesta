<?php

namespace Tests\Feature;

use App\Support\Money;
use Tests\TestCase;

class MoneyTest extends TestCase
{
    public function test_formats_positive_amounts(): void
    {
        $this->assertSame('₱50.00', Money::format(50));
        $this->assertSame('₱1,250.00', Money::format(1250));
        $this->assertSame('₱1,234,567.50', Money::format(1234567.5));
    }

    public function test_formats_negative_with_true_minus(): void
    {
        $this->assertSame("\u{2212}₱50.00", Money::format(-50));
    }

    public function test_null_is_zero(): void
    {
        $this->assertSame('₱0.00', Money::format(null));
    }

    public function test_string_decimals_and_rounding(): void
    {
        $this->assertSame('₱99.90', Money::format('99.90'));
        $this->assertSame('₱1.01', Money::format('1.005'));
        $this->assertSame("\u{2212}₱1.01", Money::format(-1.005));
    }
}
