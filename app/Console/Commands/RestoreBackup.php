<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class RestoreBackup extends Command
{
    protected $signature = 'backup:restore {file} {--target=}';

    protected $description = 'Dekripsi backup terenkripsi dan pulihkan database SQLite (menyimpan salinan .pre-restore dari DB saat ini).';

    public function handle(): int
    {
        $file = $this->argument('file');
        if (! File::exists($file)) {
            $this->error('Berkas tidak ditemukan: '.$file);

            return self::FAILURE;
        }

        $target = $this->option('target') ?: config('database.connections.sqlite.database');
        if ($target === ':memory:') {
            $this->error('Target restore tidak boleh :memory:. Tentukan --target=<path>.');

            return self::FAILURE;
        }

        $key = hash('sha256', $this->encryptionKey(), true);
        $raw = base64_decode(File::get($file), true);
        if ($raw === false || strlen($raw) < 17) {
            $this->error('Berkas backup rusak.');

            return self::FAILURE;
        }
        $plain = openssl_decrypt(substr($raw, 16), 'aes-256-cbc', $key, OPENSSL_RAW_DATA, substr($raw, 0, 16));
        if ($plain === false || ! str_starts_with($plain, 'SQLite format 3')) {
            $this->error('Dekripsi gagal atau isi backup bukan database SQLite. Untuk dump MySQL, pulihkan manual dengan mysql < dump.sql setelah backup:verify.');

            return self::FAILURE;
        }

        // Validate the restored database opens and has core tables before touching the target.
        File::ensureDirectoryExists(dirname($target));
        $tmp = $target.'.restore-tmp';
        File::put($tmp, $plain);
        try {
            $pdo = new \PDO('sqlite:'.$tmp);
            $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table'")->fetchAll(\PDO::FETCH_COLUMN);
            foreach (['users', 'schools', 'students'] as $required) {
                if (! in_array($required, $tables, true)) {
                    $this->error("Backup tidak valid: tabel {$required} hilang. Target tidak diubah.");

                    return self::FAILURE;
                }
            }
        } finally {
            File::delete($tmp);
        }

        if (File::exists($target)) {
            $safety = $target.'.pre-restore-'.now()->format('YmdHis');
            File::copy($target, $safety);
            $this->info('Salinan DB saat ini disimpan di: '.$safety);
        }

        File::put($target, $plain);
        $this->info('Restore selesai ke: '.$target);

        return self::SUCCESS;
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
