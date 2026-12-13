<?php

namespace App\Models;

use App\Jobs\SendAnnouncementBroadcast;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Announcement extends Model
{
    use BelongsToTenant, HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (Announcement $announcement) {
            if ($announcement->audience !== 'student'
                && $announcement->published_at
                && $announcement->published_at->lessThanOrEqualTo(now())) {
                SendAnnouncementBroadcast::dispatch($announcement->id);
            }
        });
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function foundation(): BelongsTo
    {
        return $this->belongsTo(Foundation::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isVisibleAt(\DateTimeInterface $when): bool
    {
        return $this->published_at->lessThanOrEqualTo($when)
            && ($this->expires_at === null || $this->expires_at->greaterThan($when));
    }
}
