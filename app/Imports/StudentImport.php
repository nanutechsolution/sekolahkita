<?php

namespace App\Imports;

use App\Enums\Role;
use App\Enums\StudentStatus;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentConsent;
use App\Models\StudentHistory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Excel student import with per-row, per-field error reporting.
 * Valid rows are imported; invalid rows are rejected with a clear
 * message (row number, field, reason) and never partially saved.
 * Heading Indonesia: nis, nisn, nama, jenis_kelamin, tempat_lahir,
 * tanggal_lahir, alamat, nama_orang_tua, hp_orang_tua, email_orang_tua,
 * nama_kelas, persetujuan, nama_wali_persetujuan
 */
class StudentImport implements ToCollection, WithHeadingRow
{
    /** @var array<int, array{row: int, field: string, message: string}> */
    public array $errors = [];

    public int $imported = 0;

    public function __construct(
        protected School $school,
        protected ?int $academicYearId = null,
        protected ?int $actorId = null,
    ) {}

    public function collection($rows): void
    {
        $rowNumber = 1; // heading is row 1
        foreach ($rows as $row) {
            $rowNumber++;
            $row = collect($row)->map(fn ($v) => is_string($v) ? trim($v) : $v)->all();
            $this->importRow($row, $rowNumber);
        }
    }

    protected function importRow(array $row, int $rowNumber): void
    {
        $errors = [];
        $fail = function (string $field, string $message) use (&$errors, $rowNumber) {
            $errors[] = ['row' => $rowNumber, 'field' => $field, 'message' => $message];
        };

        $name = (string) ($row['nama'] ?? '');
        if ($name === '') {
            $fail('nama', 'Nama siswa wajib diisi.');
        }

        $consent = Str::lower((string) ($row['persetujuan'] ?? ''));
        $consentName = (string) ($row['nama_wali_persetujuan'] ?? ($row['nama_orang_tua'] ?? ''));
        if (! in_array($consent, ['ya', 'yes', '1', 'true'], true)) {
            $fail('persetujuan', 'Persetujuan orang tua (UU PDP) wajib diisi "ya" untuk data anak.');
        }
        if ($consentName === '') {
            $fail('nama_wali_persetujuan', 'Nama wali yang menyetujui wajib diisi.');
        }

        $nisn = ($row['nisn'] ?? '') !== '' ? (string) $row['nisn'] : null;
        if ($nisn !== null && Student::withoutGlobalScopes()
            ->where('school_id', $this->school->id)->where('nisn', $nisn)->exists()) {
            $fail('nisn', "NISN {$nisn} sudah terdaftar di sekolah ini.");
        }

        $phone = (string) ($row['hp_orang_tua'] ?? '');
        if ($phone !== '' && ! preg_match('/^[0-9+\-\s]{9,18}$/', $phone)) {
            $fail('hp_orang_tua', 'Nomor HP orang tua tidak valid (9–18 digit, boleh + dan spasi).');
        }

        $gender = Str::upper((string) ($row['jenis_kelamin'] ?? ''));
        if ($gender !== '' && ! in_array($gender, ['L', 'P'])) {
            $fail('jenis_kelamin', 'Jenis kelamin harus L atau P.');
        }

        $class = null;
        $className = (string) ($row['nama_kelas'] ?? '');
        if ($className !== '') {
            $class = SchoolClass::withoutGlobalScopes()
                ->where('school_id', $this->school->id)->where('name', $className)->first();
            if (! $class) {
                $fail('nama_kelas', "Kelas \"{$className}\" tidak ditemukan di sekolah ini. Buat kelasnya dahulu.");
            }
        }

        $birthDate = null;
        $rawBirth = $row['tanggal_lahir'] ?? null;
        if ($rawBirth !== null && $rawBirth !== '') {
            try {
                $birthDate = $rawBirth instanceof \DateTimeInterface
                    ? Carbon::instance($rawBirth)->toDateString()
                    : Carbon::parse((string) $rawBirth)->toDateString();
            } catch (\Throwable) {
                $fail('tanggal_lahir', 'Tanggal lahir tidak dapat dibaca. Gunakan format YYYY-MM-DD.');
            }
        }

        if ($errors !== []) {
            $this->errors = array_merge($this->errors, $errors);

            return;
        }

        DB::transaction(function () use ($row, $name, $nisn, $gender, $class, $birthDate, $consentName) {
            $student = Student::create([
                'foundation_id' => $this->school->foundation_id,
                'school_id' => $this->school->id,
                'class_id' => $class?->id,
                'academic_year_id' => $this->academicYearId ?? $class?->academic_year_id,
                'nis' => ($row['nis'] ?? '') !== '' ? (string) $row['nis'] : null,
                'nisn' => $nisn,
                'name' => $name,
                'gender' => $gender ?: null,
                'birth_place' => ($row['tempat_lahir'] ?? '') !== '' ? (string) $row['tempat_lahir'] : null,
                'birth_date' => $birthDate,
                'address' => ($row['alamat'] ?? '') !== '' ? (string) $row['alamat'] : null,
                'parent_name' => ($row['nama_orang_tua'] ?? '') !== '' ? (string) $row['nama_orang_tua'] : null,
                'parent_phone' => ($row['hp_orang_tua'] ?? '') !== '' ? (string) $row['hp_orang_tua'] : null,
                'status' => StudentStatus::Active,
            ]);

            StudentConsent::create([
                'foundation_id' => $this->school->foundation_id,
                'school_id' => $this->school->id,
                'student_id' => $student->id,
                'guardian_name' => $consentName,
                'consent_version' => '1.0',
                'ip_address' => request()?->ip(),
                'consented_at' => now(),
            ]);

            StudentHistory::create([
                'foundation_id' => $this->school->foundation_id,
                'school_id' => $this->school->id,
                'student_id' => $student->id,
                'class_id' => $class?->id,
                'academic_year_id' => $this->academicYearId ?? $class?->academic_year_id,
                'action' => 'enrolled',
                'occurred_at' => now()->toDateString(),
            ]);

            $parentEmail = (string) ($row['email_orang_tua'] ?? '');
            if ($parentEmail !== '' && filter_var($parentEmail, FILTER_VALIDATE_EMAIL)) {
                $parent = User::firstOrCreate(
                    ['email' => $parentEmail],
                    [
                        'name' => (string) ($row['nama_orang_tua'] ?: $consentName),
                        'password' => Str::random(32),
                        'role' => Role::Parent,
                        'foundation_id' => $this->school->foundation_id,
                        'school_id' => $this->school->id,
                    ]
                );
                $student->guardians()->syncWithoutDetaching([
                    $parent->id => [
                        'foundation_id' => $this->school->foundation_id,
                        'school_id' => $this->school->id,
                        'relation' => 'Orang tua/Wali',
                    ],
                ]);
            }
        });

        $this->imported++;
    }
}
