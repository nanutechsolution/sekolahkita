# Panduan Admin Yayasan

1. **Login** di `/masuk`. Pertama kali Anda wajib mengaktifkan **2FA**: buka `/profil/keamanan`, pindai QR dengan aplikasi authenticator, masukkan kode 6 digit. Simpan kode pemulihan di tempat aman.
2. **Tambah sekolah**: Panel → Sekolah → Buat. Slug harus unik (huruf kecil, tanpa spasi).
3. **Pengguna**: Panel → Pengguna → Buat akun kepala sekolah/operator/bendahara per sekolah (pilih Yayasan = yayasan Anda, Sekolah = sekolah tujuan, Peran sesuai).
4. **Langganan**: halaman `/langganan` untuk memperpanjang paket. Bila akses terkunci, halaman ini tetap bisa dibuka; data yayasan tidak terhapus.
5. Anda melihat data **semua sekolah dalam yayasan Anda**, dan tidak bisa melihat yayasan lain.

Catatan gateway: tiap sekolah memakai akun gateway sendiri. Rahasia gateway disimpan terenkripsi pada data sekolah (field Konfigurasi gateway, format JSON) — hanya isi bersama bendahara sekolah masing-masing.
