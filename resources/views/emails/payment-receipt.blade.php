Halo,

Pembayaran berikut telah kami terima:

- Siswa: {{ $payment->student?->name }}
- Tagihan: {{ $payment->invoice?->number ?? '-' }} ({{ $payment->invoice?->period }})
- Metode: {{ $payment->method->label() }}
- Jumlah: Rp{{ number_format($payment->amount, 0, ',', '.') }}
- Nomor kuitansi: {{ $payment->receipt_number ?? '-' }}
- Tanggal: {{ ($payment->paid_at ?? now())->translatedFormat('d M Y H:i') }}

Terima kasih.
SekolahKita
