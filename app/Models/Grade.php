<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

class Grade extends Model
{
    use BelongsToTenant, HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'score' => 'decimal:2',
            'knowledge_score' => 'decimal:2',
            'skill_score' => 'decimal:2',
            'semester' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Grade $grade) {
            // When both components are present, the final score is their average.
            if ($grade->knowledge_score !== null && $grade->skill_score !== null) {
                $grade->score = round(((float) $grade->knowledge_score + (float) $grade->skill_score) / 2, 2);
            }

            if ($grade->score === null || $grade->score === '') {
                throw ValidationException::withMessages([
                    'score' => 'Nilai akhir wajib diisi, atau lengkapi Nilai Pengetahuan dan Keterampilan sekaligus.',
                ]);
            }
        });
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function foundation(): BelongsTo
    {
        return $this->belongsTo(Foundation::class);
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /** Kriteria ketuntasan: KKTP mapel bila diatur, else default sekolah (70). */
    public function isComplete(): bool
    {
        $threshold = $this->subject?->passing_score
            ?? $this->school?->reportSetting('passing_score_default', 70);

        return (float) $this->score >= (float) $threshold;
    }

    public function completionLabel(): string
    {
        return $this->isComplete() ? 'Tuntas' : 'Belum Tuntas';
    }

    /** Predicate from the school's configured thresholds, e.g. A>=90, B>=80, C>=70, else D. */
    public function predicate(): string
    {
        $thresholds = $this->school?->reportSetting('predicate_thresholds', ['A' => 90, 'B' => 80, 'C' => 70]) ?? ['A' => 90, 'B' => 80, 'C' => 70];
        $score = (float) $this->score;
        foreach (['A', 'B', 'C'] as $letter) {
            if (isset($thresholds[$letter]) && $score >= (float) $thresholds[$letter]) {
                return $letter;
            }
        }

        return 'D';
    }
}
