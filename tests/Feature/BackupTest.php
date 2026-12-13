<?php

use Illuminate\Support\Facades\File;

test('backup terenkripsi dapat diverifikasi restore dan versi rusak ditolak', function () {
    // Build a minimal SQLite database file
    $source = storage_path('app/test-backup-source-'.uniqid().'.sqlite');
    File::ensureDirectoryExists(dirname($source));
    $pdo = new PDO('sqlite:'.$source);
    foreach (['users', 'schools', 'students', 'invoices', 'payments'] as $table) {
        $pdo->exec("CREATE TABLE {$table} (id INTEGER PRIMARY KEY, name TEXT)");
    }
    $pdo->exec("INSERT INTO users (id, name) VALUES (1, 'penanda-rahasia')");
    $pdo = null;

    $output = storage_path('app/test-backup-'.uniqid().'.enc');

    $this->artisan('backup:encrypted', ['--source' => $source, '--output' => $output])
        ->assertExitCode(0);

    expect(File::exists($output))->toBeTrue()
        // plaintext marker must not appear in the encrypted file
        ->and(str_contains(File::get($output), 'penanda-rahasia'))->toBeFalse();

    $this->artisan('backup:verify', ['file' => $output])->assertExitCode(0);

    // Tampered file must fail verification
    $bad = storage_path('app/test-backup-bad-'.uniqid().'.enc');
    File::put($bad, base64_encode(random_bytes(64)));
    $this->artisan('backup:verify', ['file' => $bad])->assertExitCode(1);

    @unlink($source);
    @unlink($output);
    @unlink($bad);
});
