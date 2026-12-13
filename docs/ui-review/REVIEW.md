# UI Review — screenshot & kritik mandiri

Tanggal: 2026-12-14. Alat: Playwright (Chromium), sesi browser sungguhan dengan akun demo.

| Berkas | Halaman | Lebar |
|--------|---------|-------|
| `landing-1440.png`, `landing-360.png` | Landing tamu | 1440 / 360 |
| `portal-1440.png`, `portal-360.png` | Portal orang tua (Andi Pratama) | 1440 / 360 |
| `presensi-1440.png`, `presensi-360.png` | Presensi staf (VII-A) | 1440 / 360 |
| `admin-1440.png` | Panel Filament dasbor operator | 1440 |

## Temuan & perbaikan yang sudah dilakukan

1. **BUG KRITIS login sungguhan (500/OOM)** — bukan soal visual: test `actingAs` lulus, tetapi login lewat form asli menghabiskan memori. Akar: `TenantScope` → `TenantContext::user()` → `Auth::user()` rekursif saat provider user me-retrieve sesi. Diperbaiki dengan penjaga re-entransi di `TenantContext::user()`; ditambah `AuthLoginTest` (login HTTP sungguhan) agar tidak kambuh.
2. **Tanggal dobel di presensi** — kartu filter (Kelas+Tanggal) dan komponen Livewire sama-sama menampilkan input tanggal. Dihapus dari komponen; tanggal cukup dari kartu filter, halaman dimuat ulang saat ganti kelas/tanggal. Screenshot ulang `presensi-360.png` bersih.
3. **Link Kasir tampil untuk operator** — halaman kasir memang khusus bendahara/kepsek/admin yayasan (403 untuk operator), tetapi linknya tampil di header semua staf. Link kini hanya tampil untuk peran yang berhak (desktop + mobile nav).
4. **Badge status portal 360px** ("Belum Bayar") membungkus dua baris — masih terbaca jelas, diterima.
5. **Format tanggal input browser** (12/13/2026) mengikuti locale browser pengguna, bukan aplikasi — perilaku standar `<input type="date">`; di browser berbahasa Indonesia tampil sebagai tanggal lokal.
6. Landing 360px: tombol CTA bertumpuk rapi, kartu fitur di bawah lipatan; panel Filament menampilkan grup Bahasa Indonesia (Akademik & Siswa, Keuangan, Yayasan & Langganan, Sistem) dan widget statistik sesuai tenant.

## Yang belum dikerjakan di review ini
- Halaman kasir tidak di-screenshot sebagai bendahara karena bendahara demo wajib 2FA (alur setup TOTP); halaman kasir teruji otomatis (`CashPaymentTest`) termasuk pencatatan tunai via HTTP sebagai bendahara dengan 2FA aktif.
- Uji beban/performa jaringan lambat belum dilakukan (Fase 6: aset lokal, tanpa CDN gambar; CSS build ±44KB).
