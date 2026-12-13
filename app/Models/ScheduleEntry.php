<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduleEntry extends Model
{
    use BelongsToTenant, HasFactory;

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::saving(function (ScheduleEntry $entry) {
            if ($entry->class_id && $entry->day_of_week && $entry->start_time && $entry->end_time) {
                app(\App\Services\ScheduleService::class)->assertNoConflict([
                    'class_id' => (int) $entry->class_id,
                    'teacher_id' => $entry->teacher_id ? (int) $entry->teacher_id : null,
                    'day_of_week' => (int) $entry->day_of_week,
                    'start_time' => (string) $entry->start_time,
                    'end_time' => (string) $entry->end_time,
                    'school_id' => (int) ($entry->school_id ?? $entry->schoolClass?->school_id ?? 0),
                ], $entry->exists ? (int) $entry->id : null);
            }
        });
    }

    public function foundation(): BelongsTo
    {
        return $this->belongsTo(Foundation::class);
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }
}
