@extends('layouts.app', ['title' => 'Dokumen Siswa'])
@section('content')
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-black">Dokumen {{ $student->name }}</h1>
            <p class="text-sm text-slate-600">{{ $student->school?->name }} · Berkas bersifat privat dan hanya dapat dibuka oleh yang berhak.</p>
        </div>
        <a href="{{ $backUrl }}" class="text-sm font-semibold text-teal-700 underline">Kembali</a>
    </div>

    @if ($canUpload)
        <form method="POST" action="{{ route('staff.documents.store', $student) }}" enctype="multipart/form-data" class="mt-5 space-y-4 rounded-2xl bg-white p-6 shadow-sm">
            @csrf
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block"><span class="text-sm font-semibold">Judul dokumen</span>
                    <input name="title" required class="mt-1 w-full rounded-lg border-gray-300 px-3 py-2.5" placeholder="mis. Kartu Keluarga / Foto siswa">
                </label>
                <label class="block"><span class="text-sm font-semibold">Kategori</span>
                    <select name="category" class="mt-1 w-full rounded-lg border-gray-300 px-3 py-2.5">
                        <option value="foto">Foto</option>
                        <option value="dokumen_pendukung" selected>Dokumen Pendukung</option>
                        <option value="lainnya">Lainnya</option>
                    </select>
                </label>
            </div>
            <label class="block"><span class="text-sm font-semibold">Berkas (PDF/JPG/PNG, maks. 5MB)</span>
                <input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png" required class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2.5">
            </label>
            <button class="rounded-xl bg-teal-700 px-5 py-2.5 font-bold text-white">Unggah Privat</button>
        </form>
    @endif

    <div class="mt-5 space-y-3">
        @forelse ($documents as $document)
            <article class="flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-white p-4 shadow-sm">
                <div>
                    <p class="font-bold">{{ $document->title }}</p>
                    <p class="text-sm text-slate-500">{{ $document->categoryLabel() }} · {{ $document->mime }} · {{ number_format(($document->size ?? 0) / 1024, 0) }} KB · diunggah {{ $document->created_at?->translatedFormat('d M Y') }}</p>
                </div>
                <div class="flex gap-2">
                    <a href="{{ route('documents.download', $document) }}" class="rounded-lg bg-teal-700 px-3 py-2 text-sm font-semibold text-white">Unduh</a>
                    @if (auth()->user()?->can('delete', $document))
                        <form method="POST" action="{{ route('documents.destroy', $document) }}" onsubmit="return confirm('Hapus dokumen ini?')">
                            @csrf @method('DELETE')
                            <button class="rounded-lg bg-red-100 px-3 py-2 text-sm font-semibold text-red-800">Hapus</button>
                        </form>
                    @endif
                </div>
            </article>
        @empty
            <p class="rounded-2xl bg-white p-5 text-slate-600 shadow-sm">Belum ada dokumen.</p>
        @endforelse
    </div>
@endsection
