# Keputusan Arsitektur

1. **Modular monolith satu database, tenancy logis** (`foundation_id`+`school_id` + global scope + policy), bukan database-per-tenant. Alasan: onboarding sekolah baru tanpa migrasi baru, backup satu berkas, biaya operasional rendah; isolasi diuji otomatis. Konsekuensi: disiplin scope di semua query — dimitigasi `BelongsToTenant` trait + `TenantScope` + test isolasi.
2. **Tanpa paket tenancy stanclark/tenancy**: scope kustom lebih transparan dan cukup untuk dua level (yayasan→sekolah) yang domainnya spesifik.
3. **Role kustom** (kolom `role` enum + Policy per resource), bukan spatie/permission: 9 peran tetap & sederhana; policy eksplisit per model lebih mudah diaudit untuk PDP.
4. **Gateway pembayaran per sekolah** melalui antarmuka `PaymentGateway` + `SandboxGateway` (HMAC-SHA256, VA/QRIS simulasi). Kredensial gateway asli per sekolah disimpan terenkripsi (`encrypted` cast) — aktivasi produksi menunggu kredensial pemilik (aturan berhenti master prompt). Webhook: verifikasi signature, cek nominal, idempoten via unique `event_id` + `provider_ref`.
5. **WhatsApp via antarmuka + driver `log`** (`WhatsappNotifier`): antrian job menulis `notification_logs`; provider WA asli cukup implementasi driver baru tanpa ubah pemanggil (menunggu kredensial).
6. **SQLite untuk dev/test, MySQL untuk produksi** (`.env.example`): test cepat & tanpa server; skema memakai fitur portabel (FK, unique, json) agar migrasi MySQL identik. Redis hanya aktif di produksi (queue/cache) — aplikasi tidak bergantung Redis untuk fungsi inti.
7. **Filament 5 untuk panel staf** (`/admin`), portal orang tua/siswa + presensi/kasir memakai Blade+Livewire mobile-first terpisah agar ringan untuk HP orang tua & presensi di kelas.
8. **2FA TOTP** dengan `pragmarx/google2fa` (sudah dependensi Filament), secret terenkripsi di DB, recovery code ter-hash; wajib untuk admin yayasan, kepala sekolah, bendahara.
9. **Rapor PDF** dengan DomPDF; format diatur dari `schools.settings` (label kurikulum, ambang predikat A–D, kop sekolah).
10. **Harga paket adalah usulan draf** (`docs/HARGA.md`) — harga final adalah keputusan pemilik/hukum, tidak dikunci di kode.
11. Versi terverifikasi 2026-12-14 dari registry resmi: Laravel 13.46, Filament 5.12.x, Livewire 4.x (dependensi Filament), Pest 4.x, PHP 8.4.28 lokal.
12. **Jangan panggil `Auth::user()` telanjang di dalam global scope**: saat provider user me-retrieve dari sesi, scope → `Auth::user()` → retrieve lagi = rekursi tanpa akhir (OOM saat login asli; test `actingAs` tidak menangkapnya). `TenantContext::user()` kini memakai penjaga re-entransi dan kembali `null` pada panggilan bersarang. Selalu sertakan test login HTTP sungguhan (tanpa `actingAs`) untuk alur auth.
13. **Livewire komponen klasik** (`app/Livewire`) dipakai, bukan SFC: komponen single-file gagal dimuat di lingkungan Windows ini ("Class contents not found").
