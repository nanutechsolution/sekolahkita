<?php

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\NotificationLog;
use App\Services\AttendanceService;

test('presensi satu kelas tersimpan dalam satu kali kirim dan WA tercatat untuk yang tidak hadir', function () {
    $ctx = makeSchoolContext();

    $result = app(AttendanceService::class)->submit(
        $ctx['class'],
        '2026-09-01',
        [
            $ctx['student']->id => 'present',
            $ctx['otherStudent']->id => 'sick',
        ],
        $ctx['homeroomUser']
    );

    expect($result)->toMatchArray(['recorded' => 2, 'notified' => 1])
        ->and(Attendance::where('student_id', $ctx['student']->id)->first()->status)->toBe(AttendanceStatus::Present)
        ->and(Attendance::where('student_id', $ctx['otherStudent']->id)->first()->status)->toBe(AttendanceStatus::Sick);

    // WA log only for the sick student (parent phone from demo student records)
    $ctx['otherStudent']->update(['parent_phone' => '081200000077']);
    // otherStudent initially had a phone from factory; ensure exactly the sick one logged
    expect(NotificationLog::where('student_id', $ctx['otherStudent']->id)->exists())->toBeTrue()
        ->and(NotificationLog::where('student_id', $ctx['student']->id)->exists())->toBeFalse();
});

test('kirim ulang presensi di tanggal sama memperbarui, bukan menduplikasi', function () {
    $ctx = makeSchoolContext();
    $service = app(AttendanceService::class);

    $service->submit($ctx['class'], '2026-09-02', [$ctx['student']->id => 'absent'], $ctx['homeroomUser']);
    $service->submit($ctx['class'], '2026-09-02', [$ctx['student']->id => 'permission'], $ctx['homeroomUser']);

    expect(Attendance::where('student_id', $ctx['student']->id)->whereDate('date', '2026-09-02')->count())->toBe(1)
        ->and(Attendance::where('student_id', $ctx['student']->id)->first()->status)->toBe(AttendanceStatus::Permission);
});

test('halaman presensi staf dapat dibuka wali kelas dan menampilkan siswa', function () {
    $ctx = makeSchoolContext();

    $this->actingAs($ctx['homeroomUser'])
        ->get(route('staff.presensi', ['class_id' => $ctx['class']->id]))
        ->assertOk()
        ->assertSee($ctx['student']->name);
});
