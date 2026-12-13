# Blockers (menunggu pemilik — aturan berhenti master prompt)

Bagian lain tetap dikerjakan dengan sandbox/mock. Tidak ada yang di-deploy atau diaktifkan sungguhan.

1. **Kredensial payment gateway asli per sekolah** (mis. Xendit/Midtrans/dll): dibutuhkan untuk mode produksi. Tersedia dua driver: `SandboxGateway` HMAC (default/demo) dan `HttpGateway` generik (`gateway_driver=http`, isi `endpoint/token/secret/provider` pada konfigurasi gateway sekolah — terenkripsi). Endpoint webhook menolak payload tanpa signature valid apa pun environment-nya. Tinggal isi endpoint+token gateway nyata per sekolah dan uji di staging.
2. **Kredensial WhatsApp provider** (WABA/360dialog/dll): driver `log` mencatat pesan ke `notification_logs` + laravel log.
3. **Domain, server Ubuntu 24.04, SSL**: runbook + skrip siap di `docs/deploy/`; audit server & deploy menunggu akses.
4. **Harga final & keputusan hukum** atas draf kebijakan privasi/syarat layanan: draf di `docs/legal/` adalah usulan, wajib tinjauan ahli hukum sebelum rilis publik.
5. **Redis lokal tidak terpasang**: queue/cache produksi memakai Redis sesuai `.env.example`; lokal memakai sync/database — fungsi inti tidak bergantung Redis.

Gagal berulang: `composer require` via PowerShell menelan karakter `^` (constraint berubah jadi exact). Diatasi dengan mengedit `composer.json` langsung lalu `composer update`. Dicatat 2026-12-14.
