<?php

namespace App\Services;

use App\Enums\SubscriptionStatus;
use App\Models\Foundation;
use App\Models\Plan;
use App\Models\Subscription;

class SubscriptionService
{
    public function startTrial(Foundation $foundation, Plan $plan, int $trialDays = 14): Subscription
    {
        return Subscription::create([
            'foundation_id' => $foundation->id,
            'plan_id' => $plan->id,
            'status' => SubscriptionStatus::Trial,
            'trial_ends_at' => now()->addDays($trialDays),
            'current_period_end' => now()->addDays($trialDays),
        ]);
    }

    public function activate(Subscription $subscription, string $providerRef): Subscription
    {
        $subscription->update([
            'status' => SubscriptionStatus::Active,
            'provider_ref' => $providerRef,
            'current_period_end' => now()->addMonth(),
            'trial_ends_at' => null,
        ]);

        return $subscription->fresh();
    }

    /** Suspend without deleting any school data. */
    public function suspend(Foundation $foundation): void
    {
        $subscription = $foundation->subscription;
        $subscription?->update(['status' => SubscriptionStatus::Suspended]);
    }

    public function reactivate(Foundation $foundation): void
    {
        $subscription = $foundation->subscription;
        if ($subscription && $subscription->status === SubscriptionStatus::Suspended) {
            $subscription->update([
                'status' => SubscriptionStatus::Trial,
                'trial_ends_at' => now()->addDays(7),
                'current_period_end' => now()->addDays(7),
            ]);
        }
    }

    public function foundationIsUsable(Foundation $foundation): bool
    {
        $subscription = $foundation->subscription;

        return $subscription !== null && $subscription->isUsableNow();
    }

    /** Expire trials/periods. Returns number of subscriptions changed. */
    public function sweepExpired(): int
    {
        $changed = 0;
        Subscription::where('status', SubscriptionStatus::Trial->value)
            ->whereNotNull('trial_ends_at')->where('trial_ends_at', '<', now())
            ->chunkById(200, function ($rows) use (&$changed) {
                foreach ($rows as $row) {
                    $row->update(['status' => SubscriptionStatus::PastDue]);
                    $changed++;
                }
            });

        Subscription::where('status', SubscriptionStatus::Active->value)
            ->whereNotNull('current_period_end')->where('current_period_end', '<', now())
            ->chunkById(200, function ($rows) use (&$changed) {
                foreach ($rows as $row) {
                    $row->update(['status' => SubscriptionStatus::PastDue]);
                    $changed++;
                }
            });

        return $changed;
    }
}
