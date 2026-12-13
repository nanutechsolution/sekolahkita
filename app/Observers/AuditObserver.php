<?php

namespace App\Observers;

use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Model;

/** Audit money (Payment/Invoice) and grade changes. */
class AuditObserver
{
    public function created(Model $model): void
    {
        app(AuditLogger::class)->log('created', $model, [], $this->tracked($model));
    }

    public function updated(Model $model): void
    {
        $dirty = [];
        foreach ($model->getDirty() as $key => $value) {
            if (in_array($key, ['updated_at'], true)) {
                continue;
            }
            $dirty[$key] = ['old' => $model->getOriginal($key), 'new' => $value];
        }
        if ($dirty !== []) {
            app(AuditLogger::class)->log('updated', $model, $dirty, $dirty);
        }
    }

    public function deleted(Model $model): void
    {
        app(AuditLogger::class)->log('deleted', $model, $this->tracked($model), []);
    }

    protected function tracked(Model $model): array
    {
        $fields = match ($model::class) {
            \App\Models\Grade::class => ['score', 'subject_id', 'student_id', 'semester', 'recorded_by'],
            \App\Models\Payment::class => ['amount', 'status', 'method', 'receipt_number', 'provider_ref'],
            \App\Models\Invoice::class => ['amount', 'discount_amount', 'amount_paid', 'status', 'period'],
            default => [],
        };

        $out = [];
        foreach ($fields as $field) {
            $out[$field] = $model->getAttribute($field);
        }

        return $out;
    }
}
