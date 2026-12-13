<?php

namespace App\Services\Payments;

use App\Enums\PaymentMethod;
use App\Models\Payment;
use App\Models\School;
use App\Services\Payments\Contracts\PaymentGateway;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;

/**
 * Generic HTTP payment gateway driver.
 *
 * Per-school gateway_config (encrypted at rest in schools.gateway_config):
 *   endpoint: URL charge API sekolah (gateway asli)
 *   token:    bearer token untuk endpoint tersebut
 *   secret:   rahasia HMAC untuk verifikasi webhook (format payload sama
 *             dengan sandbox: event_id.provider_ref.amount.status)
 *   provider: label provider untuk kolom payments.provider (default "http")
 *
 * Request charge: POST JSON {merchant, provider_ref, amount, method, callback_url}
 * Response diharapkan JSON: {va_number} atau {qr_payload} (+ expires_at opsional).
 * Webhook masuk kembali ke /webhooks/{slug-sekolah} dengan header X-Signature.
 */
class HttpGateway implements PaymentGateway
{
    public function driverName(): string
    {
        return 'http';
    }

    public function providerName(School $school): string
    {
        return (string) (($school->gateway_config ?? [])['provider'] ?? 'http');
    }

    public function secret(School $school): string
    {
        return (string) (($school->gateway_config ?? [])['secret'] ?? '');
    }

    public function createCharge(School $school, Payment $payment, PaymentMethod $method): void
    {
        $config = $school->gateway_config ?? [];
        $endpoint = $config['endpoint'] ?? null;
        if (! $endpoint) {
            throw new \RuntimeException("Konfigurasi gateway sekolah {$school->name} belum lengkap: 'endpoint' wajib diisi (driver http).");
        }

        $response = Http::timeout(15)
            ->withToken((string) ($config['token'] ?? ''))
            ->post($endpoint, [
                'merchant' => $school->name,
                'provider_ref' => $payment->provider_ref,
                'amount' => (string) $payment->amount,
                'method' => $method->value,
                'callback_url' => url('/webhooks/'.$school->slug),
            ]);

        if ($response->failed()) {
            throw new \RuntimeException('Gateway pembayaran menolak pembuatan tagihan: HTTP '.$response->status());
        }

        $data = $response->json();
        $payment->va_number = $data['va_number'] ?? null;
        $payment->qr_payload = $data['qr_payload'] ?? (isset($data['qr_code']) ? (string) $data['qr_code'] : null);
        if (! empty($data['expires_at'])) {
            $payment->expires_at = Carbon::parse($data['expires_at']);
        }
        $payment->save();
    }

    /** Poll the gateway status endpoint: GET {endpoint}/status?provider_ref=... (or status_endpoint). */
    public function fetchStatus(School $school, Payment $payment): array
    {
        $config = $school->gateway_config ?? [];
        $endpoint = $config['status_endpoint'] ?? rtrim((string) ($config['endpoint'] ?? ''), '/').'/status';
        if ($endpoint === '/status') {
            throw new \RuntimeException("Konfigurasi gateway sekolah {$school->name} belum lengkap: 'endpoint' wajib diisi (driver http).");
        }

        $response = Http::timeout(15)
            ->withToken((string) ($config['token'] ?? ''))
            ->get($endpoint, ['provider_ref' => $payment->provider_ref]);

        if ($response->failed()) {
            throw new \RuntimeException('Gateway tidak dapat dihubungi untuk memeriksa status pembayaran (HTTP '.$response->status().').');
        }

        return $response->json();
    }

    public function sign(School $school, array $payload): string
    {
        $base = implode('.', [
            $payload['event_id'] ?? '',
            $payload['provider_ref'] ?? '',
            isset($payload['amount']) ? (string) $payload['amount'] : '',
            $payload['status'] ?? '',
        ]);

        return hash_hmac('sha256', $base, $this->secret($school));
    }

    public function isValidSignature(School $school, array $payload, ?string $signature): bool
    {
        if ($signature === null || $signature === '' || $this->secret($school) === '') {
            return false;
        }

        return hash_equals($this->sign($school, $payload), $signature);
    }
}
