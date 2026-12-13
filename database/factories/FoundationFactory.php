<?php
namespace Database\Factories;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
/** @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Foundation> */
class FoundationFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->company();
        return ['name' => $name, 'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1, 999999), 'email' => fake()->companyEmail(), 'phone' => fake()->phoneNumber()];
    }
}
