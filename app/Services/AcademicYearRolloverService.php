<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\School;
use App\Models\SchoolClass;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AcademicYearRolloverService
{
    /**
     * Create the next academic year, clone its classes (level +1 when numeric,
     * homeroom teacher copied), and optionally make it the active year.
     *
     * @return array{year: AcademicYear, classes_created: int}
     */
    public function rollover(School $school, AcademicYear $from, string $name, string $startsAt, string $endsAt, bool $activate = true): array
    {
        if ((int) $from->school_id !== (int) $school->id) {
            throw new \InvalidArgumentException('Tahun ajaran asal harus milik sekolah yang sama.');
        }
        if (AcademicYear::where('school_id', $school->id)->where('name', $name)->exists()) {
            throw new \InvalidArgumentException("Tahun ajaran \"{$name}\" sudah ada untuk sekolah ini.");
        }

        return DB::transaction(function () use ($school, $from, $name, $startsAt, $endsAt, $activate) {
            $year = AcademicYear::create([
                'foundation_id' => $school->foundation_id,
                'school_id' => $school->id,
                'name' => $name,
                'starts_at' => Carbon::parse($startsAt)->toDateString(),
                'ends_at' => Carbon::parse($endsAt)->toDateString(),
                'is_active' => false,
            ]);

            $created = 0;
            foreach (SchoolClass::where('academic_year_id', $from->id)->get() as $class) {
                SchoolClass::create([
                    'foundation_id' => $school->foundation_id,
                    'school_id' => $school->id,
                    'academic_year_id' => $year->id,
                    'name' => $class->name,
                    'level' => is_numeric($class->level) ? (string) (((int) $class->level) + 1) : $class->level,
                    'capacity' => $class->capacity,
                    'homeroom_teacher_id' => $class->homeroom_teacher_id,
                ]);
                $created++;
            }

            if ($activate) {
                AcademicYear::where('school_id', $school->id)->whereKeyNot($year->id)->update(['is_active' => false]);
                $year->update(['is_active' => true]);
            }

            return ['year' => $year->fresh(), 'classes_created' => $created];
        });
    }

    /** Suggest rollover dates: same month/day as the source year, one year later. */
    public function suggestDates(AcademicYear $from): array
    {
        return [
            'starts_at' => Str::before($from->starts_at->toDateString(), '-') === '' ? now()->toDateString() : $from->starts_at->copy()->addYear()->toDateString(),
            'ends_at' => $from->ends_at->copy()->addYear()->toDateString(),
        ];
    }
}
