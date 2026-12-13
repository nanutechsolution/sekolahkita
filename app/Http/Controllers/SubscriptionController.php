<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Foundation;
use App\Models\Plan;
use App\Models\Student;
use App\Models\Subscription;
use App\Services\Payments\PaymentService;
use App\Services\SubscriptionService;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless($user->isSuperAdmin() || $user->role === Role::FoundationAdmin, 403);

        $foundation = $user->isSuperAdmin()
            ? $user->foundation ?? Foundation::first()
            : $user->foundation;
        abort_if(! $foundation, 404, 'Yayasan tidak ditemukan untuk akun ini.');

        $plans = Plan::where('is_active', true)->orderBy('price_monthly')->get();

        $currentPlan = $foundation->subscription?->plan;
        $usage = $currentPlan ? [
            'schools' => $foundation->schools()->count(),
            'max_schools' => $currentPlan->max_schools,
            'students' => Student::withoutGlobalScopes()->where('foundation_id', $foundation->id)->count(),
            'max_students' => $currentPlan->max_students,
            'plan' => $currentPlan,
        ] : null;

        return view('langganan', [
            'foundation' => $foundation,
            'subscription' => $foundation->subscription,
            'plans' => $plans,
            'usage' => $usage,
        ]);
    }

    public function subscribe(Request $request, PaymentService $payments)
    {
        $user = $request->user();
        abort_unless($user->isSuperAdmin() || $user->role === Role::FoundationAdmin, 403);

        $data = $request->validate(['plan_id' => ['required', 'exists:plans,id']]);
        $plan = Plan::findOrFail($data['plan_id']);
        $subscription = $user->foundation->subscription
            ?? Subscription::create([
                'foundation_id' => $user->foundation_id,
                'plan_id' => $plan->id,
                'status' => 'trial',
                'trial_ends_at' => now()->addDays(14),
                'current_period_end' => now()->addDays(14),
            ]);

        if ((int) $subscription->plan_id !== (int) $plan->id) {
            $subscription->update(['plan_id' => $plan->id]);
        }

        $amount = (float) $plan->price_monthly;
        if ($amount <= 0) {
            app(SubscriptionService::class)->activate($subscription, 'FREE-'.uniqid());

            return redirect()->route('langganan')->with('success', 'Paket gratis aktif.');
        }

        $payment = $payments->createSubscriptionPayment($subscription->fresh(), $amount);

        return redirect()->route('portal.payment.show', $payment)
            ->with('success', 'Pembayaran langganan dibuat. Selesaikan via VA/QRIS berikut (sandbox): nomor VA '.$payment->va_number);
    }
}
