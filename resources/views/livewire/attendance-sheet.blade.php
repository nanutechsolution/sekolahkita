<div>
    @if ($message)
        <div class="mb-4 rounded-lg bg-emerald-100 px-4 py-3 text-emerald-900" role="status">{{ $message }}</div>
    @endif
    <form wire:submit="submit" class="space-y-3">
        <div class="flex flex-wrap gap-3 items-end">
            <label class="block">
                <span class="text-sm font-medium">Tanggal</span>
                <input type="date" wire:model="date" class="mt-1 block rounded-lg border-gray-300 px-3 py-2" required>
            </label>
        </div>
        <div class="grid gap-2">
            @forelse ($students as $student)
                <div class="flex items-center justify-between gap-3 rounded-xl bg-white p-3 shadow-sm">
                    <div>
                        <p class="font-semibold">{{ $student->name }}</p>
                        <p class="text-sm text-gray-500">{{ $student->nisn ?: $student->nis }}</p>
                    </div>
                    <select wire:model="statuses.{{ $student->id }}" class="rounded-lg border-gray-300 px-2 py-2" aria-label="Kehadiran {{ $student->name }}">
                        @foreach ($statusOptions as $status)
                            <option value="{{ $status->value }}">{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
            @empty
                <p class="rounded-lg bg-white p-4 text-gray-600">Tidak ada siswa aktif di kelas ini. Pilih kelas lain di atas.</p>
            @endforelse
        </div>
        <button type="submit" class="w-full rounded-xl bg-teal-700 px-4 py-3 font-semibold text-white sm:w-auto" wire:loading.attr="disabled">
            <span wire:loading.remove wire:target="submit">Simpan Presensi Kelas</span>
            <span wire:loading wire:target="submit">Menyimpan…</span>
        </button>
    </form>
</div>
