<?php
namespace Database\Factories;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Grade> */
class GradeFactory extends Factory
{
    public function definition(): array
    {
        return ['foundation_id' => null, 'school_id' => null, 'student_id' => Student::factory(), 'subject_id' => Subject::factory(), 'teacher_id' => null, 'academic_year_id' => null, 'recorded_by' => null, 'semester' => 1, 'score' => fake()->numberBetween(55, 100), 'notes' => null];
    }
    public function configure(): static
    {
        return $this->afterMaking(function ($m) {
            if ($m->student_id) {
                $s = Student::withoutGlobalScopes()->find($m->student_id);
                if ($s) { $m->school_id = $s->school_id; $m->foundation_id = $s->foundation_id; $m->academic_year_id = $s->academic_year_id; }
            }
            if ($m->subject_id) {
                $sub = Subject::withoutGlobalScopes()->find($m->subject_id);
                if ($sub && empty($m->school_id)) { $m->school_id = $sub->school_id; $m->foundation_id = $sub->foundation_id; }
            }
        });
    }
}
