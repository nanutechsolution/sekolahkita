<?php

namespace App\Console\Commands;

use App\Models\School;
use App\Services\Billing\InvoiceGenerationService;
use Illuminate\Console\Command;

class GenerateInvoices extends Command
{
    protected $signature = 'invoices:generate {period? : YYYY-MM, default bulan ini} {--school=}';

    protected $description = 'Buat tagihan SPP bulanan untuk semua siswa aktif (idempoten).';

    public function handle(InvoiceGenerationService $service): int
    {
        $period = $this->argument('period') ?: now()->format('Y-m');
        $schools = School::when($this->option('school'), fn ($q) => $q->where('id', $this->option('school')))->get();

        $totalCreated = 0;
        foreach ($schools as $school) {
            $stats = $service->generateForPeriod($school, $period);
            $this->info("{$school->name}: dibuat {$stats['created']}, sudah ada {$stats['skipped_existing']}, tanpa tarif {$stats['skipped_no_fee']}.");
            $totalCreated += $stats['created'];
        }
        $this->info("Selesai. Total tagihan baru: {$totalCreated} untuk periode {$period}.");

        return self::SUCCESS;
    }
}
