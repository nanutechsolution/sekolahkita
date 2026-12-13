<?php

namespace App\Filament\Resources\Students\Pages;

use App\Filament\Resources\Students\StudentResource;
use App\Models\StudentConsent;
use App\Models\StudentHistory;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Validation\ValidationException;

class ManageStudents extends ManageRecords
{
    protected static string $resource = StudentResource::class;

    /** Consent captured from the create form, persisted after the student is created. */
    public ?array $pendingConsent = null;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->mutateFormDataUsing(function (array $data): array {
                    $given = $data['consent_given'] ?? null;
                    $guardian = trim((string) ($data['consent_guardian_name'] ?? ''));

                    if (! $given || $guardian === '') {
                        throw ValidationException::withMessages([
                            'consent_given' => 'Persetujuan orang tua/wali wajib dicentang dan nama wali yang menyetujui wajib diisi untuk data anak (UU PDP).',
                        ]);
                    }

                    $this->pendingConsent = ['guardian_name' => $guardian];
                    unset($data['consent_given'], $data['consent_guardian_name']);

                    return $data;
                })
                ->after(function ($record) {
                    if (! $this->pendingConsent) {
                        return;
                    }

                    StudentConsent::create([
                        'foundation_id' => $record->foundation_id,
                        'school_id' => $record->school_id,
                        'student_id' => $record->id,
                        'guardian_name' => $this->pendingConsent['guardian_name'],
                        'consent_version' => '1.0',
                        'ip_address' => request()->ip(),
                        'consented_at' => now(),
                    ]);
                    StudentHistory::create([
                        'foundation_id' => $record->foundation_id,
                        'school_id' => $record->school_id,
                        'student_id' => $record->id,
                        'class_id' => $record->class_id,
                        'academic_year_id' => $record->academic_year_id,
                        'action' => 'enrolled',
                        'occurred_at' => now()->toDateString(),
                    ]);
                    $this->pendingConsent = null;
                }),
        ];
    }
}
