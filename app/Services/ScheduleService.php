<?php

namespace App\Services;

use App\Models\ScheduleEntry;
use Illuminate\Validation\ValidationException;

class ScheduleService
{
    /**
     * Throw a ValidationException when the candidate entry overlaps an
     * existing lesson for the same class or the same teacher.
     *
     * @param  array{class_id: int, teacher_id: int|null, day_of_week: int, start_time: string, end_time: string, school_id: int}  $candidate
     */
    public function assertNoConflict(array $candidate, ?int $ignoreId = null): void
    {
        if ($candidate['end_time'] <= $candidate['start_time']) {
            throw ValidationException::withMessages([
                'end_time' => 'Jam selesai harus setelah jam mulai.',
            ]);
        }

        $conflicts = ScheduleEntry::query()
            ->where('school_id', $candidate['school_id'])
            ->where('day_of_week', $candidate['day_of_week'])
            ->where('start_time', '<', $candidate['end_time'])
            ->where('end_time', '>', $candidate['start_time'])
            ->where(function ($q) use ($candidate) {
                $q->where('class_id', $candidate['class_id']);
                if (! empty($candidate['teacher_id'])) {
                    $q->orWhere('teacher_id', $candidate['teacher_id']);
                }
            })
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->with(['schoolClass', 'teacher'])
            ->get();

        if ($conflicts->isNotEmpty()) {
            $first = $conflicts->first();
            $sameClass = (int) $first->class_id === (int) $candidate['class_id'] && ! empty($candidate['teacher_id']) && (int) $first->teacher_id === (int) $candidate['teacher_id'];
            $message = $sameClass
                ? "Bentrok jadwal: guru dan kelas ini sudah mengajar pada jam {$first->start_time}–{$first->end_time} di hari yang sama."
                : ((int) $first->class_id === (int) $candidate['class_id']
                    ? "Bentrok jadwal: kelas ini sudah ada pelajaran pada jam {$first->start_time}–{$first->end_time}."
                    : "Bentrok jadwal: guru tersebut sudah mengajar kelas lain pada jam {$first->start_time}–{$first->end_time}.");

            throw ValidationException::withMessages(['start_time' => $message]);
        }
    }
}
