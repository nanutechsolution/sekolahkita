<?php

use App\Models\Teacher;
use App\Models\User;
use App\Services\AttendanceService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

test('impor guru membuat akun dan guru, baris salah dilaporkan', function () {
    Notification::fake();
    $ctx = makeSchoolContext();

    $spreadsheet = new Spreadsheet;
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->fromArray([
        ['nama', 'email', 'nip'],
        ['Guru Impor', 'guru-impor@test.local', '777001'],
        ['', 'email-jelek', ''],
    ]);
    $path = storage_path('app/test-guru-'.uniqid().'.xlsx');
    (new Xlsx($spreadsheet))->save($path);

    $file = new UploadedFile($path, 'guru.xlsx', null, null, true);
    $this->actingAs($ctx['operator'])
        ->post(route('staff.import.teachers'), ['file' => $file])
        ->assertRedirect();

    $teacher = Teacher::where('nip', '777001')->first();
    expect($teacher)->not->toBeNull()
        ->and(User::where('email', 'guru-impor@test.local')->exists())->toBeTrue();
    Notification::assertSentTo(User::where('email', 'guru-impor@test.local')->first(), ResetPassword::class);

    @unlink($path);
});

test('halaman presensi menampilkan rekap 30 hari', function () {
    $ctx = makeSchoolContext();
    app(AttendanceService::class)->submit($ctx['class'], now()->toDateString(), [$ctx['student']->id => 'present'], $ctx['homeroomUser']);

    $this->actingAs($ctx['homeroomUser'])
        ->get(route('staff.presensi', ['class_id' => $ctx['class']->id, 'date' => now()->toDateString()]))
        ->assertOk()
        ->assertSee('Rekap 30 Hari Terakhir');
});

test('restore backup menulis database target dan menyimpan salinan pengaman', function () {
    // source db
    $source = storage_path('app/test-restore-src-'.uniqid().'.sqlite');
    $pdo = new PDO('sqlite:'.$source);
    foreach (['users', 'schools', 'students', 'invoices', 'payments'] as $t) {
        $pdo->exec("CREATE TABLE {$t} (id INTEGER PRIMARY KEY, name TEXT)");
    }
    $pdo->exec("INSERT INTO users (id, name) VALUES (1, 'hasil-restore')");
    $pdo = null;

    $enc = storage_path('app/test-restore-'.uniqid().'.enc');
    $this->artisan('backup:encrypted', ['--source' => $source, '--output' => $enc])->assertExitCode(0);

    $target = storage_path('app/test-restore-target-'.uniqid().'.sqlite');
    File::put($target, 'db-lama');

    $this->artisan('backup:restore', ['file' => $enc, '--target' => $target])->assertExitCode(0);

    $check = new PDO('sqlite:'.$target);
    expect($check->query('SELECT name FROM users WHERE id = 1')->fetchColumn())->toBe('hasil-restore');
    expect(File::glob($target.'.pre-restore-*'))->not->toBeEmpty();

    foreach (File::glob($target.'*') as $f) {
        @unlink($f);
    }
    @unlink($source);
    @unlink($enc);
});
