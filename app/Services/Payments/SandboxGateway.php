<?php

namespace App\Services\Payments;

use App\Enums\PaymentMethod;
use App\Models\Payment;
use App\Models\School;
use App\Services\Payments\Contracts\PaymentGateway;

/**
 * Sandbox gateway: HMAC-signed webhooks, deterministic VA/QRIS payloads.
 * Real gateways implement the same contract per school (see DECISIONS.md #4).
 */
class SandboxGateway implements PaymentGateway
{
    public function driverName(): string
    {
        return 'sandbox';
    }

    public function secret(School $school): string
    {
        $config = $school->gateway_config ?? [];

        return (string) ($config['secret'] ?? config('services.sekolahkita_gateway.secret', ''));
    }

    public function createCharge(School $school, Payment $payment, PaymentMethod $method): void
    {
        if ($method === PaymentMethod::VirtualAccount) {
            $payment->va_number = '8808'.str_pad((string) $payment->id, 12, '0', STR_PAD_LEFT);
            $payment->qr_payload = null;
        } elseif ($method === PaymentMethod::Qris) {
            $payment->qr_payload = json_encode([
                'provider' => 'sandbox',
                'ref' => $payment->provider_ref,
                'amount' => (string) $payment->amount,
                'merchant' => $school->name,
            ]);
            $payment->va_number = null;
        }
        $payment->save();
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
