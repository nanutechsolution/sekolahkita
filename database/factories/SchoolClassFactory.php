<?php
namespace Database\Factories;
use App\Models\AcademicYear;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\SchoolClass> */
class SchoolClassFactory extends Factory
{
    protected $model = \App\Models\SchoolClass::class;
    public function definition(): array
    {
        return ['foundation_id' => null, 'school_id' => School::factory(), 'academic_year_id' => AcademicYear::factory(), 'name' => fake()->randomElement(['1A', '2A', '3A', '7A', '10A']).fake()->numberBetween(1, 99), 'level' => '1', 'capacity' => 32];
    }
    public function configure(): static
    {
        return $this->afterMaking(function ($m) {
            if (empty($m->foundation_id) && $m->school_id) { $m->foundation_id = School::withoutGlobalScopes()->find($m->school_id)?->foundation_id; }
            if ($m->school_id && $m->academic_year_id) {
                $y = AcademicYear::withoutGlobalScopes()->find($m->academic_year_id);
                if ($y && (int) $y->school_id !== (int) $m->school_id) { $m->academic_year_id = AcademicYear::withoutGlobalScopes()->where('school_id', $m->school_id)->value('id'); }
            }
        });
    }
}
