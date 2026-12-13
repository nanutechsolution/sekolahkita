<?php

namespace App\Services\Billing;

use App\Enums\InvoiceStatus;
use App\Enums\StudentStatus;
use App\Models\AcademicYear;
use App\Models\Invoice;
use App\Models\School;
use App\Models\Student;
use App\Models\TuitionSetting;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class InvoiceGenerationService
{
    public function __construct(protected AuditLogger $audit) {}

    /**
     * Generate one monthly SPP invoice per active student for $period (YYYY-MM).
     * Idempotent: existing invoices are kept (counted as skipped).
     *
     * @return array{created: int, skipped_existing: int, skipped_no_fee: int}
     */
    public function generateForPeriod(School $school, string $period, ?User $actor = null): array
    {
        if (! preg_match('/^\d{4}-\d{2}$/', $period)) {
            throw new \InvalidArgumentException('Format periode harus YYYY-MM.');
        }

        return TenantContext::run($school->foundation_id, $school->id, function () use ($school, $period, $actor) {
            $stats = ['created' => 0, 'skipped_existing' => 0, 'skipped_no_fee' => 0];

            $students = Student::where('school_id', $school->id)
                ->where('status', StudentStatus::Active->value)
                ->with('schoolClass')
                ->get();

            foreach ($students as $student) {
                $setting = $this->resolveTuitionSetting($student);
                if (! $setting) {
                    $stats['skipped_no_fee']++;

                    continue;
                }

                $existing = Invoice::where('school_id', $school->id)
                    ->where('student_id', $student->id)
                    ->where('period', $period)
                    ->where('title', $setting->name)
                    ->exists();
                if ($existing) {
                    $stats['skipped_existing']++;

                    continue;
                }

                $amount = (float) $setting->amount;
                $discount = round($amount * ((float) $student->tuition_discount_percent) / 100, 2)
                    + (float) $student->tuition_discount_amount;
                $discount = min($amount, max(0, $discount));

                $invoice = Invoice::create([
                    'foundation_id' => $school->foundation_id,
                    'school_id' => $school->id,
                    'student_id' => $student->id,
                    'academic_year_id' => $student->academic_year_id ?? $setting->academic_year_id,
                    'number' => $this->invoiceNumber($school, $period, $student->id),
                    'title' => $setting->name,
                    'period' => $period,
                    'amount' => $amount,
                    'discount_amount' => $discount,
                    'amount_paid' => 0,
                    'status' => InvoiceStatus::Unpaid,
                    'due_date' => $this->dueDate($period, (int) $setting->due_day),
                ]);

                $this->audit->log('invoice.generated', $invoice, [], [
                    'period' => $period,
                    'amount' => $amount,
                    'discount_amount' => $discount,
                ], $actor);

                $stats['created']++;
            }

            return $stats;
        });
    }

    protected function resolveTuitionSetting(Student $student): ?TuitionSetting
    {
        // Class-specific setting wins over the school-wide default.
        if ($student->class_id) {
            $setting = TuitionSetting::where('school_id', $student->school_id)
                ->where('class_id', $student->class_id)
                ->where('is_active', true)
                ->when($student->academic_year_id, fn ($q) => $q->where('academic_year_id', $student->academic_year_id))
                ->latest()
                ->first();
            if ($setting) {
                return $setting;
            }
        }

        return TuitionSetting::where('school_id', $student->school_id)
            ->whereNull('class_id')
            ->where('is_active', true)
            ->latest()
            ->first();
    }

    protected function dueDate(string $period, int $dueDay): Carbon
    {
        [$year, $month] = array_map('intval', explode('-', $period));
        $day = min(max(1, $dueDay), Carbon::create($year, $month, 1)->daysInMonth);

        return Carbon::create($year, $month, $day)->startOfDay();
    }

    protected function invoiceNumber(School $school, string $period, int $studentId): string
    {
        return 'INV-'.$school->id.'-'.str_replace('-', '', $period).'-'.str_pad((string) $studentId, 5, '0', STR_PAD_LEFT);
    }

    /** Cancel an unpaid/partial invoice. Paid invoices must be refunded first. */
    public function cancelInvoice(Invoice $invoice, User $actor, ?string $reason = null): Invoice
    {
        return DB::transaction(function () use ($invoice, $actor, $reason) {
            $locked = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === InvoiceStatus::Cancelled) {
                throw new \InvalidArgumentException('Tagihan ini sudah dibatalkan.');
            }
            if ($locked->status === InvoiceStatus::Paid || (float) $locked->amount_paid > 0) {
                throw new \InvalidArgumentException('Tagihan lunas tidak dapat dibatalkan. Lakukan refund pembayaran terlebih dahulu.');
            }

            $old = ['status' => $locked->status->value];
            $locked->status = InvoiceStatus::Cancelled;
            $locked->save();

            $this->audit->log('invoice.cancelled', $locked, $old, [
                'status' => 'cancelled',
                'reason' => $reason,
            ], $actor);

            return $locked;
        });
    }

    /** Move unpaid past-due invoices of a school to overdue. Returns updated count. */
    public function markOverdue(School $school): int
    {
        return TenantContext::run($school->foundation_id, $school->id, function () use ($school) {
            $count = 0;
            Invoice::where('school_id', $school->id)
                ->whereIn('status', [InvoiceStatus::Unpaid->value, InvoiceStatus::Partial->value])
                ->whereDate('due_date', '<', now()->toDateString())
                ->chunkById(200, function ($invoices) use (&$count) {
                    foreach ($invoices as $invoice) {
                        $invoice->refreshStatus();
                        // Refresh keeps partial as partial; force overdue only when nothing paid.
                        if ((float) $invoice->amount_paid <= 0) {
                            $invoice->status = InvoiceStatus::Overdue;
                        }
                        $invoice->save();
                        $count++;
                    }
                });

            return $count;
        });
    }

    public function activeYearFor(School $school): ?AcademicYear
    {
        return AcademicYear::where('school_id', $school->id)->active()->latest('starts_at')->first();
    }

    /** @return \Illuminate\Support\Collection<int,Invoice> unpaid/partial invoices of a school, oldest first. */
    public function arrearsFor(School $school)
    {
        return Invoice::where('school_id', $school->id)
            ->whereIn('status', [InvoiceStatus::Unpaid->value, InvoiceStatus::Partial->value, InvoiceStatus::Overdue->value])
            ->whereRaw('amount - discount_amount > amount_paid')
            ->with('student')
            ->orderBy('due_date')
            ->get();
    }
}
