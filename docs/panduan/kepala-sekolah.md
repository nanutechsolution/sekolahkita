# Panduan Kepala Sekolah

1. **Login & 2FA wajib** seperti admin yayasan (`/profil/keamanan`).
2. **Dasbor Panel** menampilkan siswa aktif sekolah Anda, jumlah tunggakan, penerimaan bulan ini, dan status langganan yayasan.
3. **Master data**: Tahun Ajaran (tandai satu sebagai aktif), Kelas (+wali kelas), Mata Pelajaran, Guru. Semua hanya untuk sekolah Anda.
4. **Pengawasan**: Nilai → lihat rekap yang diinput guru; Log Audit (menu Sistem) mencatat perubahan nilai & uang.
5. **Keuangan**: lihat Tagihan SPP & Pembayaran (read-only). Pembayaran hanya tercipta dari loket/webhook, bukan diketik manual.
6. **Format rapor**: Panel → Sekolah → field Pengaturan sekolah (JSON): ubah `curriculum_label` dan ambang `predicate_thresholds` (A/B/C). Berlaku untuk PDF rapor berikutnya.

Siswa mutasi/lulus: Panel → Siswa → aksi **Mutasi Keluar** atau **Luluskan (Alumni)** pada baris siswa; riwayat tersimpan.
