<?php

namespace App\Services\Notifications;

use App\Models\NotificationLog;
use App\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * WhatsApp sender. Default driver "log" persists every message to
 * notification_logs (sandbox, no credentials). A real provider driver
 * only changes this class — callers (jobs/services) stay unchanged.
 */
class WhatsappNotifier
{
    public function send(string $to, string $message, ?Student $student = null, ?Model $related = null): NotificationLog
    {
        $status = 'logged';

        if (config('services.whatsapp.driver') === 'http') {
            try {
                $response = Http::timeout(10)->withToken((string) env('WHATSAPP_API_TOKEN'))
                    ->post(env('WHATSAPP_API_URL', ''), ['to' => $to, 'message' => $message]);
                $status = $response->successful() ? 'sent' : 'failed';
            } catch (\Throwable $e) {
                $status = 'failed';
                Log::warning('WhatsApp HTTP gagal: '.$e->getMessage());
            }
        }

        Log::info('WhatsApp (log driver)', ['to' => $to, 'message' => $message, 'status' => $status]);

        return NotificationLog::create([
            'foundation_id' => $student?->foundation_id,
            'school_id' => $student?->school_id,
            'student_id' => $student?->id,
            'channel' => 'whatsapp',
            'recipient' => $to,
            'message' => $message,
            'status' => $status,
            'related_type' => $related ? $related::class : null,
            'related_id' => $related?->getKey(),
        ]);
    }

    public function notifyStudentAbsence(Student $student, string $statusLabel, string $dateLabel, ?Model $related = null): ?NotificationLog
    {
        $phone = $student->parent_phone;
        if (! $phone) {
            return null;
        }

        $message = "Yth. Orang tua/wali {$student->name}, anak Anda tercatat {$statusLabel} pada {$dateLabel} di {$student->school?->name}. Mohon konfirmasi ke sekolah. Terima kasih.";

        return $this->send($phone, $message, $student, $related);
    }
}
