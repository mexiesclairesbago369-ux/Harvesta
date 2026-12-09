<?php

namespace Database\Factories;

use App\Enums\PaymentType;
use App\Enums\SaleStatus;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Records only: no stock changes. Use SaleService for real sales.
 *
 * @extends Factory<Sale>
 */
class SaleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $total = fake()->randomFloat(2, 100, 5000);

        return [
            'number' => 'HV-'.str_pad((string) fake()->unique()->numberBetween(1, 999999), 6, '0', STR_PAD_LEFT),
            'customer_id' => null,
            'sold_at' => now(),
            'subtotal' => $total,
            'discount' => 0,
            'total' => $total,
            'payment_type' => PaymentType::Cash,
            'amount_tendered' => $total,
            'change_due' => 0,
            'status' => SaleStatus::Completed,
            'cashier_id' => User::factory(),
        ];
    }

    public function voided(): static
    {
        return $this->state(fn () => [
            'status' => SaleStatus::Voided,
            'voided_at' => now(),
            'void_reason' => 'Entered by mistake',
            'voided_by' => User::factory()->admin(),
        ]);
    }
}
