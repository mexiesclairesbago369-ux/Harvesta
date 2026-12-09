<?php

namespace Database\Factories;

use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Supplier>
 */
class SupplierFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->randomElement([
            'Nueva Ecija Agri Distributors', 'Central Luzon Feeds Trading', 'Pampanga Seed Growers Supply',
            'Tarlac Fertilizer Depot', 'Bulacan Agrochem Trading', 'Golden Harvest Farm Inputs',
            'Isabela Agri Wholesale', 'Pangasinan Farm Tools Corp.', 'Laguna Crop Care Supply',
            'Bukidnon Feed Mills Inc.',
        ]).' '.fake()->unique()->numberBetween(1, 9999);

        return [
            'name' => $name,
            'contact_person' => fake('en_PH')->name(),
            'phone' => '09'.fake()->numerify('## ### ####'),
            'email' => fake()->unique()->safeEmail(),
            'address' => fake()->randomElement(['Brgy. San Isidro, Cabanatuan City', 'Brgy. Sto. Rosario, Angeles City', 'Brgy. Maligaya, Tarlac City', 'Brgy. Poblacion, Malolos']),
            'notes' => null,
        ];
    }
}
