<?php
namespace Database\Factories;
use App\Enums\InvoiceStatus;
use App\Models\School;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Invoice> */
class InvoiceFactory extends Factory
{
    public function definition(): array
    {
        return ['foundation_id' => null, 'school_id' => School::factory(), 'student_id' => Student::factory(), 'academic_year_id' => null, 'number' => 'INV-TEST-'.fake()->unique()->numberBetween(1, 999999999), 'title' => 'SPP', 'period' => now()->format('Y-m'), 'amount' => 250000, 'discount_amount' => 0, 'amount_paid' => 0, 'status' => InvoiceStatus::Unpaid, 'due_date' => now()->addDays(5)->toDateString()];
    }
    public function configure(): static
    {
        return $this->afterMaking(function ($m) {
            if ($m->student_id) {
                $s = Student::withoutGlobalScopes()->find($m->student_id);
                if ($s) { $m->school_id = $s->school_id; $m->foundation_id = $s->foundation_id; $m->academic_year_id = $s->academic_year_id; }
            }
        });
    }
}
