@extends('layouts.app', ['title' => 'Beranda'])

@section('content')
    <section class="grid items-center gap-8 rounded-3xl bg-teal-800 px-6 py-10 text-white lg:grid-cols-2 lg:px-10">
        <div>
            <p class="text-sm font-semibold uppercase tracking-wide text-teal-200">Untuk SD, SMP, SMA/SMK & yayasan</p>
            <h1 class="mt-3 text-3xl font-black leading-tight sm:text-4xl">Urusan sekolah beres dalam satu tempat.</h1>
            <p class="mt-4 max-w-xl text-teal-50">Tagihan SPP otomatis, bayar lewat VA/QRIS atau tunai di loket, presensi kelas sekali kirim dengan notifikasi WhatsApp, sampai rapor PDF — tanpa ribet dan tanpa ubah kode untuk sekolah baru.</p>
            <div class="mt-6 flex flex-wrap gap-3">
                <a href="{{ route('onboarding.create') }}" class="rounded-xl bg-white px-5 py-3 font-bold text-teal-800">Daftar & Coba 14 Hari</a>
                <a href="{{ route('login') }}" class="rounded-xl border border-teal-200 px-5 py-3 font-semibold">Masuk Akun</a>
            </div>
            <p class="mt-3 text-sm text-teal-100">Tanpa kartu kredit untuk trial. Data demo memakai nama fiktif.</p>
        </div>
        <div class="grid grid-cols-2 gap-3 text-slate-900">
            <div class="rounded-2xl bg-white p-4"><p class="text-2xl font-black text-teal-700">&lt; 1 mnt</p><p class="text-sm">Presensi satu kelas selesai sekali kirim</p></div>
            <div class="rounded-2xl bg-white p-4"><p class="text-2xl font-black text-teal-700">VA / QRIS</p><p class="text-sm">Webhook terverifikasi & anti dobel</p></div>
            <div class="rounded-2xl bg-white p-4"><p class="text-2xl font-black text-teal-700">WA Otomatis</p><p class="text-sm">Orang tua dapat kabar kehadiran anak</p></div>
            <div class="rounded-2xl bg-white p-4"><p class="text-2xl font-black text-teal-700">PDF Rapor</p><p class="text-sm">Format mengikuti kurikulum sekolah</p></div>
        </div>
    </section>

    <section class="mt-10">
        <h2 class="text-2xl font-black">Fitur utama</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ([
                ['SPP & Pembayaran Online', 'Tagihan bulanan otomatis, beasiswa & potongan, cicilan, tunggakan, VA/QRIS, tunai di loket, dan kuitansi.'],
                ['Data Induk & Impor Excel', 'Siswa, guru, kelas, tahun ajaran. Impor massal dengan pesan kesalahan yang jelas per baris.'],
                ['Presensi + WhatsApp', 'Wali kelas mencatat satu kelas dalam satu layar. Orang tua langsung menerima notifikasi.'],
                ['Nilai & Rapor PDF', 'Input nilai per mata pelajaran, lalu terbitkan rapor dengan kop dan predikat sesuai sekolah.'],
                ['Portal Orang Tua & Siswa', 'Lihat tagihan, status bayar, presensi, dan nilai anak dari HP — ringan untuk internet lambat.'],
                ['Aman untuk Yayasan', 'Satu yayasan banyak sekolah. Data antar sekolah terisolasi, 2FA admin, audit log uang & nilai.'],
            ] as [$t, $d])
                <article class="rounded-2xl bg-white p-5 shadow-sm">
                    <h3 class="font-bold text-teal-800">{{ $t }}</h3>
                    <p class="mt-2 text-sm leading-6 text-slate-600">{{ $d }}</p>
                </article>
            @endforeach
        </div>
    </section>

    <section class="mt-10">
        <h2 class="text-2xl font-black">Paket harga</h2>
        <p class="mt-1 text-sm text-slate-600">Usulan harga — harga final mengikuti ketentuan penyedia.</p>
        <div class="mt-4 grid gap-4 md:grid-cols-3">
            @foreach ($plans as $plan)
                <article class="rounded-2xl bg-white p-6 shadow-sm {{ ($plan->slug ?? '') === 'pro' ? 'ring-2 ring-teal-600' : '' }}">
                    <h3 class="text-lg font-black">{{ $plan->name }}</h3>
                    <p class="mt-2"><span class="text-3xl font-black text-teal-800">Rp{{ number_format((float) $plan->price_monthly, 0, ',', '.') }}</span> <span class="text-sm text-slate-500">/bulan</span></p>
                    <p class="mt-1 text-sm text-slate-600">Maks. {{ $plan->max_schools }} sekolah · {{ number_format($plan->max_students) }} siswa</p>
                    <ul class="mt-4 space-y-2 text-sm">
                        @foreach (($plan->features ?? []) as $feature)
                            <li class="flex gap-2"><span class="text-teal-600">✓</span>{{ $feature }}</li>
                        @endforeach
                    </ul>
                    <a href="{{ route('onboarding.create', ['plan' => $plan->slug ?? 'pro']) }}" class="mt-5 block rounded-xl bg-teal-700 px-4 py-2.5 text-center font-semibold text-white">Mulai Trial</a>
                </article>
            @endforeach
        </div>
    </section>

    <section class="mt-10 rounded-2xl bg-white p-6 shadow-sm">
        <h2 class="text-xl font-black">Cara mulai</h2>
        <ol class="mt-3 grid gap-3 text-sm leading-6 text-slate-700 sm:grid-cols-3">
            <li><strong>1. Daftar yayasan & sekolah</strong> — trial 14 hari langsung aktif, tanpa ubah kode.</li>
            <li><strong>2. Impor data</strong> — unggah Excel siswa/guru; baris salah diberi tahu persis di mana.</li>
            <li><strong>3. Terbitkan tagihan</strong> — SPP tercatat, orang tua membayar via VA/QRIS atau loket.</li>
        </ol>
    </section>
@endsection
