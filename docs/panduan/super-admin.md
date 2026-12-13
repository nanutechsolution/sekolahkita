# Panduan Super Admin Platform

Anda mengelola seluruh platform (semua yayasan). Masuk di `/masuk` lalu Anda diarahkan ke Panel (`/admin`).

- **Paket (Plans)**: ubah harga/batas paket tanpa deploy kode.
- **Yayasan (Foundations)**: lihat semua yayasan terdaftar.
- **Langganan Yayasan**: ubah status, suspend (kunci akses tanpa hapus data) dan aktifkan kembali.
- **Backup**: jalankan `php artisan backup:encrypted` dan uji `php artisan backup:verify <berkas>` secara berkala; jadwal harian sudah diatur di scheduler.
- **Operasional harian (server)**: `php artisan sekolahkita:sweep` menandai langganan/tagihan kedaluwarsa; `php artisan invoices:generate` membuat tagihan bulan berjalan (otomatis tanggal 1).

Jangan pernah membagikan kredensial. Akun super admin tidak terikat yayasan mana pun secara scope.
