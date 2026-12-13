# Backlog & Kriteria Terima (Fase 0)

| # | Fitur | Kriteria terima | Bukti |
|---|-------|-----------------|-------|
| 1 | Isolasi tenant | User sekolah A tidak bisa melihat/mengubah data sekolah B (query scope + policy), diuji otomatis | `TenantIsolationTest` |
| 2 | Peran & 2FA | Admin yayasan/kepsek/bendahara tanpa 2FA terkonfirmasi diarahkan ke setup TOTP; orang tua/siswa tidak masuk panel staf | `TwoFactorTest`, `RoleAccessTest` |
| 3 | Onboarding | Daftar yayasan → foundation+sekolah+admin+trial 14 hari+langganan, tanpa ubah kode | `OnboardingTest` |
| 4 | Data induk | CRUD siswa/guru/kelas/tahun ajaran/mapel ter-scope; siswa wajib catatan persetujuan orang tua | `MasterDataTest` |
| 5 | Impor Excel | Baris valid masuk; baris salah ditolak dengan pesan per baris (baris, kolom, alasan); tidak ada transaksi setengah jadi per baris | `ImportStudentsTest` |
| 6 | SPP otomatis | Perintah bulanan membuat 1 tagihan/siswa aktif/periode, idempoten (tidak dobel), potongan beasiswa %/nominal diterapkan | `InvoiceGenerationTest` |
| 7 | Cicilan & tunggakan | Bayar sebagian → status partial; lewat jatuh tempo → overdue; daftar tunggakan per sekolah | `InvoiceGenerationTest` |
| 8 | Pembayaran online (sandbox) | VA/QRIS dibuat per tagihan; webhook: palsu ditolak (403), dobel diproses sekali (idempoten), telat tetap dicatat & tagihan dilunasi bila nominal cocok, nominal beda ditolak | `PaymentWebhookTest` |
| 9 | Tunai di loket | Bendahara mencatat bayar tunai, nomor kuitansi unik, audit log tercipta, struk dapat dicetak | `CashPaymentTest` |
| 10 | Jadwal & presensi | Presensi satu kelas satu kali kirim; status hadir/sakit/izin/alpa/terlambat; WA ke orang tua tercatat di notification_logs | `AttendanceTest` |
| 11 | Nilai & rapor | Guru input nilai mapelnya; wali kelas lihat rekap; PDF rapor terbit dengan format sekolah (kurikulum & predikat) | `GradeReportTest` |
| 12 | Portal | Orang tua hanya melihat anaknya (tagihan, presensi, nilai); siswa hanya dirinya; lintas anak ditolak | `PortalAccessTest` |
| 13 | Kenaikan/mutasi/alumni | Naik kelas memindahkan kelas+tahun ajaran & mencatat riwayat; mutasi keluar menutup status; lulus menandai alumni | `PromotionTest` |
| 14 | SaaS | Trial lewat → akses terkunci ke halaman langganan; bayar → active; suspend super admin mengunci tanpa menghapus data; reactivate membuka lagi | `SubscriptionTest` |
| 15 | Backup | `backup:encrypted` menghasilkan berkas terenkripsi; `backup:verify` mendekripsi & memvalidasi restore | `BackupTest` |
| 16 | UI | Screenshot 360px & 1440px landing/portal/presensi/kasir, kritik + perbaikan di `docs/ui-review/` | folder ui-review |

Di luar v1 (backlog pasca-rilis): CBT, LMS, perpustakaan, aplikasi native, sinkron Dapodik.
