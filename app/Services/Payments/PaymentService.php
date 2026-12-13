<?php

namespace App\Services\Payments;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Mail\PaymentReceiptMail;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\School;
use App\Models\Subscription;
use App\Models\User;
use App\Models\WebhookEvent;
use App\Services\AuditLogger;
use App\Services\Notifications\WhatsappNotifier;
use App\Services\Payments\Contracts\PaymentGateway;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class PaymentService
{
    public function __construct(
        protected PaymentGateway $gateway,
        protected AuditLogger $audit,
    ) {}

    public function gateway(): PaymentGateway
    {
        return $this->gateway;
    }

    /** Resolve the gateway driver configured for a school (sandbox|http). */
    public function gatewayForSchool(School $school): PaymentGateway
    {
        return match ($school->gateway_driver ?? 'sandbox') {
            'http' => app(HttpGateway::class),
            default => $this->gateway,
        };
    }

    public function providerNameFor(School $school): string
    {
        $gateway = $this->gatewayForSchool($school);

        return $gateway instanceof HttpGateway
            ? $gateway->providerName($school)
            : $gateway->driverName();
    }

    /** Create a pending VA/QRIS payment for an invoice (remaining amount). */
    public function createOnlinePayment(Invoice $invoice, PaymentMethod $method, float $amount): Payment
    {
        if ($method === PaymentMethod::Cash) {
            throw new \InvalidArgumentException('Metode tunai gunakan recordCashPayment.');
        }
        $remaining = $invoice->remainingAmount();
        if ($amount <= 0 || $amount > $remaining) {
            throw new \InvalidArgumentException('Nominal harus lebih dari 0 dan tidak melebihi sisa tagihan.');
        }

        $gateway = $this->gatewayForSchool($invoice->school);

        return DB::transaction(function () use ($invoice, $method, $amount, $gateway) {
            $payment = Payment::create([
                'foundation_id' => $invoice->foundation_id,
                'school_id' => $invoice->school_id,
                'student_id' => $invoice->student_id,
                'invoice_id' => $invoice->id,
                'method' => $method,
                'status' => PaymentStatus::Pending,
                'amount' => $amount,
                'provider' => $this->providerNameFor($invoice->school),
                'provider_ref' => ($gateway instanceof HttpGateway ? 'PAY-' : 'SBX-').Str::upper(Str::random(12)),
                'expires_at' => now()->addDay(),
            ]);
            $gateway->createCharge($invoice->school, $payment, $method);

            return $payment->fresh();
        });
    }

    /** Create a pending online (VA/QRIS) payment for a SaaS subscription. */
    public function createSubscriptionPayment(Subscription $subscription, float $amount, PaymentMethod $method = PaymentMethod::VirtualAccount): Payment
    {
        return DB::transaction(function () use ($subscription, $amount, $method) {
            $payment = Payment::create([
                'foundation_id' => $subscription->foundation_id,
                // School is only used to route/sign the webhook in sandbox;
                // the payment belongs to the foundation subscription.
                'school_id' => $subscription->foundation->schools()->value('id'),
                'student_id' => null,
                'invoice_id' => null,
                'subscription_id' => $subscription->id,
                'method' => $method,
                'status' => PaymentStatus::Pending,
                'amount' => $amount,
                'provider' => $this->providerNameFor($subscription->foundation->schools()->first() ?? new School),
                'provider_ref' => 'SUB-'.Str::upper(Str::random(12)),
                'expires_at' => now()->addDay(),
            ]);
            $school = $subscription->foundation->schools()->first();
            if ($school) {
                $this->gatewayForSchool($school)->createCharge($school, $payment, $method);
            }

            return $payment->fresh();
        });
    }

    /** Record a cash payment at the school counter. Returns the paid Payment. */
    public function recordCashPayment(Invoice $invoice, float $amount, User $cashier): Payment
    {
        $payment = DB::transaction(function () use ($invoice, $amount, $cashier) {
            $locked = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            $remaining = $locked->remainingAmount();
            if ($amount <= 0 || $amount > $remaining) {
                throw new \InvalidArgumentException('Nominal tunai harus lebih dari 0 dan tidak melebihi sisa tagihan Rp'.number_format($remaining, 0, ',', '.'));
            }

            $payment = Payment::create([
                'foundation_id' => $locked->foundation_id,
                'school_id' => $locked->school_id,
                'student_id' => $locked->student_id,
                'invoice_id' => $locked->id,
                'method' => PaymentMethod::Cash,
                'status' => PaymentStatus::Paid,
                'amount' => $amount,
                'provider' => 'cash',
                'provider_ref' => 'CASH-'.Str::upper(Str::random(10)),
                'receipt_number' => $this->nextReceiptNumber($locked->school_id),
                'received_by' => $cashier->id,
                'paid_at' => now(),
            ]);

            $locked->amount_paid = (float) $locked->amount_paid + $amount;
            $locked->refreshStatus();
            $locked->save();

            $this->audit->log('payment.cash_recorded', $payment, [], [
                'amount' => $amount,
                'invoice_id' => $locked->id,
                'receipt_number' => $payment->receipt_number,
            ], $cashier);

            return $payment;
        });

        $this->notifyPaymentPaid($payment);

        return $payment;
    }

    /**
     * Process a gateway webhook. Idempotent and signature-verified.
     *
     * @return array{result: string, payment_id: int|null}
     */
    public function handleWebhook(School $school, array $payload, ?string $signature): array
    {
        return TenantContext::run($school->foundation_id, $school->id, function () use ($school, $payload, $signature) {
            $eventId = (string) ($payload['event_id'] ?? '');
            $providerRef = (string) ($payload['provider_ref'] ?? '');
            $gateway = $this->gatewayForSchool($school);
            $providerName = $this->providerNameFor($school);

            $event = WebhookEvent::firstOrCreate(
                ['school_id' => $school->id, 'provider' => $providerName, 'event_id' => $eventId],
                ['payload' => $payload, 'signature_valid' => false, 'status' => 'received']
            );

            if ($event->processed_at !== null) {
                return ['result' => 'duplicate', 'payment_id' => null];
            }

            $valid = $gateway->isValidSignature($school, $payload, $signature);
            $event->signature_valid = $valid;
            $event->payload = $payload;

            if (! $valid) {
                $event->status = 'rejected_signature';
                $event->processed_at = now();
                $event->save();

                return ['result' => 'invalid_signature', 'payment_id' => null];
            }

            $result = DB::transaction(function () use ($event, $payload, $providerRef, $providerName) {
                $payment = Payment::where('provider_ref', $providerRef)
                    ->where('provider', $providerName)
                    ->lockForUpdate()
                    ->first();

                if (! $payment) {
                    $event->status = 'payment_not_found';
                    $event->processed_at = now();
                    $event->save();

                    return ['result' => 'payment_not_found', 'payment_id' => null];
                }

                $paidAmount = isset($payload['amount']) ? (float) $payload['amount'] : 0;
                if (abs($paidAmount - (float) $payment->amount) > 0.005) {
                    $event->status = 'amount_mismatch';
                    $event->processed_at = now();
                    $event->save();

                    return ['result' => 'amount_mismatch', 'payment_id' => $payment->id];
                }

                if ($payment->status === PaymentStatus::Paid) {
                    $event->status = 'duplicate_payment';
                    $event->processed_at = now();
                    $event->save();

                    return ['result' => 'duplicate', 'payment_id' => $payment->id];
                }

                $gatewayStatus = (string) ($payload['status'] ?? 'paid');
                if ($gatewayStatus === 'failed' || $gatewayStatus === 'expired') {
                    $payment->status = $gatewayStatus === 'failed' ? PaymentStatus::Failed : PaymentStatus::Expired;
                    $payment->save();
                    $event->status = 'processed';
                    $event->processed_at = now();
                    $event->save();

                    return ['result' => $gatewayStatus, 'payment_id' => $payment->id];
                }

                // Paid — accepted even when the webhook arrives late
                // (after expires_at); the gateway is the source of truth.
                $payment->status = PaymentStatus::Paid;
                $payment->paid_at = now();
                if (! $payment->receipt_number) {
                    $payment->receipt_number = $this->nextReceiptNumber($payment->school_id);
                }
                $payment->save();

                if ($payment->invoice_id) {
                    $invoice = Invoice::whereKey($payment->invoice_id)->lockForUpdate()->first();
                    if ($invoice && $invoice->status !== InvoiceStatus::Cancelled) {
                        $invoice->amount_paid = (float) $invoice->amount_paid + (float) $payment->amount;
                        $invoice->refreshStatus();
                        $invoice->save();
                    }
                }

                if ($payment->subscription_id) {
                    $subscription = Subscription::whereKey($payment->subscription_id)->lockForUpdate()->first();
                    if ($subscription) {
                        $subscription->status = SubscriptionStatus::Active;
                        $subscription->current_period_end = now()->addMonth();
                        $subscription->save();
                    }
                }

                $this->audit->log('payment.webhook_paid', $payment, [], [
                    'amount' => (float) $payment->amount,
                    'provider_ref' => $payment->provider_ref,
                    'receipt_number' => $payment->receipt_number,
                ]);

                $event->status = 'processed';
                $event->processed_at = now();
                $event->save();

                return ['result' => 'paid', 'payment_id' => $payment->id];
            });

            if (($result['result'] ?? null) === 'paid' && ! empty($result['payment_id'])) {
                $paidPayment = Payment::withoutGlobalScopes()->find($result['payment_id']);
                if ($paidPayment) {
                    $this->notifyPaymentPaid($paidPayment);
                }
            }

            return $result;
        });
    }

    /**
     * Refund (full or partial) a paid payment via a compensating entry.
     * The original payment keeps its row; invoice/subscription are adjusted
     * and the whole movement is audit-logged.
     */
    public function refundPayment(Payment $payment, float $amount, User $actor, ?string $reason = null): Payment
    {
        return DB::transaction(function () use ($payment, $amount, $actor, $reason) {
            $locked = Payment::withoutGlobalScopes()->whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== PaymentStatus::Paid || $locked->refund_of_id !== null) {
                throw new \InvalidArgumentException('Hanya pembayaran berstatus Berhasil yang dapat direfund.');
            }

            $alreadyRefunded = abs((float) Payment::withoutGlobalScopes()
                ->where('refund_of_id', $locked->id)->where('status', PaymentStatus::Paid->value)->sum('amount'));

            if ($amount <= 0 || $amount > (float) $locked->amount - $alreadyRefunded) {
                throw new \InvalidArgumentException('Nominal refund harus lebih dari 0 dan tidak melebihi sisa yang bisa dikembalikan.');
            }

            $refund = Payment::create([
                'foundation_id' => $locked->foundation_id,
                'school_id' => $locked->school_id,
                'student_id' => $locked->student_id,
                'invoice_id' => $locked->invoice_id,
                'subscription_id' => $locked->subscription_id,
                'refund_of_id' => $locked->id,
                'method' => $locked->method,
                'status' => PaymentStatus::Paid,
                'amount' => -$amount,
                'provider' => 'refund',
                'provider_ref' => 'REF-'.Str::upper(Str::random(12)),
                'received_by' => $actor->id,
                'paid_at' => now(),
            ]);

            if ($locked->invoice_id) {
                $invoice = Invoice::whereKey($locked->invoice_id)->lockForUpdate()->first();
                if ($invoice && $invoice->status !== InvoiceStatus::Cancelled) {
                    $invoice->amount_paid = max(0, (float) $invoice->amount_paid - $amount);
                    $invoice->refreshStatus();
                    $invoice->save();
                }
            }

            if ($locked->subscription_id) {
                $fullyRefunded = abs($alreadyRefunded + $amount - (float) $locked->amount) < 0.005;
                if ($fullyRefunded) {
                    Subscription::whereKey($locked->subscription_id)
                        ->update(['status' => SubscriptionStatus::PastDue]);
                }
            }

            $this->audit->log('payment.refunded', $refund, [], [
                'amount' => -$amount,
                'refund_of_id' => $locked->id,
                'reason' => $reason,
            ], $actor);

            return $refund;
        });
    }

    /**
     * Poll the school's HTTP gateway for the latest status (fallback when a
     * webhook was missed). Applies the result through the same verified,
     * idempotent webhook path using an internally signed payload.
     */
    public function refreshPaymentStatus(Payment $payment): array
    {
        $school = $payment->school ?? School::find($payment->school_id);
        if (! $school) {
            throw new \RuntimeException('Sekolah untuk pembayaran ini tidak ditemukan.');
        }

        $gateway = $this->gatewayForSchool($school);
        if (! $gateway instanceof HttpGateway) {
            throw new \RuntimeException('Pemeriksaan status hanya tersedia untuk gateway HTTP. Pada sandbox, status berubah melalui simulasi/webhook.');
        }

        $status = $gateway->fetchStatus($school, $payment);
        $gatewayStatus = (string) ($status['status'] ?? 'pending');
        if (! in_array($gatewayStatus, ['paid', 'failed', 'expired'], true)) {
            return ['result' => 'pending', 'payment_id' => $payment->id];
        }

        $payload = [
            'event_id' => 'poll-'.$payment->provider_ref.'-'.now()->timestamp,
            'provider_ref' => $payment->provider_ref,
            'amount' => (string) ($status['amount'] ?? $payment->amount),
            'status' => $gatewayStatus,
        ];

        return $this->handleWebhook($school, $payload, $gateway->sign($school, $payload));
    }

    /** Email + WhatsApp the guardian after a successful SPP payment. Never fails the payment. */
    protected function notifyPaymentPaid(Payment $payment): void
    {
        if ($payment->refund_of_id !== null || ! $payment->student_id || (float) $payment->amount <= 0) {
            return;
        }

        try {
            $student = $payment->student;
            if (! $student) {
                return;
            }

            $payment->loadMissing(['invoice', 'student.guardians']);
            foreach ($student->guardians as $guardian) {
                if ($guardian->email) {
                    Mail::to($guardian->email)
                        ->send(new PaymentReceiptMail($payment));
                }
            }

            if ($student->parent_phone) {
                app(WhatsappNotifier::class)->send(
                    $student->parent_phone,
                    "Pembayaran SPP {$student->name} sebesar Rp".number_format((float) $payment->amount, 0, ',', '.')
                    ." telah diterima. Kuitansi: {$payment->receipt_number}. Terima kasih.",
                    $student,
                    $payment
                );
            }
        } catch (\Throwable $e) {
            Log::warning('Notifikasi pembayaran gagal: '.$e->getMessage());
        }
    }

    protected function nextReceiptNumber(?int $schoolId): string
    {
        $count = Payment::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->whereNotNull('receipt_number')
            ->count() + 1;

        return 'KWT-'.now()->format('Ymd').'-'.str_pad((string) $count, 6, '0', STR_PAD_LEFT);
    }
}
