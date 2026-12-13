<?php

namespace App\Providers;

use App\Models\Grade;
use App\Models\Invoice;
use App\Models\Payment;
use App\Observers\AuditObserver;
use App\Services\Payments\Contracts\PaymentGateway;
use App\Services\Payments\SandboxGateway;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PaymentGateway::class, SandboxGateway::class);
    }

    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip().'|'.(string) $request->input('email', ''));
        });
        RateLimiter::for('onboarding', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });
        RateLimiter::for('webhook', function (Request $request) {
            return Limit::perMinute(600)->by($request->ip().'|'.(string) ($request->route('school') ?? ''));
        });

        // Plan quota enforcement for tenant-context writes.
        $planLimits = new \App\Observers\PlanLimitObserver;
        \App\Models\School::creating(fn ($m) => $planLimits->creatingSchool($m));
        \App\Models\Student::creating(fn ($m) => $planLimits->creatingStudent($m));

        // Audit trail for money and grade mutations (UU PDP accountability).
        Grade::observe(AuditObserver::class);
        Payment::observe(AuditObserver::class);
        Invoice::observe(AuditObserver::class);
    }
}
