<?php

namespace App\Livewire;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\AttendanceService;
use Illuminate\View\View;
use Livewire\Component;

class AttendanceSheet extends Component
{
    public ?int $classId = null;

    public string $date = '';

    /** @var array<int,string> student_id => status value */
    public array $statuses = [];

    public ?string $message = null;

    public function mount($classId = null, $date = null): void
    {
        $this->classId = $classId !== null ? (int) $classId : null;
        $this->date = $date ?: now()->toDateString();
        $this->statuses = $this->defaultStatuses();
    }

    public function students()
    {
        if (! $this->classId) {
            return collect();
        }

        return Student::query()
            ->where('class_id', $this->classId)
            ->where('status', 'active')
            ->orderBy('name')
            ->get();
    }

    protected function defaultStatuses(): array
    {
        $out = [];
        $existing = $this->classId && $this->date
            ? Attendance::query()
                ->where('class_id', $this->classId)
                ->whereDate('date', $this->date)
                ->pluck('status', 'student_id')
            : collect();

        foreach ($this->students() as $student) {
            // Parent-submitted excuses (or earlier entries today) pre-fill the sheet.
            $val = $existing[$student->id] ?? null;
            $out[$student->id] = $val instanceof AttendanceStatus ? $val->value : ($val ?: AttendanceStatus::Present->value);
        }

        return $out;
    }

    public function submit(AttendanceService $service): void
    {
        $class = SchoolClass::findOrFail($this->classId);
        abort_unless(auth()->user()?->can('create', Attendance::class), 403);

        $result = $service->submit($class, $this->date ?: now()->toDateString(), $this->statuses, auth()->user());
        $this->message = "Presensi tersimpan untuk {$result['recorded']} siswa. Notifikasi WhatsApp terkirim/tercatat untuk {$result['notified']} orang tua.";
    }

    public function render(): View
    {
        return view('livewire.attendance-sheet', [
            'students' => $this->students(),
            'statusOptions' => AttendanceStatus::cases(),
        ]);
    }
}
