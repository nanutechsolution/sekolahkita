<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use BelongsToTenant, HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => InvoiceStatus::class,
            'amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'due_date' => 'date',
        ];
    }

    public function foundation(): BelongsTo
    {
        return $this->belongsTo(Foundation::class);
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function netAmount(): float
    {
        return (float) $this->amount - (float) $this->discount_amount;
    }

    public function remainingAmount(): float
    {
        return max(0, $this->netAmount() - (float) $this->amount_paid);
    }

    /** Recompute status from amount_paid unless cancelled. */
    public function refreshStatus(): void
    {
        if ($this->status === InvoiceStatus::Cancelled) {
            return;
        }

        $remaining = $this->remainingAmount();
        if ($remaining <= 0) {
            $this->status = InvoiceStatus::Paid;
        } elseif ((float) $this->amount_paid > 0) {
            $this->status = InvoiceStatus::Partial;
        } elseif ($this->due_date && $this->due_date->isPast()) {
            $this->status = InvoiceStatus::Overdue;
        } else {
            $this->status = InvoiceStatus::Unpaid;
        }
    }
}
