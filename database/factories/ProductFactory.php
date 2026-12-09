<?php

namespace Database\Factories;

use App\Enums\ProductUnit;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $cost = fake()->randomFloat(2, 50, 1500);

        return [
            'sku' => 'SKU-'.strtoupper(fake()->unique()->bothify('????###')),
            'name' => fake()->randomElement(['Complete Fertilizer 14-14-14', 'Urea 46-0-0', 'Hybrid Rice Seed', 'Layer Mash', 'Hog Grower Pellets', 'Knapsack Sprayer']).' '.fake()->unique()->numberBetween(1, 99999),
            'category_id' => Category::factory(),
            'brand' => fake()->randomElement(['AgriPlus', 'GreenField', 'FarmWise', null]),
            'unit' => ProductUnit::Sack,
            'unit_size' => '50 kg',
            'cost_price' => $cost,
            'selling_price' => round($cost * 1.2, 2),
            'stock_on_hand' => 10,
            'reorder_level' => 5,
            'is_active' => true,
            'notes' => null,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    public function outOfStock(): static
    {
        return $this->state(['stock_on_hand' => 0]);
    }

    public function lowStock(): static
    {
        return $this->state(['stock_on_hand' => 3, 'reorder_level' => 5]);
    }
}
