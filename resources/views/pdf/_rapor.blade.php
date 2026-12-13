<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #1f2937; font-size: 12px; }
        .kop { text-align: center; border-bottom: 3px double #115e59; padding-bottom: 10px; margin-bottom: 16px; }
        .kop h1 { margin: 0; font-size: 20px; color: #115e59; }
        .kop p { margin: 2px 0; color: #4b5563; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #d1d5db; padding: 6px 8px; }
        th { background: #f0fdfa; text-align: left; }
        .meta { margin-bottom: 14px; }
        .meta td { border: none; padding: 2px 4px; }
        .sign { margin-top: 40px; width: 45%; float: right; text-align: center; }
    </style>
</head>
<body>
    <div class="kop">
        <h1>{{ $school?->name ?? 'Sekolah' }}</h1>
        <p>{{ $student->schoolClass?->name }} · Tahun Ajaran {{ $student->academicYear?->name }} · {{ $school?->reportSetting('curriculum_label', 'Kurikulum Merdeka') }}</p>
        <p>LAPORAN HASIL BELAJAR — SEMESTER {{ $semester }}</p>
    </div>

    <table class="meta">
        <tr><td style="width:140px">Nama Siswa</td><td>: {{ $student->name }}</td></tr>
        <tr><td>NIS / NISN</td><td>: {{ $student->nis }} / {{ $student->nisn }}</td></tr>
        <tr><td>Wali Kelas</td><td>: {{ $student->schoolClass?->homeroomTeacher?->name ?? '-' }}</td></tr>
    </table>

    @php $hasSplitScores = $grades->contains(fn ($g) => $g->knowledge_score !== null || $g->skill_score !== null); @endphp
    <table>
        <thead><tr><th>No</th><th>Mata Pelajaran</th>@if ($hasSplitScores)<th>Pengetahuan</th><th>Keterampilan</th>@endif<th>Nilai Akhir</th><th>Predikat</th><th>Ketuntasan</th><th>Catatan</th></tr></thead>
        <tbody>
            @forelse ($grades as $i => $grade)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $grade->subject?->name }}</td>
                    @if ($hasSplitScores)
                        <td>{{ $grade->knowledge_score !== null ? rtrim(rtrim(number_format($grade->knowledge_score, 2, '.', ''), '0'), '.') : '-' }}</td>
                        <td>{{ $grade->skill_score !== null ? rtrim(rtrim(number_format($grade->skill_score, 2, '.', ''), '0'), '.') : '-' }}</td>
                    @endif
                    <td>{{ rtrim(rtrim(number_format($grade->score, 2, '.', ''), '0'), '.') }}</td>
                    <td>{{ $grade->predicate() }}</td>
                    <td>{{ $grade->completionLabel() }}</td>
                    <td>{{ $grade->notes }}</td>
                </tr>
            @empty
                <tr><td colspan="5">Belum ada nilai pada semester ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p style="margin-top:14px">Rata-rata kelas/perolehan: <strong>{{ $average }}</strong></p>

    <div class="sign">
        <p>Wali Kelas</p>
        <p style="margin-top:56px">({{ $student->schoolClass?->homeroomTeacher?->name ?? '........................' }})</p>
    </div>
</body>
</html>
