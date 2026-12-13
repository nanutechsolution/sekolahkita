<?php

namespace App\Services\Payments\Contracts;

use App\Enums\PaymentMethod;
use App\Models\Payment;
use App\Models\School;

interface PaymentGateway
{
    public function driverName(): string;

    /** Create a charge (VA/QRIS) reference for a pending payment model instance. */
    public function createCharge(School $school, Payment $payment, PaymentMethod $method): void;

    /** Verify webhook HMAC signature for the given raw payload fields. */
    public function isValidSignature(School $school, array $payload, ?string $signature): bool;

    public function sign(School $school, array $payload): string;
}
