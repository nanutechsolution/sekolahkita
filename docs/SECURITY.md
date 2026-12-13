# Audit Keamanan (Fase 6) — 2026-12-14

## Kontrol yang diterapkan & teruji
- **Isolasi tenant berlapis**: global scope `TenantScope` (foundation+school dari konteks auth), pembuatan data memaksa tenant dari konteks (input form tidak dipercaya), Policy per resource (`app/Policies/*`). Bukti: `TenantIsolationTest` (6).
- **PDP anak**: siswa baru wajib catatan persetujuan orang tua/wali (panel Filament + impor Excel); tanpa persetujuan ditolak. Disk berkas pribadi (`local`, bukan `public`).
- **2FA TOTP** wajib admin yayasan, kepala sekolah, bendahara: secret terenkripsi, kode pemulihan ter-hash per sesi terverifikasi. Bukti: `TwoFactorTest` (4).
- **Uang & nilai**: observer audit untuk Payment/Invoice/Grade (created/updated/deleted, nilai lama/baru, IP, aktor); webhook HMAC terverifikasi, cek nominal, idempoten (unique event+provider_ref), signature palsu 403, dobel diproses sekali, telat diterima bila cocok. Bukti: webhook/cash/grade tests.
- **Rate limit**: login 5/mnt per IP+email, onboarding 5/mnt per IP, webhook 600/mnt per IP+sekolah.
- **Sandbox tidak bisa bocor ke produksi**: tombol simulasi pembayaran dinonaktifkan di `APP_ENV=production`; webhook tanpa secret valid selalu ditolak.
- **Panel pembayaran/audit read-only** di Filament: pembayaran hanya bisa tercipta lewat kasir tunai / webhook (PaymentService), audit log tidak bisa dibuat/diubah manual.
- **Backup terenkripsi** AES-256-CBC + `backup:verify` membuktikan restore (SQLite dibuka & tabel kunci dicek). Bukti: `BackupTest`.
- **Tidak ada secret di repo**: `.env` tidak ter-commit (gitignore), rahasia gateway per sekolah disimpan sebagai cast `encrypted:array`, secret 2FA cast `encrypted`.

## Temuan kritis yang ditemukan & diperbaiki saat audit
1. **OOM saat login sungguhan** — rekursi `TenantScope ↔ Auth::user()` saat provider mengambil user dari sesi. Test lama tertutup oleh `actingAs`. Perbaikan: penjaga re-entransi di `TenantContext::user()`. Bukti regresi: `AuthLoginTest` memakai login HTTP asli. (Lihat `docs/ui-review/REVIEW.md`.)
2. **Rate limiter tidak terdaftar** — definisi `RateLimiter::for` berada setelah `return` di `bootstrap/app.php` sehingga tidak pernah jalan; endpoint webhook gagal total saat diuji HTTP. Dipindah ke `AppServiceProvider::boot()`.
3. **Resubmit presensi gagal unique** — format tanggal tersimpan (`00:00:00`) tak cocok dengan lookup string. Lookup diganti `whereDate`.

## Sisa risiko / tindak lanjut sebelum rilis publik (didokumentasikan, bukan disembunyikan)
- Gateway & WhatsApp provider asli belum terpasang (menunggu kredensial pemilik) — sandbox HMAC adalah pengganti teruji, bukan produksi.
- Uji penetrasi profesional & tinjauan hukum PDP tetap disarankan sebelum go-live berbayar.
- Belum ada pemindaian dependensi terjadwal di CI (disarankan: `composer audit` berkala; saat terakhir dijalankan Composer melaporkan tidak ada advisory pada dependensi terpasang).
- Throttle webhook memakai cache store (Redis di produksi) — pastikan Redis jalan sebelum rilis.
