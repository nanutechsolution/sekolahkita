<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8">
<style>
    body { font-family: DejaVu Sans, sans-serif; }
    .card { width: 48%; float: left; border: 2px solid #115e59; border-radius: 10px; padding: 10px 12px; margin: 0 1% 12px 0; page-break-inside: avoid; }
    .head { background: #115e59; color: #fff; margin: -10px -12px 8px; padding: 8px 12px; border-radius: 8px 8px 0 0; }
    .head h1 { font-size: 12px; margin: 0; } .head p { font-size: 9px; margin: 2px 0 0; }
    .name { font-size: 13px; font-weight: bold; }
    .meta { font-size: 10px; color: #374151; }
    .qr { width: 64px; height: 64px; float: right; }
</style></head>
<body>
@foreach ($cards as $card)
    @php $student = $card['student']; @endphp
    <div class="card">
        <div class="head"><h1>{{ $student->school?->name }}</h1><p>KARTU SISWA — {{ $student->academicYear?->name }}</p></div>
        @if ($card['qrCode'])<img class="qr" src="{{ $card['qrCode'] }}" alt="QR">@endif
        <div class="name">{{ $student->name }}</div>
        <div class="meta">NIS/NISN: {{ $student->nis }} / {{ $student->nisn }}<br>Kelas: {{ $student->schoolClass?->name }}<br>Status: {{ $student->status->label() }}</div>
        <div style="clear:both"></div>
    </div>
@endforeach
</body></html>
