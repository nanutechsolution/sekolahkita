<?php

namespace App\Console\Commands;

use App\Models\AcademicYear;
use App\Models\School;
use App\Services\AcademicYearRolloverService;
use Illuminate\Console\Command;

class RolloverAcademicYear extends Command
{
    protected $signature = 'academic-year:rollover {--school=} {--from=} {--name=} {--starts=} {--ends=} {--no-activate}';

    protected $description = 'Buat tahun ajaran baru dan salin kelas dari tahun sebelumnya.';

    public function handle(AcademicYearRolloverService $service): int
    {
        $school = $this->option('school') ? School::findOrFail($this->option('school')) : School::first();
        abort_if(! $school, 1, 'Sekolah tidak ditemukan.');

        $from = $this->option('from')
            ? AcademicYear::where('school_id', $school->id)->findOrFail($this->option('from'))
            : AcademicYear::where('school_id', $school->id)->active()->first()
                ?? AcademicYear::where('school_id', $school->id)->latest('starts_at')->first();
        abort_if(! $from, 1, 'Tahun ajaran asal tidak ditemukan.');

        $suggested = $service->suggestDates($from);
        $name = $this->option('name') ?: ((int) preg_replace('/\D/', '', explode('/', $from->name)[0] ?? '') + 1).'/'.((int) preg_replace('/\D/', '', explode('/', $from->name)[1] ?? '') + 2);
        $result = $service->rollover(
            $school,
            $from,
            $name,
            $this->option('starts') ?: $suggested['starts_at'],
            $this->option('ends') ?: $suggested['ends_at'],
            ! $this->option('no-activate')
        );

        $this->info("Tahun ajaran {$result['year']->name} dibuat dengan {$result['classes_created']} kelas disalin.");

        return self::SUCCESS;
    }
}
