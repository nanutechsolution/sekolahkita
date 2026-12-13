<?php
namespace Database\Factories;
use App\Models\Foundation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
/** @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\School> */
class SchoolFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->words(2, true);
        return ['foundation_id' => Foundation::factory(), 'name' => ucwords($name), 'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1, 999999), 'level' => fake()->randomElement(['sd', 'smp', 'sma', 'smk']), 'email' => fake()->companyEmail(), 'gateway_driver' => 'sandbox', 'settings' => ['report' => ['curriculum_label' => 'Kurikulum Merdeka', 'predicate_thresholds' => ['A' => 90, 'B' => 80, 'C' => 70]]]];
    }
}
