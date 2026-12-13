<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8">
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1f2937; }
    .kop { text-align: center; border-bottom: 3px double #115e59; padding-bottom: 10px; margin-bottom: 14px; }
    .kop h1 { margin: 0; font-size: 19px; color: #115e59; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
    th, td { border: 1px solid #d1d5db; padding: 5px 7px; }
    th { background: #f0fdfa; text-align: left; }
    h2 { font-size: 13px; margin: 14px 0 6px; color: #115e59; }
</style></head>
<body>
<div class="kop">
    <h1>{{ $school?->name ?? 'Sekolah' }}</h1>
    <p>TRANSKRIP NILAI — {{ $student->name }} (NISN {{ $student->nisn }})</p>
</div>
@forelse ($groups as $group)
    <h2>Tahun Ajaran {{ $group['year'] }} — Semester {{ $group['semester'] }} (rata-rata {{ $group['average'] }})</h2>
    <table>
        <thead><tr><th>Mata Pelajaran</th><th>Nilai</th><th>Predikat</th><th>Ketuntasan</th></tr></thead>
        <tbody>
            @foreach ($group['grades'] as $grade)
                <tr><td>{{ $grade->subject?->name }}</td><td>{{ rtrim(rtrim(number_format($grade->score, 2, '.', ''), '0'), '.') }}</td><td>{{ $grade->predicate() }}</td><td>{{ $grade->completionLabel() }}</td></tr>
            @endforeach
        </tbody>
    </table>
@empty
    <p>Belum ada nilai tercatat.</p>
@endforelse
</body></html>
