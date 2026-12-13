<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8">
<style>
    body { font-family: DejaVu Sans, sans-serif; }
    .card { width: 340px; border: 2px solid #115e59; border-radius: 12px; padding: 14px 16px; page-break-inside: avoid; }
    .head { background: #115e59; color: #fff; margin: -14px -16px 10px; padding: 10px 16px; border-radius: 10px 10px 0 0; }
    .head h1 { font-size: 15px; margin: 0; }
    .head p { font-size: 10px; margin: 2px 0 0; }
    table { width: 100%; font-size: 11px; border-collapse: collapse; }
    td { padding: 2px 0; vertical-align: top; }
    .qr { width: 84px; height: 84px; }
</style></head>
<body>
<div class="card">
    <div class="head">
        <h1>{{ $student->school?->name ?? 'Sekolah' }}</h1>
        <p>KARTU SISWA — {{ $student->academicYear?->name }}</p>
    </div>
    <table>
        <tr>
            <td style="width:118px">
                @if ($qrCode)<img class="qr" src="{{ $qrCode }}" alt="QR siswa">@endif
                <div style="font-size:8px;color:#6b7280">Pindai untuk verifikasi</div>
            </td>
            <td>
                <div style="font-size:15px;font-weight:bold">{{ $student->name }}</div>
                <table>
                    <tr><td style="width:52px;color:#6b7280">NIS/NISN</td><td>: {{ $student->nis }} / {{ $student->nisn }}</td></tr>
                    <tr><td style="color:#6b7280">Kelas</td><td>: {{ $student->schoolClass?->name ?? '-' }}</td></tr>
                    <tr><td style="color:#6b7280">Ttl</td><td>: {{ $student->birth_place }}, {{ $student->birth_date?->translatedFormat('d M Y') }}</td></tr>
                    <tr><td style="color:#6b7280">Status</td><td>: {{ $student->status->label() }}</td></tr>
                </table>
            </td>
        </tr>
    </table>
</div>
</body></html>
