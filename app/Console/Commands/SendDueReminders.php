<?php

namespace App\Console\Commands;

use App\Models\School;
use App\Services\Billing\InvoiceReminderService;
use Illuminate\Console\Command;

class SendDueReminders extends Command
{
    protected $signature = 'reminders:send-due {--school=} {--days=3}';

    protected $description = 'Kirim pengingat tagihan SPP yang jatuh tempo dalam N hari (dan yang telat) ke orang tua.';

    public function handle(InvoiceReminderService $service): int
    {
        $schools = School::when($this->option('school'), fn ($q) => $q->where('id', $this->option('school')))->get();
        $total = 0;
        foreach ($schools as $school) {
            $count = $service->sendDueReminders($school, (int) $this->option('days'));
            $this->info("{$school->name}: {$count} pengingat terkirim.");
            $total += $count;
        }
        $this->info("Total: {$total} pengingat.");

        return self::SUCCESS;
    }
}
