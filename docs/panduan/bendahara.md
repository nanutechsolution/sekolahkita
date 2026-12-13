# Panduan Bendahara

1. **Login & 2FA wajib** (`/profil/keamanan`) sebelum kasir bisa dibuka.
2. **Tarif SPP**: Panel → Tarif SPP — buat tarif per sekolah (umum) atau per kelas, nominal & tanggal jatuh tempo (tanggal).
3. **Terbitkan tagihan bulanan**: halaman **Kasir SPP** → "Buat Semua" pada periode (YYYY-MM), atau otomatis tanggal 1 oleh sistem. Menjalankan ulang tidak menggandakan tagihan.
4. **Beasiswa/potongan**: atur pada data siswa (Panel → Siswa): persen dan/atau nominal potongan. Diterapkan otomatis pada tagihan berikutnya.
5. **Tunai di loket**: Kasir SPP → cari nama/NISN/nomor tagihan → isi nominal (maksimal sisa) → **Catat Tunai & Terbitkan Kuitansi**. Cetak kuitansi dari halaman kuitansi.
6. **Online (VA/QRIS)**: orang tua membayar dari portal; uang masuk dicatat otomatis oleh webhook gateway sekolah. Jangan catat manual — pembayaran Panel bersifat read-only agar tidak dobel.
7. **Tunggakan**: Kasir menampilkan tagihan terbuka; tagihan lewat jatuh tempo otomatis berstatus Tunggakan setelah sweep harian. Dasbor Panel menampilkan jumlah & penerimaan bulan ini.

Setiap pencatatan uang tercatat di log audit dengan nama Anda.
