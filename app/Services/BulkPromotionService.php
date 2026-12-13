<?php

namespace App\Services;

use App\Enums\StudentStatus;
use App\Models\Grade;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class BulkPromotionService
{
    public function __construct(protected StudentMovementService $movements) {}

    /**
     * Promote every active student of $from who meets the average threshold
     * (based on grades of the source academic year) into $to.
     * Students without any grade in that year are promoted (no evidence to hold back).
     *
     * @return array{promoted: int, skipped: array<int, array{name: string, average: float|null, reason: string}>}
     */
    public function promoteClass(SchoolClass $from, SchoolClass $to, ?float $minAverage = null, ?User $actor = null): array
    {
        if ((int) $from->school_id !== (int) $to->school_id) {
            throw new \InvalidArgumentException('Kelas asal dan tujuan harus berada di sekolah yang sama.');
        }

        $threshold = $minAverage ?? (float) $from->school?->reportSetting('promotion_min_average', 70);

        return DB::transaction(function () use ($from, $to, $threshold) {
            $promoted = 0;
            $skipped = [];

            $students = Student::where('class_id', $from->id)
                ->where('status', StudentStatus::Active->value)
                ->orderBy('name')
                ->get();

            foreach ($students as $student) {
                $average = Grade::where('student_id', $student->id)
                    ->where('academic_year_id', $from->academic_year_id)
                    ->avg('score');

                if ($average !== null && (float) $average < $threshold) {
                    $skipped[] = [
                        'name' => $student->name,
                        'average' => round((float) $average, 1),
                        'reason' => "Rata-rata {$average} di bawah ambang {$threshold}.",
                    ];

                    continue;
                }

                $this->movements->promote($student, $to, $to->academic_year_id, 'Kenaikan kelas massal');
                $promoted++;
            }

            return ['promoted' => $promoted, 'skipped' => $skipped];
        });
    }
}
