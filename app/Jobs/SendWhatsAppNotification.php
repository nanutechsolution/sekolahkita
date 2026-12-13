<?php

namespace App\Jobs;

use App\Models\Student;
use App\Services\Notifications\WhatsappNotifier;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable as JobBase;
use Illuminate\Queue\SerializesModels;

class SendWhatsAppNotification implements ShouldQueue
{
    use JobBase, Queueable, SerializesModels;

    public function __construct(
        public int $studentId,
        public string $statusLabel,
        public string $dateLabel,
    ) {}

    public function handle(): void
    {
        $student = Student::withoutGlobalScopes()->whereKey($this->studentId)->first();
        if ($student) {
            app(WhatsappNotifier::class)->notifyStudentAbsence($student, $this->statusLabel, $this->dateLabel);
        }
    }
}
