# PRD — SekolahKita (Fase 0)

## Produk
SaaS manajemen sekolah (SD, SMP, SMA/SMK) untuk yayasan dengan banyak sekolah dan sekolah swasta mandiri. Modular monolith: PHP 8.4, Laravel 13, Filament 5, Livewire, Tailwind CSS 4, MySQL (prod) / SQLite (dev+test), Redis (prod), Pest 4.

## Tenancy
Foundation (yayasan) adalah tenant billing tertinggi; School adalah tenant operasional. Semua data sekolah terikat `foundation_id` + `school_id`, ter-scope otomatis (global scope) dan ter-policy. Super admin platform tanpa scope.

## Peran
Super admin, admin yayasan, kepala sekolah, operator, guru, wali kelas, bendahara, orang tua, siswa. Setiap peran punya kriteria terima di `docs/BACKLOG.md`.

## Fitur v1 (prioritas)
1. SPP & pembayaran online: tagihan bulanan otomatis, beasiswa/potongan, cicilan, tunggakan, VA/QRIS via gateway per sekolah (abstraksi `PaymentGateway`, sandbox ditest, kredensial asli = keputusan pemilik), webhook terverifikasi HMAC + idempoten, bayar tunai di loket, kuitansi bernomor.
2. Data induk: siswa, guru, kelas, tahun ajaran, mata pelajaran, impor Excel dengan laporan error per baris, ekspor Excel.
3. Kenaikan kelas, mutasi/pindah, alumni (riwayat tersimpan).
4. Jadwal pelajaran + presensi kelas (satu layar, kirim sekali) + notifikasi WhatsApp ke orang tua (driver `log` di sandbox; provider asli butuh kredensial).
5. Nilai per mapel/semester + rapor PDF, format diatur per sekolah (label kurikulum, ambang predikat, kop).
6. Portal orang tua & siswa: tagihan, status bayar, presensi anak, nilai/rapor (sesuai relasi).
7. SaaS: onboarding mandiri (trial 14 hari), paket 3 tier, langganan, suspend = kunci akses tanpa hapus data.

Di luar v1: CBT, LMS, perpustakaan, aplikasi native, sinkron Dapodik (sediakan ekspor Excel).

## Non-fungsional
- UU PDP 27/2022: persetujuan orang tua tercatat untuk data anak, berkas privat (disk `local`), audit log perubahan nilai & uang, 2FA (TOTP) wajib admin yayasan/kepala sekolah/bendahara, rate limiting login/onboarding/webhook, backup terenkripsi + uji restore.
- UI mobile-first (360px), ringan, bahasa sederhana. Presensi satu kelas: satu form kirim-sekali.
- Target rilis: Ubuntu 24.04 LTS (Nginx, PHP-FPM, MySQL, Redis, Supervisor, SSL) — runbook di `docs/deploy/`.

## Syarat lulus per fase
Lihat tabel di master prompt; diwujudkan sebagai test otomatis Pest (isolasi, webhook ganda/palsu/telat, impor salah, E2E peran, trial/bayar/suspend, backup restore).
