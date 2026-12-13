<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Jobs\SendWhatsAppNotification;
use App\Models\Attendance;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AttendanceService
{
    /**
     * Submit a whole class attendance sheet in one transaction.
     * $entries: [student_id => status value] — the fast path for homeroom
     * teachers (one submit per class).
     *
     * @return array{recorded: int, notified: int}
     */
    public function submit(SchoolClass $class, string $date, array $entries, User $recorder): array
    {
        $carbon = Carbon::parse($date);

        return DB::transaction(function () use ($class, $carbon, $entries, $recorder) {
            if ($entries === []) {
                throw new InvalidArgumentException('Tidak ada siswa untuk dicatat presensinya.');
            }

            $stored = [];
            foreach ($entries as $studentId => $status) {
                $attendanceStatus = AttendanceStatus::tryFrom((string) $status)
                    ?? throw new InvalidArgumentException('Status presensi tidak dikenal: '.$status);

                $attendance = Attendance::query()
                    ->where('student_id', (int) $studentId)
                    ->whereDate('date', $carbon->toDateString())
                    ->first() ?? new Attendance;
                $attendance->fill([
                    'student_id' => (int) $studentId,
                    'date' => $carbon->toDateString(),
                    'foundation_id' => $class->foundation_id,
                    'school_id' => $class->school_id,
                    'class_id' => $class->id,
                    'recorded_by' => $recorder->id,
                    'status' => $attendanceStatus,
                ]);
                $attendance->save();
                $stored[] = [$attendance, $attendanceStatus];
            }

            $notified = 0;
            foreach ($stored as [$attendance, $status]) {
                if ($status->shouldNotifyParent() && $attendance->student?->parent_phone) {
                    SendWhatsAppNotification::dispatch(
                        $attendance->student_id,
                        $status->label(),
                        $carbon->translatedFormat('l, d F Y')
                    );
                    $notified++;
                }
            }

            return ['recorded' => count($stored), 'notified' => $notified];
        });
    }
}
