import os
base = os.path.join(os.path.dirname(__file__), '..', 'database', 'factories')
os.makedirs(base, exist_ok=True)

def write(name, body):
    open(os.path.join(base, name + 'Factory.php'), 'w').write(body)

write('Foundation', """<?php
namespace Database\\Factories;
use Illuminate\\Database\\Eloquent\\Factories\\Factory;
use Illuminate\\Support\\Str;
/** @extends \\Illuminate\\Database\\Eloquent\\Factories\\Factory<\\App\\Models\\Foundation> */
class FoundationFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->company();
        return ['name' => $name, 'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1, 999999), 'email' => fake()->companyEmail(), 'phone' => fake()->phoneNumber()];
    }
}
""")

write('School', """<?php
namespace Database\\Factories;
use App\\Models\\Foundation;
use Illuminate\\Database\\Eloquent\\Factories\\Factory;
use Illuminate\\Support\\Str;
/** @extends \\Illuminate\\Database\\Eloquent\\Factories\\Factory<\\App\\Models\\School> */
class SchoolFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->words(2, true);
        return ['foundation_id' => Foundation::factory(), 'name' => ucwords($name), 'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1, 999999), 'level' => fake()->randomElement(['sd', 'smp', 'sma', 'smk']), 'email' => fake()->schoolEmail(), 'gateway_driver' => 'sandbox', 'settings' => ['report' => ['curriculum_label' => 'Kurikulum Merdeka', 'predicate_thresholds' => ['A' => 90, 'B' => 80, 'C' => 70]]]];
    }
}
""")

write('Plan', """<?php
namespace Database\\Factories;
use Illuminate\\Database\\Eloquent\\Factories\\Factory;
use Illuminate\\Support\\Str;
/** @extends \\Illuminate\\Database\\Eloquent\\Factories\\Factory<\\App\\Models\\Plan> */
class PlanFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->randomElement(['Dasar', 'Pro', 'Unggulan']).fake()->numberBetween(1, 999);
        return ['name' => $name, 'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1, 99999), 'price_monthly' => 149000, 'max_schools' => 1, 'max_students' => 300, 'features' => ['spp' => true], 'is_active' => true];
    }
}
""")

write('AcademicYear', """<?php
namespace Database\\Factories;
use App\\Models\\School;
use Illuminate\\Database\\Eloquent\\Factories\\Factory;
/** @extends \\Illuminate\\Database\\Eloquent\\Factories\\Factory<\\App\\Models\\AcademicYear> */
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
""")

write('SchoolClass', """<?php
namespace Database\\Factories;
use App\\Models\\AcademicYear;
use App\\Models\\School;
use Illuminate\\Database\\Eloquent\\Factories\\Factory;
/** @extends \\Illuminate\\Database\\Eloquent\\Factories\\Factory<\\App\\Models\\SchoolClass> */
class SchoolClassFactory extends Factory
{
    protected $model = \\App\\Models\\SchoolClass::class;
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
""")

write('Subject', """<?php
namespace Database\\Factories;
use App\\Models\\School;
use Illuminate\\Database\\Eloquent\\Factories\\Factory;
/** @extends \\Illuminate\\Database\\Eloquent\\Factories\\Factory<\\App\\Models\\Subject> */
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
""")

write('Teacher', """<?php
namespace Database\\Factories;
use App\\Enums\\Role;
use App\\Models\\School;
use App\\Models\\User;
use Illuminate\\Database\\Eloquent\\Factories\\Factory;
/** @extends \\Illuminate\\Database\\Eloquent\\Factories\\Factory<\\App\\Models\\Teacher> */
class TeacherFactory extends Factory
{
    public function definition(): array
    {
        return ['foundation_id' => null, 'school_id' => School::factory(), 'user_id' => null, 'nip' => (string) fake()->unique()->numberBetween(100000000, 999999999), 'name' => fake()->name()];
    }
    public function configure(): static
    {
        return $this->afterMaking(function ($m) {
            if (empty($m->foundation_id) && $m->school_id) { $m->foundation_id = School::withoutGlobalScopes()->find($m->school_id)?->foundation_id; }
        });
    }
    public function withUser(array $attrs = []): static
    {
        return $this->afterMaking(function ($m) use ($attrs) {
            if (empty($m->user_id)) {
                $u = User::factory()->create(array_merge(['role' => Role::Teacher, 'foundation_id' => $m->foundation_id, 'school_id' => $m->school_id, 'name' => $m->name], $attrs));
                $m->user_id = $u->id;
            }
        });
    }
}
""")

write('Student', """<?php
namespace Database\\Factories;
use App\\Enums\\StudentStatus;
use App\\Models\\School;
use App\\Models\\SchoolClass;
use Illuminate\\Database\\Eloquent\\Factories\\Factory;
/** @extends \\Illuminate\\Database\\Eloquent\\Factories\\Factory<\\App\\Models\\Student> */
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
""")

write('TuitionSetting', """<?php
namespace Database\\Factories;
use App\\Models\\School;
use Illuminate\\Database\\Eloquent\\Factories\\Factory;
/** @extends \\Illuminate\\Database\\Eloquent\\Factories\\Factory<\\App\\Models\\TuitionSetting> */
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
""")

write('Invoice', """<?php
namespace Database\\Factories;
use App\\Enums\\InvoiceStatus;
use App\\Models\\School;
use App\\Models\\Student;
use Illuminate\\Database\\Eloquent\\Factories\\Factory;
/** @extends \\Illuminate\\Database\\Eloquent\\Factories\\Factory<\\App\\Models\\Invoice> */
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
""")

write('Grade', """<?php
namespace Database\\Factories;
use App\\Models\\Student;
use App\\Models\\Subject;
use Illuminate\\Database\\Eloquent\\Factories\\Factory;
/** @extends \\Illuminate\\Database\\Eloquent\\Factories\\Factory<\\App\\Models\\Grade> */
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
""")

write('Attendance', """<?php
namespace Database\\Factories;
use App\\Enums\\AttendanceStatus;
use App\\Models\\Student;
use Illuminate\\Database\\Eloquent\\Factories\\Factory;
/** @extends \\Illuminate\\Database\\Eloquent\\Factories\\Factory<\\App\\Models\\Attendance> */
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
""")

write('Subscription', """<?php
namespace Database\\Factories;
use App\\Enums\\SubscriptionStatus;
use App\\Models\\Foundation;
use App\\Models\\Plan;
use Illuminate\\Database\\Eloquent\\Factories\\Factory;
/** @extends \\Illuminate\\Database\\Eloquent\\Factories\\Factory<\\App\\Models\\Subscription> */
class SubscriptionFactory extends Factory
{
    public function definition(): array
    {
        return ['foundation_id' => Foundation::factory(), 'plan_id' => Plan::factory(), 'status' => SubscriptionStatus::Trial, 'trial_ends_at' => now()->addDays(14), 'current_period_end' => now()->addDays(14), 'provider_ref' => null];
    }
}
""")
print('factories done')
