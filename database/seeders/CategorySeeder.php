<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Fertilizers' => 'Complete, urea, ammonium sulfate and organic fertilizers.',
            'Seeds' => 'Rice, corn and vegetable seeds for planting.',
            'Agrochemicals' => 'Insecticides, herbicides and fungicides.',
            'Animal Feeds' => 'Feeds for hogs, poultry, cattle and fish.',
            'Tools & Equipment' => 'Sprayers, hand tools and farm equipment.',
        ];

        foreach ($categories as $name => $description) {
            Category::firstOrCreate(['name' => $name], ['description' => $description]);
        }
    }
}
