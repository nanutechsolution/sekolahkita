<?php

namespace Database\Seeders;

use App\Enums\AttendanceStatus;
use App\Enums\Role;
use App\Enums\SubscriptionStatus;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Foundation;
use App\Models\Grade;
use App\Models\Plan;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentConsent;
use App\Models\Subject;
use App\Models\Subscription;
use App\Models\Teacher;
use App\Models\TuitionSetting;
use App\Models\User;
use App\Services\Billing\InvoiceGenerationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Fictional demo data only. Run: php artisan db:seed --class=DemoSeeder
 * Demo passwords are all "password" — never run this in production.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new \RuntimeException('DemoSeeder berisi data fiktif & akun demo — dilarang dijalankan di production.');
        }

        $this->call(PlanSeeder::class);
        $plan = Plan::where('slug', 'pro')->first();

        $foundation = Foundation::updateOrCreate(['slug' => 'yayasan-nusantara-demo'], [
            'name' => 'Yayasan Nusantara (Demo)',
            'email' => 'yayasan@demo.sekolahkita.id',
        ]);

        $school = School::updateOrCreate(['slug' => 'smp-nusantara-demo'], [
            'foundation_id' => $foundation->id,
            'name' => 'SMP Nusantara (Demo)',
            'level' => 'smp',
            'email' => 'smp@demo.sekolahkita.id',
            'settings' => ['report' => ['curriculum_label' => 'Kurikulum Merdeka', 'predicate_thresholds' => ['A' => 90, 'B' => 80, 'C' => 70]]],
            'gateway_driver' => 'sandbox',
            'gateway_config' => ['secret' => 'demo-rahasia-sekolah'],
        ]);

        $foundation->subscription()->delete();
        Subscription::create([
            'foundation_id' => $foundation->id,
            'plan_id' => $plan->id,
            'status' => SubscriptionStatus::Active,
            'current_period_end' => now()->addMonth(),
        ]);

        $year = AcademicYear::updateOrCreate(
            ['school_id' => $school->id, 'name' => '2026/2027'],
            ['foundation_id' => $foundation->id, 'starts_at' => '2026-07-01', 'ends_at' => '2027-06-30', 'is_active' => true]
        );

        $mkUser = function (string $name, string $email, Role $role, ?int $schoolId = null) use ($foundation) {
            return User::updateOrCreate(['email' => $email], [
                'name' => $name,
                'password' => Hash::make('password'),
                'role' => $role,
                'foundation_id' => $foundation->id,
                'school_id' => $schoolId,
            ]);
        };

        $operator = $mkUser('Operator Demo', 'operator@demo.sekolahkita.id', Role::Operator, $school->id);
        $principal = $mkUser('Kepala Sekolah Demo', 'kepsek@demo.sekolahkita.id', Role::Principal, $school->id);
        $treasurer = $mkUser('Bendahara Demo', 'bendahara@demo.sekolahkita.id', Role::Treasurer, $school->id);
        $foundationAdmin = $mkUser('Admin Yayasan Demo', 'admin@demo.sekolahkita.id', Role::FoundationAdmin, null);
        $super = $mkUser('Super Admin Demo', 'super@demo.sekolahkita.id', Role::SuperAdmin, null);
        $super->update(['foundation_id' => null, 'school_id' => null]);

        $teacherUser = $mkUser('Budi Santoso', 'guru@demo.sekolahkita.id', Role::Teacher, $school->id);
        $teacher = Teacher::updateOrCreate(['school_id' => $school->id, 'nip' => '198001012006041001'], [
            'foundation_id' => $foundation->id,
            'user_id' => $teacherUser->id,
            'name' => 'Budi Santoso',
        ]);

        $homeroomUser = $mkUser('Siti Maryam', 'wali@demo.sekolahkita.id', Role::HomeroomTeacher, $school->id);
        $homeroom = Teacher::updateOrCreate(['school_id' => $school->id, 'nip' => '198501012010012001'], [
            'foundation_id' => $foundation->id,
            'user_id' => $homeroomUser->id,
            'name' => 'Siti Maryam',
        ]);

        $class = SchoolClass::updateOrCreate(['school_id' => $school->id, 'name' => 'VII-A'], [
            'foundation_id' => $foundation->id,
            'academic_year_id' => $year->id,
            'level' => '7',
            'capacity' => 32,
            'homeroom_teacher_id' => $homeroom->id,
        ]);
        $class2 = SchoolClass::updateOrCreate(['school_id' => $school->id, 'name' => 'VII-B'], [
            'foundation_id' => $foundation->id,
            'academic_year_id' => $year->id,
            'level' => '7',
            'capacity' => 32,
            'homeroom_teacher_id' => $teacher->id,
        ]);

        $subjects = [];
        foreach (['Matematika' => 'MTK', 'Bahasa Indonesia' => 'BIN', 'IPA' => 'IPA', 'Bahasa Inggris' => 'BIG'] as $name => $code) {
            $subjects[$name] = Subject::updateOrCreate(['school_id' => $school->id, 'name' => $name], [
                'foundation_id' => $foundation->id,
                'code' => $code,
            ]);
        }

        TuitionSetting::updateOrCreate(['school_id' => $school->id, 'class_id' => null, 'name' => 'SPP'], [
            'foundation_id' => $foundation->id,
            'academic_year_id' => $year->id,
            'amount' => 250000,
            'due_day' => 10,
            'is_active' => true,
        ]);

        $studentUser = $mkUser('Andi Pratama', 'siswa@demo.sekolahkita.id', Role::Student, $school->id);
        $parent = $mkUser('Rina Pratama', 'ortu@demo.sekolahkita.id', Role::Parent, $school->id);

        $student = Student::updateOrCreate(['school_id' => $school->id, 'nisn' => '0031234567'], [
            'foundation_id' => $foundation->id,
            'class_id' => $class->id,
            'academic_year_id' => $year->id,
            'student_user_id' => $studentUser->id,
            'nis' => '1001',
            'name' => 'Andi Pratama',
            'gender' => 'L',
            'birth_place' => 'Jakarta',
            'birth_date' => '2013-05-12',
            'parent_name' => 'Rina Pratama',
            'parent_phone' => '081234567890',
            'status' => 'active',
        ]);
        StudentConsent::firstOrCreate(['student_id' => $student->id], [
            'foundation_id' => $foundation->id,
            'school_id' => $school->id,
            'guardian_name' => 'Rina Pratama',
            'consent_version' => '1.0',
            'consented_at' => now(),
        ]);
        $parent->guardianStudents()->syncWithoutDetaching([$student->id => [
            'foundation_id' => $foundation->id,
            'school_id' => $school->id,
            'relation' => 'Ibu',
        ]]);

        foreach ([['Bunga Lestari', '0031234568', $class], ['Citra Dewi', '0031234569', $class2]] as [$name, $nisn, $cls]) {
            Student::updateOrCreate(['school_id' => $school->id, 'nisn' => $nisn], [
                'foundation_id' => $foundation->id,
                'class_id' => $cls->id,
                'academic_year_id' => $year->id,
                'nis' => '1002',
                'name' => $name,
                'gender' => 'P',
                'parent_name' => 'Orang Tua Demo',
                'parent_phone' => '081298765432',
                'status' => 'active',
            ]);
        }

        foreach ($subjects as $subject) {
            Grade::updateOrCreate(
                ['student_id' => $student->id, 'subject_id' => $subject->id, 'academic_year_id' => $year->id, 'semester' => 1],
                ['foundation_id' => $foundation->id, 'school_id' => $school->id, 'teacher_id' => $teacher->id, 'recorded_by' => $teacherUser->id, 'score' => fake()->numberBetween(78, 98)]
            );
        }

        Attendance::updateOrCreate(
            ['student_id' => $student->id, 'date' => now()->toDateString()],
            ['foundation_id' => $foundation->id, 'school_id' => $school->id, 'class_id' => $class->id, 'recorded_by' => $homeroomUser->id, 'status' => AttendanceStatus::Present]
        );

        app(InvoiceGenerationService::class)->generateForPeriod($school, now()->format('Y-m'));

        $this->command?->info('Demo dibuat: masuk sebagai operator@demo.sekolahkita.id / password');
    }
}
