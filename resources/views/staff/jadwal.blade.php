@extends('layouts.app', ['title' => 'Jadwal Hari Ini'])
@section('content')
    <h1 class="text-2xl font-black">Jadwal Hari Ini</h1>
    <p class="mt-1 text-sm text-slate-600">{{ $dayLabel }}@if ($teacher) · {{ $teacher->name }} @endif</p>

    <div class="mt-5 space-y-3">
        @forelse ($entries as $entry)
            <article class="flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-white p-4 shadow-sm">
                <div>
                    <p class="font-bold">{{ $entry->subject?->name }}</p>
                    <p class="text-sm text-slate-500">Kelas {{ $entry->schoolClass?->name }} · {{ $entry->teacher?->name ?? $entry->teacher?->user?->name }}</p>
                </div>
                <p class="rounded-full bg-teal-100 px-3 py-1 font-semibold text-teal-900">{{ substr($entry->start_time, 0, 5) }}–{{ substr($entry->end_time, 0, 5) }}</p>
            </article>
        @empty
            <p class="rounded-2xl bg-white p-5 text-slate-600 shadow-sm">Tidak ada jadwal pada hari ini untuk Anda. Guru akan melihat jadwal mengajarnya; staf lain melihat jadwal sekolah hari ini.</p>
        @endforelse
    </div>
@endsection
