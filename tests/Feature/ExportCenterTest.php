<?php

use App\Exports\AttendanceRecapExport;
use App\Exports\GradeExport;
use App\Services\AttendanceService;
use App\Services\Billing\InvoiceGenerationService;

test('ekspor nilai memuat predikat dan hanya kelas yang diminta', function () {
    $ctx = makeSchoolContext();
    \App\Models\Grade::factory()->create([
        'foundation_id' => $ctx['foundation']->id,
        'school_id' => $ctx['school']->id,
        'student_id' => $ctx['student']->id,
        'subject_id' => $ctx['subject']->id,
        'academic_year_id' => $ctx['year']->id,
        'semester' => 1,
        'score' => 95,
    ]);

    $rows = (new GradeExport($ctx['class'], 1))->map(
        \App\Models\Grade::with(['student.schoolClass', 'subject', 'school'])->first()
    );

    expect($rows[0])->toBe($ctx['student']->name)
        ->and((float) $rows[7])->toBe(95.0)
        ->and($rows[8])->toBe('A');
});

test('rekap presensi menghitung status per siswa pada rentang tanggal', function () {
    $ctx = makeSchoolContext();
    $service = app(AttendanceService::class);
    $service->submit($ctx['class'], '2026-09-01', [$ctx['student']->id => 'present', $ctx['otherStudent']->id => 'sick'], $ctx['homeroomUser']);
    $service->submit($ctx['class'], '2026-09-02', [$ctx['student']->id => 'late'], $ctx['homeroomUser']);

    $export = new AttendanceRecapExport($ctx['class'], '2026-09-01', '2026-09-30');
    $rows = $export->collection()->map(fn ($s) => $export->map($s))->keyBy(fn ($r) => $r[0]);

    expect($rows[$ctx['student']->name])->toBe([$ctx['student']->name, $ctx['student']->nisn, 1, 0, 0, 0, 1, 2])
        ->and($rows[$ctx['otherStudent']->name][3])->toBe(1); // sakit
});

test('endpoint ekspor tunggakan dapat diunduh bendahara dan pusat ekspor terbuka', function () {
    $ctx = makeSchoolContext();
    app(InvoiceGenerationService::class)->generateForPeriod($ctx['school'], '2026-09');

    $this->actingAs(enableTwoFactorFor($ctx['treasurer']))
        ->withSession(['two_factor_verified_user_id' => $ctx['treasurer']->id])
        ->get(route('staff.export.center'))
        ->assertOk()
        ->assertSee('Pusat Ekspor Data');

    $download = $this->actingAs($ctx['operator'])->get(route('staff.export.arrears'));
    $download->assertOk();
    expect($download->headers->get('content-disposition'))->toContain('tunggakan-spp.xlsx');
});
