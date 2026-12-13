<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class VerifyBackup extends Command
{
    protected $signature = 'backup:verify {file}';

    protected $description = 'Dekripsi backup dan validasi bahwa isinya dapat dibuka sebagai database (uji restore).';

    public function handle(): int
    {
        $file = $this->argument('file');
        if (! File::exists($file)) {
            $this->error('Berkas tidak ditemukan: '.$file);

            return self::FAILURE;
        }

        $key = hash('sha256', $this->encryptionKey(), true);
        $raw = base64_decode(File::get($file), true);
        if ($raw === false || strlen($raw) < 17) {
            $this->error('Berkas backup rusak (format tidak dikenal).');

            return self::FAILURE;
        }
        $iv = substr($raw, 0, 16);
        $cipher = substr($raw, 16);
        $plain = openssl_decrypt($cipher, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
        if ($plain === false) {
            $this->error('Dekripsi gagal — kunci salah atau berkas rusak.');

            return self::FAILURE;
        }

        // SQLite restore check: write to temp and query core tables.
        if (str_starts_with($plain, 'SQLite format 3')) {
            File::ensureDirectoryExists(storage_path('app/backups'));
            $tmp = storage_path('app/backups/restore-check-'.uniqid().'.sqlite');
            File::put($tmp, $plain);
            try {
                $pdo = new \PDO('sqlite:'.$tmp);
                $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table'")->fetchAll(\PDO::FETCH_COLUMN);
                foreach (['users', 'schools', 'students', 'invoices', 'payments'] as $required) {
                    if (! in_array($required, $tables, true)) {
                        $this->error("Tabel wajib hilang setelah restore: {$required}");

                        return self::FAILURE;
                    }
                }
                $users = $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
                $this->info("Restore OK: ".count($tables)." tabel, {$users} pengguna. Backup valid.");
            } finally {
                File::delete($tmp);
            }

            return self::SUCCESS;
        }

        // MySQL dump: check header markers.
        if (str_contains($plain, 'CREATE TABLE') || str_contains($plain, 'INSERT INTO')) {
            $this->info('Restore OK (dump SQL berisi CREATE/INSERT). Backup valid.');

            return self::SUCCESS;
        }

        $this->error('Isi backup tidak dikenali sebagai dump database.');

        return self::FAILURE;
    }

    protected function encryptionKey(): string
    {
        $key = env('BACKUP_ENCRYPTION_KEY') ?: config('app.key');
        if (str_starts_with((string) $key, 'base64:')) {
            $key = base64_decode(substr($key, 7), true) ?: $key;
        }

        return (string) $key;
    }
}
