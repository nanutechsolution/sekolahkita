<?php
namespace Database\Factories;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\AcademicYear> */
class AcademicYearFactory extends Factory
{
    public function definition(): array
    {
        $y = fake()->year();
        return ['foundation_id' => null, 'school_id' => School::factory(), 'name' => $y.'/'.($y + 1), 'starts_at' => $y.'-07-01', 'ends_at' => ($y + 1).'-06-30', 'is_active' => true];
    }
    public function configure(): static
    {
        return $this->afterMaking(function ($m) {
            if (empty($m->foundation_id) && $m->school_id) { $m->foundation_id = School::withoutGlobalScopes()->find($m->school_id)?->foundation_id; }
        });
    }
}
