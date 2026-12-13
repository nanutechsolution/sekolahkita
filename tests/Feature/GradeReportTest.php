<?php

use App\Models\AuditLog;
use App\Models\Grade;

test('predikat mengikuti ambang yang diatur sekolah', function () {
    $ctx = makeSchoolContext();

    $grade = Grade::factory()->create([
        'foundation_id' => $ctx['foundation']->id,
        'school_id' => $ctx['school']->id,
        'student_id' => $ctx['student']->id,
        'subject_id' => $ctx['subject']->id,
        'academic_year_id' => $ctx['year']->id,
        'semester' => 1,
        'score' => 92,
    ]);
    expect($grade->predicate())->toBe('A');

    $grade->update(['score' => 65]);
    expect($grade->fresh()->predicate())->toBe('D');

    // Ubah ambang di sekolah: A mulai 95
    $school = $ctx['school'];
    $settings = $school->settings;
    $settings['report']['predicate_thresholds'] = ['A' => 95, 'B' => 85, 'C' => 75];
    $school->update(['settings' => $settings]);

    $grade->update(['score' => 92]);
    expect($grade->fresh()->predicate())->toBe('B');
});

test('perubahan nilai tercatat di audit log', function () {
    $ctx = makeSchoolContext();
    $this->actingAs($ctx['teacherUser']);

    $grade = Grade::factory()->create([
        'foundation_id' => $ctx['foundation']->id,
        'school_id' => $ctx['school']->id,
        'student_id' => $ctx['student']->id,
        'subject_id' => $ctx['subject']->id,
        'academic_year_id' => $ctx['year']->id,
        'recorded_by' => $ctx['teacherUser']->id,
        'score' => 80,
    ]);

    expect(AuditLog::where('auditable_type', Grade::class)->where('auditable_id', $grade->id)->exists())->toBeTrue();

    $grade->update(['score' => 85]);
    expect(AuditLog::where('action', 'updated')->where('auditable_id', $grade->id)->exists())->toBeTrue();
});

test('orang tua dapat mengunduh rapor PDF anaknya sendiri, bukan anak lain', function () {
    $ctx = makeSchoolContext();
    Grade::factory()->create([
        'foundation_id' => $ctx['foundation']->id,
        'school_id' => $ctx['school']->id,
        'student_id' => $ctx['student']->id,
        'subject_id' => $ctx['subject']->id,
        'academic_year_id' => $ctx['year']->id,
        'semester' => 1,
        'score' => 88,
    ]);

    $response = $this->actingAs($ctx['parent'])->get(route('portal.rapor', [$ctx['student'], 1]));
    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('pdf')
        ->and(substr($response->getContent(), 0, 4))->toBe('%PDF');

    $this->actingAs($ctx['parent'])->get(route('portal.rapor', [$ctx['otherStudent'], 1]))->assertForbidden();
});
