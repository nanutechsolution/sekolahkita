<?php

namespace App\Services\Billing;

use App\Enums\InvoiceStatus;
use App\Mail\InvoiceReminderMail;
use App\Models\Invoice;
use App\Models\NotificationLog;
use App\Models\School;
use App\Services\Notifications\WhatsappNotifier;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class InvoiceReminderService
{
    /**
     * Remind guardians about invoices due within $daysAhead days (and overdue ones).
     * Idempotent per day per invoice: a second run on the same day sends nothing new.
     * Returns number of invoices reminded.
     */
    public function sendDueReminders(School $school, int $daysAhead = 3): int
    {
        return TenantContext::run($school->foundation_id, $school->id, function () use ($school, $daysAhead) {
            $invoices = Invoice::query()
                ->where('school_id', $school->id)
                ->whereIn('status', [InvoiceStatus::Unpaid->value, InvoiceStatus::Partial->value, InvoiceStatus::Overdue->value])
                ->whereRaw('amount - discount_amount > amount_paid')
                ->whereDate('due_date', '<=', now()->addDays($daysAhead)->toDateString())
                ->with(['student.guardians'])
                ->orderBy('due_date')
                ->get();

            $notified = 0;
            foreach ($invoices as $invoice) {
                $alreadyToday = NotificationLog::query()
                    ->where('related_type', Invoice::class)
                    ->where('related_id', $invoice->id)
                    ->whereDate('created_at', now()->toDateString())
                    ->exists();
                if ($alreadyToday) {
                    continue;
                }

                $student = $invoice->student;
                if ($student?->parent_phone) {
                    app(WhatsappNotifier::class)->send(
                        $student->parent_phone,
                        "Pengingat tagihan SPP {$student->name} periode {$invoice->period}: sisa Rp"
                        .number_format($invoice->remainingAmount(), 0, ',', '.')
                        .", jatuh tempo {$invoice->due_date?->translatedFormat('d M Y')}. Mohon segera membayar melalui portal atau loket sekolah.",
                        $student,
                        $invoice
                    );
                }

                foreach ($student?->guardians ?? [] as $guardian) {
                    if ($guardian->email) {
                        try {
                            Mail::to($guardian->email)->send(new InvoiceReminderMail($invoice));
                        } catch (\Throwable $e) {
                            Log::warning('Email pengingat tagihan gagal: '.$e->getMessage());
                        }
                    }
                }

                $notified++;
            }

            return $notified;
        });
    }
}
