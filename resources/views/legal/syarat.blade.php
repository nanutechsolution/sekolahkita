@extends('layouts.app', ['title' => 'Syarat Layanan'])
@section('content')
    <article class="max-w-none rounded-2xl bg-white p-6 shadow-sm sm:p-10">
        <h1 class="text-2xl font-black">Syarat Layanan (Draf)</h1>
        <p class="mt-2 text-sm text-amber-700">Draf untuk ditinjau ahli hukum sebelum rilis publik.</p>
        <div class="mt-4 space-y-4 text-sm leading-7 text-slate-700">
            <p>Layanan SekolahKita disediakan untuk yayasan dan sekolah swasta yang terdaftar. Satu yayasan dapat mengelola banyak sekolah; data antar yayasan dan antar sekolah terisolasi.</p>
            <h2 class="font-bold">Langganan & penangguhan</h2>
            <p>Masa trial 14 hari. Setelah pembayaran lunas, akses aktif selama periode berbayar. Apabila pembayaran tidak diterima sampai akhir periode/trial, akses dapat ditangguhkan (suspend) — <strong>data tidak dihapus</strong> dan dapat diaktifkan kembali setelah pembayaran.</p>
            <h2 class="font-bold">Pembayaran SPP</h2>
            <p>Pembayaran SPP oleh orang tua diproses melalui gateway pembayaran milik masing-masing sekolah atau tunai di loket yang dicatat bendahara. Kuitansi diterbitkan untuk setiap pembayaran terkonfirmasi.</p>
            <h2 class="font-bold">Kewajiban sekolah</h2>
            <p>Sekolah wajib memperoleh dan mencatat persetujuan orang tua/wali atas pemrosesan data anak, menjaga kredensial akun (termasuk 2FA untuk admin/bendahara), dan menunjuk penanggung jawab data pribadi di sekolah.</p>
            <h2 class="font-bold">Tanggung jawab</h2>
            <p>Penyedia berupaya menjaga ketersediaan layanan dan melindungi data sesuai Kebijakan Privasi, termasuk backup terenkripsi.</p>
            <p>Isi akhir syarat layanan ditetapkan setelah tinjauan hukum dan keputusan harga final oleh pemilik usaha.</p>
        </div>
    </article>
@endsection
