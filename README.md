# SekolahKita — SaaS Manajemen Sekolah

Sistem manajemen sekolah (SD, SMP, SMA/SMK) untuk yayasan multi-sekolah dan sekolah swasta: SPP & pembayaran online (VA/QRIS + tunai), data induk & impor Excel, presensi + notifikasi WhatsApp, nilai & rapor PDF, portal orang tua/siswa, dan langganan SaaS (trial → bayar → suspend tanpa hapus data).

Stack: PHP 8.4 · Laravel 13 · Filament 5 · Livewire · Tailwind CSS 4 · MySQL (produksi) / SQLite (lokal & test) · Redis (produksi) · Pest 4.

## Menjalankan lokal (demo fiktif)

```bash
composer install
cp .env.example .env
php artisan key:generate
# lokal: DB_CONNECTION=sqlite pada .env (default template produksi memakai mysql)
php artisan migrate:fresh --seed
php artisan db:seed --class=DemoSeeder     # data demo, JANGAN di production
npm install && npm run build
php artisan serve
```

Lalu buka `http://localhost:8000`:

- Landing & daftar (trial yayasan): `/` · `/daftar`
- Masuk: `/masuk` — demo: `operator@demo.sekolahkita.id` / `password` (staf),
  `ortu@demo.sekolahkita.id` / `password` (orang tua), `siswa@demo.sekolahkita.id` / `password`.
  Bendahara/kepsek demo wajib setup 2FA pada login pertama (`/profil/keamanan`).
- Panel staf: `/admin` · Presensi: `/staf/presensi` · Kasir: `/staf/kasir` · Impor Excel: `/staf/impor`
- Portal: `/portal` (tagihan, nilai, presensi, rapor PDF)

## Test

```bash
php artisan test
```
Test memakai SQLite in-memory. Cakupan: isolasi tenant, login asli, 2FA, onboarding, impor Excel, generate SPP & tunggakan, webhook (valid/dobel/palsu/nominal beda/telat), kasir tunai + kuitansi, presensi + WA log, mutasi/alumni, nilai/rapor PDF, portal per peran, langganan trial/suspend/bayar, backup terenkripsi + verifikasi restore, panel Filament (termasuk buat siswa wajib persetujuan PDP).

## Perintah operasional

```bash
php artisan invoices:generate            # tagihan SPP bulan ini (semua sekolah, idempoten)
php artisan sekolahkita:sweep            # langganan kedaluwarsa + tagihan tunggakan (harian terjadwal)
php artisan backup:encrypted             # backup DB terenkripsi (harian 02:00 terjadwal)
php artisan backup:verify <berkas.enc>   # uji restore
```

## Dokumentasi

- Produk & rencana: `docs/PRD.md`, `docs/ERD.md`, `docs/BACKLOG.md`, `docs/DECISIONS.md`, `docs/PROGRESS.md`
- Keamanan: `docs/SECURITY.md` · UI review: `docs/ui-review/REVIEW.md`
- Panduan per peran: `docs/panduan/` · Harga usulan: `docs/HARGA.md` · Proposal: `docs/PROPOSAL-YAYASAN.md`
- Hukum (draf): `docs/legal/` — wajib tinjauan ahli hukum sebelum rilis publik
- Deploy Ubuntu 24.04: `docs/deploy/RUNBOOK.md` (+ contoh Nginx & Supervisor)

## Status jujur

Inti v1 selesai & teruji otomatis di lingkungan lokal/sandbox. Yang menunggu pemilik (lihat `docs/BLOCKERS.md`): kredensial gateway pembayaran asli per sekolah, kredensial WhatsApp, domain/server produksi, harga final, dan tinjauan hukum. Kode dirancang agar ketiganya tinggal dicolokkan (gateway sandbox HMAC, driver WhatsApp log) tanpa mengubah fitur.
