<?php

use App\Models\Grade;
use App\Models\ScheduleEntry;
use App\Services\BulkPromotionService;
use Illuminate\Validation\ValidationException;

function scheduleEntryAttrs($ctx, array $override = []): array
{
    return array_merge([
        'foundation_id' => $ctx['foundation']->id,
        'school_id' => $ctx['school']->id,
        'class_id' => $ctx['class']->id,
        'subject_id' => $ctx['subject']->id,
        'teacher_id' => $ctx['teacher']->id,
        'day_of_week' => 1,
        'start_time' => '07:00:00',
        'end_time' => '08:00:00',
    ], $override);
}

test('jadwal bentrok untuk kelas yang sama ditolak', function () {
    $ctx = makeSchoolContext();
    ScheduleEntry::create(scheduleEntryAttrs($ctx));

    expect(fn () => ScheduleEntry::create(scheduleEntryAttrs($ctx, ['start_time' => '07:30:00', 'end_time' => '08:30:00'])))
        ->toThrow(ValidationException::class);
});

test('jadwal bentrok untuk guru yang sama di kelas lain ditolak', function () {
    $ctx = makeSchoolContext();
    ScheduleEntry::create(scheduleEntryAttrs($ctx));

    expect(fn () => ScheduleEntry::create(scheduleEntryAttrs($ctx, [
        'class_id' => $ctx['class2']->id,
        'start_time' => '07:15:00',
        'end_time' => '08:15:00',
    ])))->toThrow(ValidationException::class);
});

test('jadwal berurutan tanpa celah tumpang tindih diperbolehkan', function () {
    $ctx = makeSchoolContext();
    ScheduleEntry::create(scheduleEntryAttrs($ctx));

    $second = ScheduleEntry::create(scheduleEntryAttrs($ctx, ['start_time' => '08:00:00', 'end_time' => '09:00:00']));
    expect($second->exists)->toBeTrue();
});

test('jam selesai sebelum jam mulai ditolak', function () {
    $ctx = makeSchoolContext();

    expect(fn () => ScheduleEntry::create(scheduleEntryAttrs($ctx, ['start_time' => '09:00:00', 'end_time' => '08:00:00'])))
        ->toThrow(ValidationException::class);
});

test('kenaikan massal hanya menaikkan siswa yang lolos ambang rata-rata', function () {
    $ctx = makeSchoolContext();

    Grade::factory()->create([
        'foundation_id' => $ctx['foundation']->id, 'school_id' => $ctx['school']->id,
        'student_id' => $ctx['student']->id, 'subject_id' => $ctx['subject']->id,
        'academic_year_id' => $ctx['year']->id, 'semester' => 1, 'score' => 90,
    ]);
    Grade::factory()->create([
        'foundation_id' => $ctx['foundation']->id, 'school_id' => $ctx['school']->id,
        'student_id' => $ctx['otherStudent']->id, 'subject_id' => $ctx['subject']->id,
        'academic_year_id' => $ctx['year']->id, 'semester' => 1, 'score' => 50,
    ]);

    $result = app(BulkPromotionService::class)->promoteClass($ctx['class'], $ctx['class2'], 70);

    expect($result['promoted'])->toBe(1)
        ->and($result['skipped'][0]['name'])->toBe($ctx['otherStudent']->name)
        ->and($ctx['student']->fresh()->class_id)->toBe($ctx['class2']->id)
        ->and($ctx['otherStudent']->fresh()->class_id)->toBe($ctx['class']->id);
});
