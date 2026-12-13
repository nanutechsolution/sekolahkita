<?php
namespace Database\Factories;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Subject> */
class SubjectFactory extends Factory
{
    public function definition(): array
    {
        static $i = 0; $i++;
        return ['foundation_id' => null, 'school_id' => School::factory(), 'name' => fake()->unique()->randomElement(['Matematika','Bahasa Indonesia','IPA','IPS','Bahasa Inggris','PJOK','Seni Budaya','Agama']).'-'.$i, 'code' => 'MP'.$i];
    }
    public function configure(): static
    {
        return $this->afterMaking(function ($m) {
            if (empty($m->foundation_id) && $m->school_id) { $m->foundation_id = School::withoutGlobalScopes()->find($m->school_id)?->foundation_id; }
        });
    }
}
