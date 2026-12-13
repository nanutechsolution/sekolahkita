<?php

use App\Models\Grade;
use Illuminate\Validation\ValidationException;

test('nilai akhir dihitung dari rata-rata pengetahuan dan keterampilan', function () {
    $ctx = makeSchoolContext();

    $grade = Grade::create([
        'foundation_id' => $ctx['foundation']->id,
        'school_id' => $ctx['school']->id,
        'student_id' => $ctx['student']->id,
        'subject_id' => $ctx['subject']->id,
        'academic_year_id' => $ctx['year']->id,
        'semester' => 1,
        'knowledge_score' => 80,
        'skill_score' => 90,
        'recorded_by' => $ctx['teacherUser']->id,
    ]);

    expect((float) $grade->score)->toBe(85.0)
        ->and($grade->predicate())->toBe('B');
});

test('nilai tanpa komponen dan tanpa nilai akhir ditolak dengan pesan jelas', function () {
    $ctx = makeSchoolContext();

    expect(fn () => Grade::create([
        'foundation_id' => $ctx['foundation']->id,
        'school_id' => $ctx['school']->id,
        'student_id' => $ctx['student']->id,
        'subject_id' => $ctx['subject']->id,
        'academic_year_id' => $ctx['year']->id,
        'semester' => 2,
        'knowledge_score' => 80,
    ]))->toThrow(ValidationException::class);
});
