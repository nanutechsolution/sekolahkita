# Usulan Paket Harga (DRAF — keputusan final pemilik)

Harga final adalah keputusan pemilik usaha; angka di bawah adalah usulan awal untuk ditinjau bersama margin infrastruktur (server, Redis, backup, dukungan).

| Paket | Harga usulan / yayasan / bulan | Batas | Isi |
|-------|-------------------------------|-------|-----|
| Dasar | Rp149.000 | 1 sekolah, 250 siswa | SPP & pembayaran online (VA/QRIS sandbox→gateway sekolah), tunai & kuitansi, data induk + impor Excel, portal orang tua |
| Pro | Rp299.000 | 3 sekolah, 1.000 siswa | Semua Dasar + presensi & notifikasi WhatsApp, nilai & rapor PDF, beberapa sekolah dalam satu yayasan |
| Unggulan | Rp749.000 | 10 sekolah, 5.000 siswa | Semua Pro + dukungan prioritas, audit log lengkap, backup terenkripsi terjadwal, SLA respons |

Catatan:
- Diberlakukan per yayasan (bukan per sekolah) agar yayasan multi-sekolah mendapat nilai; sekolah mandiri membayar paket Dasar.
- Trial 14 hari tanpa kartu kredit.
- Penangguhan saat tunggak tidak menghapus data (fitur jual utama + aman secara hukum/etika).
- Harga di database (`plans`) dapat diubah super admin tanpa deploy.
