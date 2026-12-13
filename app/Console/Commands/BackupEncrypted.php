<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class BackupEncrypted extends Command
{
    protected $signature = 'backup:encrypted {--output=} {--source=}';

    protected $description = 'Buat backup database terenkripsi (AES-256-CBC) di storage/app/backups.';

    public function handle(): int
    {
        $key = hash('sha256', $this->encryptionKey(), true);
        $source = $this->databaseDumpPath();
        $contents = File::get($source);
        $iv = random_bytes(16);
        $cipher = openssl_encrypt($contents, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
        if ($cipher === false) {
            $this->error('Enkripsi gagal.');

            return self::FAILURE;
        }

        $output = $this->option('output') ?: storage_path('app/backups/sekolahkita-'.now()->format('Ymd-His').'.enc');
        File::ensureDirectoryExists(dirname($output));
        File::put($output, base64_encode($iv.$cipher));

        $this->info('Backup terenkripsi: '.$output.' ('.number_format(File::size($output)).' byte, dari '.$source.')');

        return self::SUCCESS;
    }

    protected function encryptionKey(): string
    {
        $key = env('BACKUP_ENCRYPTION_KEY') ?: config('app.key');
        if (! $key) {
            throw new \RuntimeException('BACKUP_ENCRYPTION_KEY / APP_KEY belum diatur.');
        }
        if (str_starts_with($key, 'base64:')) {
            $key = base64_decode(substr($key, 7), true) ?: $key;
        }

        return $key;
    }

    protected function databaseDumpPath(): string
    {
        if ($source = $this->option('source')) {
            if (! File::exists($source)) {
                throw new \RuntimeException('Berkas sumber backup tidak ditemukan: '.$source);
            }

            return $source;
        }

        if (config('database.default') === 'mysql' || config('database.connections.mysql.database')) {
            $dump = storage_path('app/backups/mysql-'.now()->format('Ymd-His').'.sql');
            File::ensureDirectoryExists(dirname($dump));
            $c = config('database.connections.mysql');
            $cmd = sprintf('mysqldump -h %s -P %s -u %s %s > %s',
                escapeshellarg($c['host'] ?? '127.0.0.1'),
                escapeshellarg((string) ($c['port'] ?? 3306)),
                escapeshellarg($c['username'] ?? 'root'),
                escapeshellarg($c['database']),
                escapeshellarg($dump));
            $env = ['MYSQL_PWD' => $c['password'] ?? ''];
            $process = \Symfony\Component\Process\Process::fromShellCommandline($cmd, null, $env);
            $process->mustRun();
            $this->info('Dump MySQL: '.$dump);

            return $dump;
        }

        $path = config('database.connections.sqlite.database');
        if ($path === ':memory:' || ! File::exists($path)) {
            throw new \RuntimeException('Database SQLite tidak ditemukan: '.$path);
        }

        return $path;
    }
}
