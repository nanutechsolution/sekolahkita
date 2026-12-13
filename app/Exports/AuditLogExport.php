<?php

namespace App\Exports;

use App\Models\AuditLog;
use App\Models\User;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class AuditLogExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(protected ?User $user = null) {}

    public function collection()
    {
        $user = $this->user;

        return AuditLog::query()
            ->when($user && ! $user->isSuperAdmin(), function ($q) use ($user) {
                if ($user->foundation_id) {
                    $q->where('foundation_id', $user->foundation_id);
                }
                if ($user->school_id) {
                    $q->where('school_id', $user->school_id);
                }
            })
            ->with('user')
            ->latest('id')
            ->limit(5000)
            ->get();
    }

    public function headings(): array
    {
        return ['Waktu', 'Aktor', 'Aksi', 'Objek', 'ID Objek', 'IP'];
    }

    public function map($log): array
    {
        return [
            $log->created_at?->toDateTimeString(),
            $log->user?->name,
            $log->action,
            $log->auditable_type,
            $log->auditable_id,
            $log->ip_address,
        ];
    }
}
