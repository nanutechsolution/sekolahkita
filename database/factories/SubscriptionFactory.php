<?php
namespace Database\Factories;
use App\Enums\SubscriptionStatus;
use App\Models\Foundation;
use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Subscription> */
class SubscriptionFactory extends Factory
{
    public function definition(): array
    {
        return ['foundation_id' => Foundation::factory(), 'plan_id' => Plan::factory(), 'status' => SubscriptionStatus::Trial, 'trial_ends_at' => now()->addDays(14), 'current_period_end' => now()->addDays(14), 'provider_ref' => null];
    }
}
