<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use Illuminate\Console\Command;

class PruneAuditLogs extends Command
{
    protected $signature = 'audit:prune {--days=730}';

    protected $description = 'Hapus log audit yang lebih tua dari jumlah hari yang ditentukan (default 730 hari).';

    public function handle(): int
    {
        $days = max(30, (int) $this->option('days'));
        $deleted = AuditLog::where('created_at', '<', now()->subDays($days))->delete();
        $this->info("{$deleted} log audit lama dihapus (lebih tua dari {$days} hari).");

        return self::SUCCESS;
    }
}
