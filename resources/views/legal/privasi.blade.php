@extends('layouts.app', ['title' => 'Kebijakan Privasi'])
@section('content')
    <article class="prose max-w-none rounded-2xl bg-white p-6 shadow-sm sm:p-10">
        <h1 class="text-2xl font-black">Kebijakan Privasi (Draf)</h1>
        <p class="mt-2 text-sm text-amber-700">Draf untuk ditinjau ahli hukum sebelum rilis publik.</p>
        <div class="mt-4 space-y-4 text-sm leading-7 text-slate-700">
            <p>SekolahKita memproses data pribadi peserta didik, guru, orang tua, dan staf atas nama yayasan/sekolah sebagai pengendali data, sesuai UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi.</p>
            <h2 class="font-bold">Data anak & persetujuan</h2>
            <p>Data anak hanya disimpan setelah persetujuan orang tua/wali tercatat (nama wali, versi persetujuan, waktu, alamat IP). Orang tua berhak menarik persetujuan selama anak bersekolah; penarikan dicatat dan memengaruhi pemrosesan selanjutnya sesuai ketentuan peraturan perundang-undangan.</p>
            <h2 class="font-bold">Tujuan & keamanan</h2>
            <p>Data dipakai untuk administrasi sekolah, penagihan SPP, presensi, penilaian, dan komunikasi sekolah–orang tua. Perlindungan meliputi: isolasi data antar sekolah, enkripsi berkas rahasia, 2FA untuk peran sensitif, audit log perubahan nilai dan keuangan, berkas privat, pembatasan laju akses, dan backup terenkripsi yang diuji restore.</p>
            <h2 class="font-bold">Penyimpanan & hak subjek data</h2>
            <p>Data disimpan selama anak terdaftar dan jangka waktu arsip yang diwajibkan sekolah/yayasan. Orang tua/wali dapat meminta akses, koreksi, dan penghapusan data melalui sekolah; permintaan diverifikasi sebagai wali yang sah.</p>
            <h2 class="font-bold">Kontak</h2>
            <p>Pertanyaan privasi disampaikan ke pengurus sekolah/yayasan pemilik data anak Anda, atau melalui halaman kontak resmi penyedia saat rilis.</p>
        </div>
    </article>
@endsection
