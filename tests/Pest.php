<?php

use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\Foundation;
use App\Models\Plan;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TuitionSetting;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class)->in('Feature');
uses(TestCase::class)->in('Unit');

function makePlan(array $attrs = []): Plan
{
    return Plan::factory()->create(array_merge([
        'name' => 'Pro',
        'slug' => 'pro-test',
        'price_monthly' => 299000,
        'max_schools' => 3,
        'max_students' => 1000,
        'is_active' => true,
    ], $attrs));
}

/**
 * Build one foundation+school with a full cast of users and master data.
 * Returns an associative array of models.
 */
function makeSchoolContext(array $overrides = []): array
{
    TenantContext::clear();

    $foundation = Foundation::factory()->create($overrides['foundation'] ?? []);
    $school = School::factory()->create(array_merge([
        'foundation_id' => $foundation->id,
        'gateway_config' => ['secret' => 'test-rahasia-sekolah'],
    ], $overrides['school'] ?? []));

    $year = AcademicYear::factory()->create([
        'foundation_id' => $foundation->id,
        'school_id' => $school->id,
        'name' => '2026/2027',
        'starts_at' => '2026-07-01',
        'ends_at' => '2027-06-30',
        'is_active' => true,
    ]);

    $class = SchoolClass::factory()->create([
        'foundation_id' => $foundation->id,
        'school_id' => $school->id,
        'academic_year_id' => $year->id,
        'name' => 'VII-A',
        'level' => '7',
    ]);
    $class2 = SchoolClass::factory()->create([
        'foundation_id' => $foundation->id,
        'school_id' => $school->id,
        'academic_year_id' => $year->id,
        'name' => 'VII-B',
        'level' => '7',
    ]);

    $subject = Subject::factory()->create([
        'foundation_id' => $foundation->id,
        'school_id' => $school->id,
        'name' => 'Matematika',
        'code' => 'MTK',
    ]);

    $mkUser = fn (Role $role, array $extra = []) => User::factory()->create(array_merge([
        'role' => $role,
        'foundation_id' => $foundation->id,
        'school_id' => $school->id,
    ], $extra));

    $teacherUser = $mkUser(Role::Teacher, ['name' => 'Guru Matematika']);
    $teacher = Teacher::factory()->create([
        'foundation_id' => $foundation->id,
        'school_id' => $school->id,
        'user_id' => $teacherUser->id,
        'name' => 'Guru Matematika',
        'nip' => '198001012006041001',
    ]);
    $class->update(['homeroom_teacher_id' => $teacher->id]);

    $homeroomUser = $mkUser(Role::HomeroomTeacher, ['name' => 'Wali Kelas VII-A']);
    $homeroom = Teacher::factory()->create([
        'foundation_id' => $foundation->id,
        'school_id' => $school->id,
        'user_id' => $homeroomUser->id,
        'name' => 'Wali Kelas VII-A',
        'nip' => '198501012010012001',
    ]);
    $class->update(['homeroom_teacher_id' => $homeroom->id]);

    $tuition = TuitionSetting::factory()->create([
        'foundation_id' => $foundation->id,
        'school_id' => $school->id,
        'class_id' => null,
        'academic_year_id' => $year->id,
        'name' => 'SPP',
        'amount' => 250000,
        'due_day' => 10,
        'is_active' => true,
    ]);

    $student = Student::factory()->create([
        'foundation_id' => $foundation->id,
        'school_id' => $school->id,
        'class_id' => $class->id,
        'academic_year_id' => $year->id,
        'name' => 'Siswa Contoh',
        'parent_name' => 'Orang Tua Contoh',
        'parent_phone' => '081234567890',
    ]);

    $parent = $mkUser(Role::Parent, ['name' => 'Orang Tua Contoh', 'email' => 'ortu-'.uniqid().'@test.local']);
    $parent->guardianStudents()->attach($student->id, [
        'foundation_id' => $foundation->id,
        'school_id' => $school->id,
        'relation' => 'Ibu',
    ]);

    $studentUser = $mkUser(Role::Student, ['name' => 'Siswa Contoh']);
    $student->update(['student_user_id' => $studentUser->id]);

    $otherStudent = Student::factory()->create([
        'foundation_id' => $foundation->id,
        'school_id' => $school->id,
        'class_id' => $class->id,
        'academic_year_id' => $year->id,
        'name' => 'Siswa Kedua',
    ]);

    // Active trial subscription so subscription middleware lets users through.
    $plan = makePlan(['slug' => 'pro-'.uniqid()]);
    $subscription = \App\Models\Subscription::factory()->create([
        'foundation_id' => $foundation->id,
        'plan_id' => $plan->id,
        'status' => \App\Enums\SubscriptionStatus::Trial,
        'trial_ends_at' => now()->addDays(14),
        'current_period_end' => now()->addDays(14),
    ]);

    return [
        'foundation' => $foundation,
        'school' => $school->fresh(),
        'year' => $year,
        'class' => $class->fresh(),
        'class2' => $class2,
        'subject' => $subject,
        'teacher' => $teacher,
        'teacherUser' => $teacherUser,
        'homeroom' => $homeroom,
        'homeroomUser' => $homeroomUser,
        'tuition' => $tuition,
        'student' => $student->fresh(),
        'otherStudent' => $otherStudent,
        'parent' => $parent,
        'studentUser' => $studentUser,
        'superAdmin' => User::factory()->create(['role' => Role::SuperAdmin, 'foundation_id' => null, 'school_id' => null, 'name' => 'Super Admin']),
        'foundationAdmin' => User::factory()->create(['role' => Role::FoundationAdmin, 'foundation_id' => $foundation->id, 'school_id' => null, 'name' => 'Admin Yayasan']),
        'principal' => $mkUser(Role::Principal, ['name' => 'Kepala Sekolah']),
        'operator' => $mkUser(Role::Operator, ['name' => 'Operator Sekolah']),
        'treasurer' => $mkUser(Role::Treasurer, ['name' => 'Bendahara']),
        'plan' => $plan,
        'subscription' => $subscription,
    ];
}

function enableTwoFactorFor(User $user): User
{
    $secret = (new \PragmaRX\Google2FA\Google2FA)->generateSecretKey();
    $user->update([
        'two_factor_secret' => $secret,
        'two_factor_confirmed_at' => now(),
        'recovery_codes' => ['kode-pulih-1'],
    ]);

    return $user->fresh();
}

function google2faCodeFor(User $user): string
{
    return (new \PragmaRX\Google2FA\Google2FA)->getCurrentOtp($user->two_factor_secret);
}
