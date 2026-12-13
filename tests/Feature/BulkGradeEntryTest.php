<?php

use App\Models\Grade;

test('guru dapat menyimpan nilai massal satu kelas dan nilai komponen dihitung otomatis', function () {
    $ctx = makeSchoolContext();

    $response = $this->actingAs($ctx['teacherUser'])->post(route('staff.grades.store'), [
        'class_id' => $ctx['class']->id,
        'subject_id' => $ctx['subject']->id,
        'semester' => 1,
        'scores' => [
            $ctx['student']->id => ['knowledge_score' => 80, 'skill_score' => 90, 'score' => null],
            $ctx['otherStudent']->id => ['score' => 75],
        ],
    ]);
    $response->assertRedirect();

    $a = Grade::where('student_id', $ctx['student']->id)->first();
    $b = Grade::where('student_id', $ctx['otherStudent']->id)->first();
    expect($a)->not->toBeNull()->and((float) $a->score)->toBe(85.0)
        ->and((int) $a->recorded_by)->toBe($ctx['teacherUser']->id)
        ->and((float) $b->score)->toBe(75.0);
});

test('halaman input massal menampilkan siswa kelas terpilih', function () {
    $ctx = makeSchoolContext();

    $this->actingAs($ctx['teacherUser'])
        ->get(route('staff.grades.entry', ['class_id' => $ctx['class']->id, 'subject_id' => $ctx['subject']->id, 'semester' => 1]))
        ->assertOk()
        ->assertSee($ctx['student']->name)
        ->assertSee('Input Nilai Massal');
});

test('baris dengan satu komponen saja dilewati dengan pesan, baris lain tetap tersimpan', function () {
    $ctx = makeSchoolContext();

    $this->actingAs($ctx['teacherUser'])->post(route('staff.grades.store'), [
        'class_id' => $ctx['class']->id,
        'subject_id' => $ctx['subject']->id,
        'semester' => 2,
        'scores' => [
            $ctx['student']->id => ['knowledge_score' => 80],
            $ctx['otherStudent']->id => ['score' => 88],
        ],
    ])->assertRedirect();

    expect(Grade::where('student_id', $ctx['otherStudent']->id)->where('semester', 2)->exists())->toBeTrue()
        ->and(Grade::where('student_id', $ctx['student']->id)->where('semester', 2)->exists())->toBeFalse();
});
