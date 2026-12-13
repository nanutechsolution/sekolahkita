Halo,

Pengingat tagihan SPP untuk {{ $invoice->student?->name }}:

- Tagihan: {{ $invoice->number }} ({{ $invoice->period }})
- Jatuh tempo: {{ $invoice->due_date?->translatedFormat('d M Y') }}
- Sisa yang harus dibayar: Rp{{ number_format($invoice->remainingAmount(), 0, ',', '.') }}

Silakan membayar melalui portal orang tua atau di loket sekolah. Terima kasih.

SekolahKita
