<?php

namespace Database\Factories;

use App\Models\Delivery;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Creates the delivery record only; use InventoryService::receiveDelivery() to change stock.
 *
 * @extends Factory<Delivery>
 */
class DeliveryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reference' => 'DR-'.fake()->unique()->numberBetween(1000, 99999),
            'supplier_id' => Supplier::factory(),
            'received_on' => now()->toDateString(),
            'total_cost' => 0,
            'notes' => null,
            'received_by' => User::factory()->admin(),
        ];
    }
}
