<?php

use App\Models\Student;
use Illuminate\Support\Facades\Auth;

test('operator sekolah A hanya melihat siswa sekolah A', function () {
    $a = makeSchoolContext();
    $b = makeSchoolContext();

    // Siswa di sekolah B
    Student::factory()->count(2)->create([
        'foundation_id' => $b['foundation']->id,
        'school_id' => $b['school']->id,
        'class_id' => $b['class']->id,
        'academic_year_id' => $b['year']->id,
    ]);

    $this->actingAs($a['operator']);

    $visible = Student::query()->pluck('id')->all();
    expect($visible)->toContain($a['student']->id)
        ->and($visible)->not->toContain($b['student']->id);
    // Semua yang terlihat memang milik sekolah A
    expect(Student::query()->where('school_id', $b['school']->id)->count())->toBe(0);
});

test('admin yayasan melihat semua sekolah dalam yayasannya tetapi bukan yayasan lain', function () {
    $a = makeSchoolContext();
    $b = makeSchoolContext();

    $this->actingAs($a['foundationAdmin']);
    expect(Student::query()->where('school_id', $b['school']->id)->count())->toBe(0)
        ->and(Student::query()->where('school_id', $a['school']->id)->count())->toBeGreaterThan(0);

    // Sekolah kedua dalam yayasan yang sama terlihat oleh admin yayasan
    $school2 = \App\Models\School::factory()->create([
        'foundation_id' => $a['foundation']->id,
        'name' => 'Sekolah Cabang',
    ]);
    expect(\App\Models\School::query()->whereKey($school2->id)->exists())->toBeTrue();
});

test('super admin melihat semua tenant', function () {
    $a = makeSchoolContext();
    $b = makeSchoolContext();

    $this->actingAs($a['superAdmin']);
    expect(Student::query()->whereKey($a['student']->id)->exists())->toBeTrue()
        ->and(Student::query()->whereKey($b['student']->id)->exists())->toBeTrue();
});

test('tanpa login, scope tenant tidak membocorkan lewat policy: operator sekolah lain tidak bisa update siswa orang lain', function () {
    $a = makeSchoolContext();
    $b = makeSchoolContext();

    $this->actingAs($a['operator']);
    expect($a['operator']->can('update', $b['student']))->toBeFalse()
        ->and($a['operator']->can('view', $b['student']))->toBeFalse()
        ->and($b['operator']->can('view', $b['student']))->toBeTrue();
});

test('orang tua hanya bisa melihat anaknya sendiri', function () {
    $a = makeSchoolContext();

    $this->actingAs($a['parent']);
    expect($a['parent']->can('view', $a['student']))->toBeTrue()
        ->and($a['parent']->can('view', $a['otherStudent']))->toBeFalse();
});

test('auto-fill tenant saat membuat data sebagai operator', function () {
    $a = makeSchoolContext();
    $this->actingAs($a['operator']);

    $student = Student::create([
        'school_id' => $a['school']->id,
        'class_id' => $a['class']->id,
        'academic_year_id' => $a['year']->id,
        'name' => 'Siswa Baru',
        'status' => 'active',
    ]);

    expect($student->school_id)->toBe($a['school']->id)
        ->and($student->foundation_id)->toBe($a['foundation']->id);
});
