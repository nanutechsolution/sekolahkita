# ERD — SekolahKita (Fase 0)

Satu database, tenancy logis via `foundation_id`/`school_id` di semua tabel operasional.

```
plans ──< subscriptions >── foundations ──< schools ──< academic_years
                                        │            ├─< school_classes >─ teachers (wali kelas)
                                        │            ├─< subjects
                                        │            ├─< teachers >─ users
                                        │            ├─< tuition_settings (per kelas/tingkat)
                                        │            └─< schedule_entries >─ subjects, teachers
users (role, foundation_id, school_id, 2fa) ── foundations/schools
students (school, kelas saat ini, tahun ajaran, status, wali/HP WA)
 ├─ student_guardians >─ users (orang tua)
 ├─ student_consents (persetujuan PDP orang tua, versi, IP, waktu)
 ├─ student_histories (mutasi/naik kelas/alumni)
 ├─ attendances (tanggal, status, dicatat oleh)
 ├─ grades (mapel, semester, nilai 0–100, dicatat oleh)
 └─ invoices (periode, pokok, potongan/beasiswa, dibayar, status, jatuh tempo)
     └─ payments (metode cash/va/qris, provider_ref unik, VA/QRIS payload, kuitansi)
         └─ webhook_events (event_id unik per sekolah, signature, diproses)
schools.settings (json): kop rapor, label kurikulum, ambang predikat, gateway aktif
audit_logs (aktor, aksi, auditable, lama/baru, IP) — nilai & uang wajib
notification_logs (WA: nomor, pesan, status) — driver log di sandbox
subscriptions: foundation, plan, status trial/active/past_due/suspended/cancelled,
  trial_ends_at, current_period_end
```

Aturan unik penting: `students(nisn)` per sekolah, `payments(provider,provider_ref)`,
`webhook_events(school_id,event_id)`, `invoices(school_id,student_id,periode)`,
`attendances(student_id,date)`, `grades(student_id,subject_id,academic_year_id,semester)`.
