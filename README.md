# SekolahKita — SaaS Manajemen Sekolah

Sistem manajemen sekolah (SD, SMP, SMA/SMK) untuk yayasan multi-sekolah dan sekolah swasta: SPP & pembayaran online (VA/QRIS + tunai, refund, kuitansi), data induk & impor Excel (siswa & guru), presensi + notifikasi WhatsApp (termasuk keterangan izin dari portal), nilai massa & rapor PDF per kelas, jadwal anti-bentrok, pengumuman, dokumen siswa privat, ekspor Dapodik-style, portal orang tua/siswa + API mobile, dan langganan SaaS (trial → bayar → suspend tanpa hapus data, kuota paket ditegakkan).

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
Test memakai SQLite in-memory. Cakupan: isolasi tenant, login asli, 2FA & reset kata sandi, onboarding, impor Excel siswa/guru, generate SPP & tunggakan, webhook (valid/dobel/palsu/nominal beda/telat) sandbox & gateway HTTP, kasir tunai + refund + kuitansi + rekonsiliasi harian, presensi + keterangan portal + WA, mutasi/alumni/promosi massal/rollover, jadwal anti-bentrok, nilai (termasuk Pengetahuan/Keterampilan & KKTP) / rapor per siswa & per kelas, dokumen privat, pengumuman + siaran WA, ekspor (nilai/presensi/tunggakan/Dapodik/audit), piutang & pengingat, portal & API per peran, langganan trial/suspend/bayar/kuota, backup terenkripsi + verifikasi + restore, panel Filament (termasuk buat siswa wajib persetujuan PDP).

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

Inti v1 + ekspansi selesai & teruji otomatis di lingkungan lokal/sandbox. Yang menunggu pemilik (lihat `docs/BLOCKERS.md`): kredensial gateway pembayaran asli per sekolah (driver HTTP generik sudah tersedia — tinggal isi endpoint/token/secret per sekolah), kredensial WhatsApp, domain/server produksi, harga final, dan tinjauan hukum.
