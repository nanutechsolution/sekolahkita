# Kebijakan Privasi (Draf — tinjau ahli hukum sebelum rilis)

Versi tampil publik: halaman `/privasi` di aplikasi. Ringkasan kontrol yang benar-benar diterapkan di kode:

- Persetujuan orang tua/wali tercatat untuk setiap siswa anak (nama wali, versi, IP, waktu) dan wajib pada pembuatan siswa di panel maupun impor Excel.
- Data sekolah terisolasi per yayasan/sekolah (scope + policy, diuji otomatis).
- Berkas sensitif di disk privat; secret gateway & 2FA terenkripsi.
- 2FA wajib untuk admin yayasan, kepala sekolah, bendahara.
- Audit log untuk perubahan nilai dan transaksi uang.
- Backup terenkripsi AES-256-CBC dengan uji restore.

⚠️ Draf ini bukan nasihat hukum. UU No. 27/2022 mewajibkan penunjukan peran/DPO, perjanjian prosesor data dengan sekolah, dan mekanisme hak subjek data yang harus difinalkan bersama ahli hukum sebelum penjualan publik.
