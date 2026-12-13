<?php

namespace App\Imports;

use App\Enums\Role;
use App\Models\School;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/** Teacher import: nama, email, nip. Accounts created with a random password; a reset link is emailed. */
class TeacherImport implements ToCollection, WithHeadingRow
{
    /** @var array<int, array{row: int, field: string, message: string}> */
    public array $errors = [];

    public int $imported = 0;

    public function __construct(protected School $school) {}

    public function collection($rows): void
    {
        $rowNumber = 1;
        foreach ($rows as $row) {
            $rowNumber++;
            $this->importRow(collect($row)->map(fn ($v) => is_string($v) ? trim($v) : $v)->all(), $rowNumber);
        }
    }

    protected function importRow(array $row, int $rowNumber): void
    {
        $errors = [];
        $fail = function (string $field, string $message) use (&$errors, $rowNumber) {
            $errors[] = ['row' => $rowNumber, 'field' => $field, 'message' => $message];
        };

        $name = (string) ($row['nama'] ?? '');
        $email = Str::lower((string) ($row['email'] ?? ''));
        $nip = (string) ($row['nip'] ?? '');

        if ($name === '') {
            $fail('nama', 'Nama guru wajib diisi.');
        }
        if ($nip === '') {
            $fail('nip', 'NIP wajib diisi.');
        } elseif (Teacher::withoutGlobalScopes()->where('school_id', $this->school->id)->where('nip', $nip)->exists()) {
            $fail('nip', "NIP {$nip} sudah terdaftar di sekolah ini.");
        }
        if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $fail('email', 'Format email tidak valid.');
        }
        if ($email !== '') {
            $existing = User::withoutGlobalScopes()->where('email', $email)->first();
            if ($existing && ! $existing->isSuperAdmin()
                && ((int) $existing->school_id !== (int) $this->school->id
                    || ! in_array($existing->role, [Role::Teacher, Role::HomeroomTeacher], true))) {
                $fail('email', 'Email sudah dipakai akun lain di luar guru sekolah ini.');
            }
        }

        if ($errors !== []) {
            $this->errors = array_merge($this->errors, $errors);

            return;
        }

        DB::transaction(function () use ($name, $email, $nip) {
            $user = null;
            if ($email !== '') {
                $user = User::firstOrCreate(['email' => $email], [
                    'name' => $name,
                    'password' => Str::random(32),
                    'role' => Role::Teacher,
                    'foundation_id' => $this->school->foundation_id,
                    'school_id' => $this->school->id,
                ]);
            }

            Teacher::create([
                'foundation_id' => $this->school->foundation_id,
                'school_id' => $this->school->id,
                'user_id' => $user?->id,
                'nip' => $nip,
                'name' => $name,
            ]);

            if ($user && $user->wasRecentlyCreated) {
                Password::sendResetLink(['email' => $email]);
            }
        });

        $this->imported++;
    }
}
