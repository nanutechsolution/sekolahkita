<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\Foundation;
use App\Models\Plan;
use App\Models\School;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OnboardingService
{
    public function __construct(protected SubscriptionService $subscriptions) {}

    /**
     * Self-serve onboarding: foundation + first school + foundation admin +
     * first academic year + trial subscription. No code change needed.
     *
     * @param  array{foundation_name: string, school_name: string, level: string, admin_name: string, admin_email: string, admin_password: string, plan_slug?: string}  $data
     */
    public function register(array $data): Foundation
    {
        return DB::transaction(function () use ($data) {
            $foundation = Foundation::create([
                'name' => $data['foundation_name'],
                'slug' => $this->uniqueSlug(Str::slug($data['foundation_name']), 'foundations'),
                'email' => $data['admin_email'],
            ]);

            $school = School::create([
                'foundation_id' => $foundation->id,
                'name' => $data['school_name'],
                'slug' => $this->uniqueSlug(Str::slug($data['school_name']), 'schools'),
                'level' => $data['level'] ?? 'sd',
                'email' => $data['admin_email'],
                'settings' => [
                    'report' => [
                        'curriculum_label' => 'Kurikulum Merdeka',
                        'predicate_thresholds' => ['A' => 90, 'B' => 80, 'C' => 70],
                    ],
                ],
                'gateway_driver' => 'sandbox',
            ]);

            $admin = User::create([
                'name' => $data['admin_name'],
                'email' => $data['admin_email'],
                'password' => $data['admin_password'],
                'role' => Role::FoundationAdmin,
                'foundation_id' => $foundation->id,
                'school_id' => null,
            ]);

            $yearStart = now()->month >= 7 ? now()->year : now()->year - 1;
            AcademicYear::create([
                'foundation_id' => $foundation->id,
                'school_id' => $school->id,
                'name' => $yearStart.'/'.($yearStart + 1),
                'starts_at' => Carbon::create($yearStart, 7, 1)->toDateString(),
                'ends_at' => Carbon::create($yearStart + 1, 6, 30)->toDateString(),
                'is_active' => true,
            ]);

            $plan = Plan::where('slug', $data['plan_slug'] ?? 'pro')
                ->where('is_active', true)
                ->first() ?? Plan::where('is_active', true)->orderBy('price_monthly')->first();

            if ($plan) {
                $this->subscriptions->startTrial($foundation, $plan, 14);
            }

            // Keep the creating admin outside any tenant scope side-effects:
            // TenantContext has no authenticated user here, so nothing to fix.
            return $foundation->fresh(['schools', 'subscription.plan']);
        });
    }

    protected function uniqueSlug(string $base, string $table): string
    {
        $slug = $base ?: 'yayasan';
        $original = $slug;
        $i = 1;
        while (DB::table($table)->where('slug', $slug)->exists()) {
            $i++;
            $slug = $original.'-'.$i;
        }

        return $slug;
    }
}
