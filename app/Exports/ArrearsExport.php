<?php

namespace App\Exports;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\School;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ArrearsExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(protected ?School $school = null) {}

    public function collection()
    {
        return Invoice::query()
            ->whereIn('status', [InvoiceStatus::Unpaid->value, InvoiceStatus::Partial->value, InvoiceStatus::Overdue->value])
            ->whereRaw('amount - discount_amount > amount_paid')
            ->when($this->school, fn ($q) => $q->where('school_id', $this->school->id))
            ->with(['student.schoolClass'])
            ->orderBy('due_date')
            ->get();
    }

    public function headings(): array
    {
        return ['Nomor Tagihan', 'Periode', 'Nama Siswa', 'Kelas', 'Jatuh Tempo', 'Sisa Tagihan', 'HP Orang Tua'];
    }

    public function map($invoice): array
    {
        return [
            $invoice->number,
            $invoice->period,
            $invoice->student?->name,
            $invoice->student?->schoolClass?->name,
            $invoice->due_date?->toDateString(),
            $invoice->remainingAmount(),
            $invoice->student?->parent_phone,
        ];
    }
}
