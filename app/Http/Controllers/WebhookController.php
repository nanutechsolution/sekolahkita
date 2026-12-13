<?php

namespace App\Http\Controllers;

use App\Models\School;
use App\Services\Payments\PaymentService;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    public function __invoke(Request $request, School $school, PaymentService $payments)
    {
        $payload = $request->json()->all();
        $signature = $request->header('X-Signature') ?? $payload['signature'] ?? null;

        $request->validate([
            'event_id' => ['required', 'string'],
            'provider_ref' => ['required', 'string'],
            'amount' => ['required', 'numeric'],
            'status' => ['required', 'in:paid,failed,expired'],
        ]);

        $result = $payments->handleWebhook($school, $payload, $signature);

        return match ($result['result']) {
            'invalid_signature' => response()->json(['message' => 'Signature tidak valid.'], 403),
            'payment_not_found' => response()->json(['message' => 'Pembayaran tidak ditemukan.'], 404),
            'amount_mismatch' => response()->json(['message' => 'Nominal tidak cocok dengan tagihan.'], 422),
            default => response()->json(['message' => 'Webhook diproses: '.$result['result'], 'payment_id' => $result['payment_id']]),
        };
    }
}
