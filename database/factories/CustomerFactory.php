<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $first = fake()->randomElement(['Rolando', 'Marites', 'Jun', 'Elena', 'Danilo', 'Nenita', 'Romeo', 'Luzviminda', 'Edgardo', 'Corazon', 'Pedro', 'Rosalinda']);
        $last = fake()->randomElement(['dela Cruz', 'Santos', 'Bautista', 'Villanueva', 'Magsaysay', 'Pascual', 'Manalo', 'Aquino', 'Dizon', 'Ramos', 'Mendoza', 'Salvador']);

        return [
            'name' => $first.' '.$last,
            'phone' => '09'.fake()->numerify('## ### ####'),
            'address' => fake()->randomElement(['Brgy. San Isidro', 'Brgy. Maligaya', 'Brgy. Sto. Niño', 'Brgy. Bagong Sikat', 'Brgy. Poblacion']).', '.fake()->randomElement(['Cabanatuan City', 'Gapan City', 'San Jose City', 'Tarlac City', 'Science City of Muñoz']),
            'farm_notes' => fake()->optional(0.6)->randomElement(['2 hectares of irrigated rice', '1.5 hectares of corn', 'Vegetable farm, 1 hectare', 'Backyard hog and poultry']),
            'credit_limit' => 10000,
            'notes' => null,
        ];
    }
}
