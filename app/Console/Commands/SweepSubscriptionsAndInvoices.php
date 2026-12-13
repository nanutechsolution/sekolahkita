<?php

namespace App\Console\Commands;

use App\Models\School;
use App\Services\Billing\InvoiceGenerationService;
use App\Services\SubscriptionService;
use Illuminate\Console\Command;

class SweepSubscriptionsAndInvoices extends Command
{
    protected $signature = 'sekolahkita:sweep';

    protected $description = 'Tandai langganan kedaluwarsa dan tagihan SPP jatuh tempo.';

    public function handle(SubscriptionService $subscriptions, InvoiceGenerationService $invoices): int
    {
        $changed = $subscriptions->sweepExpired();
        $this->info("Langganan berubah status: {$changed}.");

        $overdue = 0;
        foreach (School::all() as $school) {
            $overdue += $invoices->markOverdue($school);
        }
        $this->info("Tagihan ditandai tunggakan: {$overdue}.");

        return self::SUCCESS;
    }
}
