<?php
namespace Database\Factories;
use App\Enums\StudentStatus;
use App\Models\School;
use App\Models\SchoolClass;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Student> */
class StudentFactory extends Factory
{
    public function definition(): array
    {
        return ['foundation_id' => null, 'school_id' => School::factory(), 'class_id' => null, 'academic_year_id' => null, 'nis' => (string) fake()->unique()->numberBetween(1000, 999999), 'nisn' => null, 'name' => fake()->name(), 'gender' => fake()->randomElement(['L', 'P']), 'birth_place' => fake()->city(), 'birth_date' => fake()->dateTimeBetween('-15 years', '-6 years')->format('Y-m-d'), 'address' => fake()->address(), 'parent_name' => fake()->name(), 'parent_phone' => '0812'.fake()->numerify('########'), 'status' => StudentStatus::Active, 'tuition_discount_percent' => 0, 'tuition_discount_amount' => 0];
    }
    public function configure(): static
    {
        return $this->afterMaking(function ($m) {
            if (empty($m->foundation_id) && $m->school_id) { $m->foundation_id = School::withoutGlobalScopes()->find($m->school_id)?->foundation_id; }
            if (empty($m->class_id) && $m->school_id) {
                $c = SchoolClass::withoutGlobalScopes()->where('school_id', $m->school_id)->first()
                    ?? SchoolClass::factory()->create(['foundation_id' => $m->foundation_id, 'school_id' => $m->school_id]);
                $m->class_id = $c->id; $m->academic_year_id = $c->academic_year_id;
            }
        });
    }
}
