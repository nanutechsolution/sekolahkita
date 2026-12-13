<?php
namespace Database\Factories;
use App\Enums\AttendanceStatus;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Attendance> */
class AttendanceFactory extends Factory
{
    public function definition(): array
    {
        return ['foundation_id' => null, 'school_id' => null, 'student_id' => Student::factory(), 'class_id' => null, 'recorded_by' => null, 'date' => now()->toDateString(), 'status' => AttendanceStatus::Present, 'notes' => null];
    }
    public function configure(): static
    {
        return $this->afterMaking(function ($m) {
            if ($m->student_id) {
                $s = Student::withoutGlobalScopes()->find($m->student_id);
                if ($s) { $m->school_id = $s->school_id; $m->foundation_id = $s->foundation_id; $m->class_id = $s->class_id; }
            }
        });
    }
}
