# Panduan Operator Sekolah

Tugas utama: data induk rapi agar guru/bendahara bekerja cepat.

1. **Buat kelas dulu**: Panel → Kelas (per tahun ajaran aktif). Nama kelas harus sama persis dengan kolom `nama_kelas` di Excel impor.
2. **Impor siswa**: menu **Impor** (atas) → unduh template → isi → unggah. Baris salah ditolak dan tertulis nomor baris + kolom + alasannya; perbaiki lalu unggah ulang. Kolom `persetujuan` isi `ya` dan `nama_wali_persetujuan` wajib ada.
   - Alternatif satu-satu: Panel → Siswa → Buat, centang persetujuan orang tua dan isi nama wali.
3. **Guru**: Panel → Guru (bisa hubungkan ke akun pengguna guru).
4. **Akun orang tua/siswa**: Panel → Pengguna dengan peran Orang Tua/Siswa, lalu hubungkan: orang tua lewat email pada impor (atau hubungi admin untuk menautkan), siswa lewat field Akun siswa pada data siswa.
5. **Ekspor**: menu Impor → Ekspor data siswa (.xlsx) untuk cadangan/manual Dapodik-style.
6. **Naik kelas massal**: Panel → Siswa → per baris aksi Naik Kelas/Pindah Kelas. Mutasi ke sekolah lain ditangani admin (riwayat tercatat di kedua sekolah).

Anda tidak dapat melihat data sekolah lain.
