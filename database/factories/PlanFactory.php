<?php
namespace Database\Factories;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
/** @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Plan> */
class PlanFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->randomElement(['Dasar', 'Pro', 'Unggulan']).fake()->numberBetween(1, 999);
        return ['name' => $name, 'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1, 99999), 'price_monthly' => 149000, 'max_schools' => 1, 'max_students' => 300, 'features' => ['spp' => true], 'is_active' => true];
    }
}
