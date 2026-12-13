<?php
namespace Database\Factories;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\TuitionSetting> */
class TuitionSettingFactory extends Factory
{
    public function definition(): array
    {
        return ['foundation_id' => null, 'school_id' => School::factory(), 'class_id' => null, 'academic_year_id' => null, 'name' => 'SPP', 'amount' => 250000, 'due_day' => 10, 'is_active' => true];
    }
    public function configure(): static
    {
        return $this->afterMaking(function ($m) {
            if (empty($m->foundation_id) && $m->school_id) { $m->foundation_id = School::withoutGlobalScopes()->find($m->school_id)?->foundation_id; }
        });
    }
}
