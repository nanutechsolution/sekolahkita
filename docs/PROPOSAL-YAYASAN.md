# Proposal untuk Yayasan — SekolahKita

## Masalah yang biasa dialami yayasan multi-sekolah
- Tagihan SPP dicatat spreadsheet per sekolah; tunggakan baru ketahuan akhir bulan; bukti bayar tersebar di chat.
- Presensi wali kelas di kertas/buku, orang tua tidak tahu anaknya alpa pada hari yang sama.
- Rapor diketik ulang tiap semester dengan format berbeda antar sekolah.
- Data anak tersimpan tanpa catatan persetujuan orang tua yang rapi (risiko UU PDP).

## Penawaran SekolahKita
Satu sistem untuk semua sekolah dalam yayasan, data antar sekolah terisolasi secara otomatis:

1. **SPP & pembayaran** — tagihan bulanan otomatis (termasuk beasiswa & cicilan), orang tua membayar via VA/QRIS dengan akun gateway masing-masing sekolah atau tunai di loket; setiap pembayaran terverifikasi webhook, anti dobel, dan berkuitansi.
2. **Presensi < 1 menit per kelas + WhatsApp** ke orang tua untuk siswa yang tidak hadir.
3. **Nilai & rapor PDF** dengan format (kurikulum & predikat) diatur per sekolah.
4. **Portal orang tua & siswa** ringan di HP: tagihan, presensi, nilai.
5. **Keamanan**: 2FA untuk admin/bendahara, audit log perubahan uang & nilai, backup terenkripsi yang diuji restore, persetujuan orang tua tercatat untuk data anak.

## Paket (usulan, lihat HARGA.md)
Dasar Rp149rb — Pro Rp299rb — Unggulan Rp749rb per yayasan per bulan, trial 14 hari. Tidak ada biaya per sekolah di dalam kuota paket.

## Langkah adopsi
1. Daftar yayasan + sekolah pertama (trial).
2. Impor Excel siswa/guru (baris salah dilaporkan jelas untuk diperbaiki).
3. Atur tarif SPP per kelas, terbitkan tagihan pertama.
4. Latih bendahara & wali kelas (panduan per peran tersedia di `docs/panduan/`).

## Yang tidak termasuk v1
CBT/ujian online, LMS, perpustakaan, sinkronisasi Dapodik (tersedia ekspor Excel).
