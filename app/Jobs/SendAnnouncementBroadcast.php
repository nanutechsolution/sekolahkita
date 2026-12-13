<?php

namespace App\Jobs;

use App\Models\Announcement;
use App\Models\Student;
use App\Services\Notifications\WhatsappNotifier;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable as JobBase;
use Illuminate\Queue\SerializesModels;

class SendAnnouncementBroadcast implements ShouldQueue
{
    use JobBase, Queueable, SerializesModels;

    public function __construct(public int $announcementId) {}

    public function handle(): void
    {
        $announcement = Announcement::withoutGlobalScopes()->find($this->announcementId);
        if (! $announcement || $announcement->audience === 'student') {
            return;
        }

        $phones = Student::withoutGlobalScopes()
            ->where('school_id', $announcement->school_id)
            ->where('status', 'active')
            ->whereNotNull('parent_phone')
            ->where('parent_phone', '!=', '')
            ->pluck('parent_phone')
            ->unique();

        $notifier = app(WhatsappNotifier::class);
        foreach ($phones as $phone) {
            $notifier->send(
                $phone,
                "Pengumuman {$announcement->school?->name}: {$announcement->title}\n{$announcement->body}",
                null,
                $announcement
            );
        }
    }
}
