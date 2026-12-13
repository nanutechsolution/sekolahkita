# Progress

- [x] Fase 0: PRD, ERD, backlog dengan kriteria terima (`docs/PRD.md`, `ERD.md`, `BACKLOG.md`)
- [x] Scaffold: Laravel 13.46 + Filament 5 + Livewire + DomPDF + Maatwebsite Excel + Google2FA + Pest 4 (PHP 8.4.28)
- [x] Fase 1: Fondasi tenancy (scope + policy + paksa tenant dari konteks), 9 peran, 2FA TOTP, CI.
  Syarat lulus: `TenantIsolationTest` hijau + `AuthLoginTest` (login asli) + `FilamentPanelTest`.
- [x] Fase 2: Data induk (siswa/guru/kelas/tahun ajaran/mapel/jadwal) + impor Excel per-baris + ekspor.
  Syarat: `ImportStudentsTest` — baris salah ditolak dengan baris/kolom/alasan, persetujuan PDP wajib.
- [x] Fase 3: SPP otomatis (idempoten, beasiswa/potongan, cicilan, tunggakan), VA/QRIS sandbox per sekolah,
  webhook HMAC (palsu 403, dobel sekali, nominal beda ditolak, telat diterima), kasir tunai + kuitansi, audit log.
- [x] Fase 4: Presensi satu-kelas-satu-kirim (Livewire) + WA log, nilai + rapor PDF format per sekolah (kurikulum & predikat),
  portal orang tua/siswa per relasi. Syarat: test per peran + smoke browser sungguhan (Playwright).
- [x] Fase 5: Onboarding mandiri (trial 14 hari), 3 paket, halaman langganan, bayar langganan via webhook,
  suspend tanpa hapus data, reactivate. Syarat: `SubscriptionTest` + `OnboardingTest`.
- [x] Fase 6: Audit keamanan (`docs/SECURITY.md`) — 3 bug nyata ditemukan & diperbaiki (OOM login rekursif,
  rate limiter tak terdaftar, resubmit presensi). Screenshot 360/1440 + kritik/perbaikan di `docs/ui-review/`.
  Backup terenkripsi + verifikasi restore teruji (`BackupTest`).
- [~] Fase 7: Runbook Ubuntu 24.04 + Nginx/Supervisor/pemulihan ada (`docs/deploy/RUNBOOK.md`); CI ada.
  Deploy staging/produksi **belum dijalankan** — menunggu domain, server, dan kredensial pemilik (`docs/BLOCKERS.md`).

Verifikasi terakhir: `php artisan test` hijau penuh (lihat laporan akhir sesi), `vendor/bin/pint --dirty` bersih,
demo lokal dijalankan & diuji lewat browser (landing, login orang tua/operator, portal, presensi, panel).

## Ekspansi pasca-v1 (sesi lanjutan, semua teruji)
- Batas paket ditegakkan (maks. sekolah/siswa), refund pembayaran (jurnal kompensasi), batal tagihan, akun nonaktif ditolak login.
- Dokumen siswa privat (unggah/unduh terautentikasi, hapus khusus kepsek/admin), pengumuman + siaran WhatsApp otomatis.
- Pusat ekspor: nilai, rekap presensi, tunggakan, guru, Dapodik-style multi-sheet, log audit; halaman piutang per kelompok umur + ingatkan per tagihan.
- Jadwal anti-bentrok (kelas & guru), kenaikan kelas massal dengan ambang rata-rata, rollover tahun ajaran (panel + artisan).
- Nilai Pengetahuan/Keterampilan + KKTP per mapel (Tuntas/Belum Tuntas di portal, PDF, ekspor).
- Notifikasi: email+WA bukti bayar, pengingat tagihan terjadwal anti dobel per hari, audit kejadian login/logout/gagal, retensi log audit (`audit:prune`).
- API mobile Sanctum v1 (login token, siswa/tagihan/nilai/presensi, buat pembayaran).
- Driver gateway HTTP generik per sekolah (`gateway_driver=http`, endpoint+token+secret di config terenkripsi sekolah) — tinggal isi kredensial gateway asli.
- Input nilai massal guru, rekap presensi 30 hari di halaman presensi, keterangan sakit/izin dari portal yang langsung terisi di lembar wali kelas.
- Reset kata sandi via email, ganti kata sandi & nonaktifkan 2FA sukarela di profil, PWA (manifest + service worker aset statis), hub Alat Staf, jadwal guru hari ini.
- `backup:restore` sungguhan (validasi + salinan .pre-restore sebelum menimpa).
- Kartu siswa QR (per siswa & per kelas), transkrip semua tahun ajaran, surat keterangan aktif PDF, tombol periksa status pembayaran ke gateway HTTP (fallback webhook terlewat), index performa, job CI MySQL di GitHub Actions.
