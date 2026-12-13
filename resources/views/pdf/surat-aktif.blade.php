<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8">
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 13px; line-height: 1.7; color: #1f2937; }
    .kop { text-align: center; border-bottom: 3px double #115e59; padding-bottom: 10px; margin-bottom: 20px; }
    .kop h1 { margin: 0; font-size: 20px; color: #115e59; }
    .kop p { margin: 2px 0; color: #4b5563; font-size: 11px; }
    .title { text-align: center; font-weight: bold; text-decoration: underline; margin: 24px 0 4px; }
    .number { text-align: center; margin-bottom: 24px; }
    table.biodata { margin: 12px 0 12px 24px; }
    table.biodata td { padding: 2px 6px; }
    .sign { margin-top: 56px; width: 45%; float: right; text-align: center; }
</style></head>
<body>
<div class="kop">
    <h1>{{ $school->name }}</h1>
    <p>{{ $school->address ?? '' }} · {{ $school->email ?? '' }} · {{ $school->phone ?? '' }}</p>
</div>

<p class="title">SURAT KETERANGAN AKTIF</p>
<p class="number">Nomor: {{ $letterNumber }}</p>

<p>Yang bertanda tangan di bawah ini, Kepala {{ $school->name }}, menerangkan bahwa:</p>

<table class="biodata">
    <tr><td>Nama</td><td>:</td><td><strong>{{ $student->name }}</strong></td></tr>
    <tr><td>NIS / NISN</td><td>:</td><td>{{ $student->nis }} / {{ $student->nisn }}</td></tr>
    <tr><td>Tempat, Tanggal Lahir</td><td>:</td><td>{{ $student->birth_place }}, {{ $student->birth_date?->translatedFormat('d M Y') }}</td></tr>
    <tr><td>Kelas</td><td>:</td><td>{{ $student->schoolClass?->name ?? '-' }} (Tahun Ajaran {{ $student->academicYear?->name }})</td></tr>
    <tr><td>Status</td><td>:</td><td>Siswa aktif</td></tr>
</table>

<p>Adalah benar siswa aktif pada sekolah kami dan surat ini dipergunakan untuk keperluan {{ $purpose }}.</p>
<p>Demikian surat keterangan ini dibuat untuk dapat dipergunakan sebagaimana mestinya.</p>

<div class="sign">
    <p>{{ $school->name }}, {{ now()->translatedFormat('d F Y') }}</p>
    <p>Kepala Sekolah</p>
    <p style="margin-top:64px">( {{ $principalName }} )</p>
</div>
</body></html>
