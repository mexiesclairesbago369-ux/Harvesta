<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Models\CreditPayment;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Records only: no balance checks. Use CreditService::recordPayment for real payments.
 *
 * @extends Factory<CreditPayment>
 */
class CreditPaymentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'amount' => fake()->randomFloat(2, 100, 2000),
            'method' => PaymentMethod::Cash,
            'paid_at' => now(),
            'reference' => null,
            'received_by' => User::factory(),
            'notes' => null,
        ];
    }
}
