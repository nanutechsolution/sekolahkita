<?php

use App\Enums\StudentStatus;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\StudentHistory;
use App\Services\StudentMovementService;

test('kenaikan kelas memindahkan kelas dan tahun ajaran serta mencatat riwayat', function () {
    $ctx = makeSchoolContext();
    $year2 = AcademicYear::factory()->create([
        'foundation_id' => $ctx['foundation']->id,
        'school_id' => $ctx['school']->id,
        'name' => '2027/2028',
        'starts_at' => '2027-07-01',
        'ends_at' => '2028-06-30',
        'is_active' => true,
    ]);
    $nextClass = SchoolClass::factory()->create([
        'foundation_id' => $ctx['foundation']->id,
        'school_id' => $ctx['school']->id,
        'academic_year_id' => $year2->id,
        'name' => 'VIII-A',
    ]);

    app(StudentMovementService::class)->promote($ctx['student'], $nextClass);

    $fresh = $ctx['student']->fresh();
    expect($fresh->class_id)->toBe($nextClass->id)
        ->and($fresh->academic_year_id)->toBe($year2->id)
        ->and($fresh->status)->toBe(StudentStatus::Active)
        ->and(StudentHistory::where('student_id', $fresh->id)->where('action', 'promoted')->exists())->toBeTrue();
});

test('mutasi keluar dan kelulusan menandai status dengan benar', function () {
    $ctx = makeSchoolContext();
    $service = app(StudentMovementService::class);

    $service->transferOut($ctx['student'], 'Pindah ke sekolah lain');
    expect($ctx['student']->fresh()->status)->toBe(StudentStatus::TransferredOut);

    $service->graduate($ctx['otherStudent']);
    expect($ctx['otherStudent']->fresh()->status)->toBe(StudentStatus::Alumni)
        ->and(StudentHistory::where('student_id', $ctx['otherStudent']->id)->where('action', 'graduated')->exists())->toBeTrue();
});

test('mutasi antar sekolah memindahkan siswa ke sekolah tujuan dengan riwayat di kedua sisi', function () {
    $a = makeSchoolContext();
    $b = makeSchoolContext();

    app(StudentMovementService::class)->transferToSchool($a['student'], $b['school'], $b['class'], 'Mutasi antar yayasan');

    $fresh = $a['student']->fresh();
    // fresh() respects tenant scope of current (unauthenticated) user -> no scope; check ids directly
    expect($fresh->school_id)->toBe($b['school']->id)
        ->and($fresh->foundation_id)->toBe($b['foundation']->id)
        ->and($fresh->class_id)->toBe($b['class']->id)
        ->and($fresh->status)->toBe(StudentStatus::Active)
        ->and(StudentHistory::withoutGlobalScopes()->where('student_id', $fresh->id)->where('action', 'transferred_in')->exists())->toBeTrue()
        ->and(StudentHistory::withoutGlobalScopes()->where('student_id', $fresh->id)->where('action', 'transferred_out')->exists())->toBeTrue();
});
