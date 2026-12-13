<?php

use App\Enums\Role;
use App\Enums\SubscriptionStatus;
use App\Models\AcademicYear;
use App\Models\Foundation;
use App\Models\School;
use App\Models\User;

test('onboarding yayasan baru membuat foundation, sekolah, admin, tahun ajaran, dan trial 14 hari', function () {
    makePlan(['slug' => 'pro']);

    $this->post(route('onboarding.store'), [
        'foundation_name' => 'Yayasan Pendidikan Baru',
        'school_name' => 'SMP Baru',
        'level' => 'smp',
        'admin_name' => 'Admin Baru',
        'admin_email' => 'admin-baru@test.local',
        'admin_password' => 'password-rahasia',
        'admin_password_confirmation' => 'password-rahasia',
        'plan_slug' => 'pro',
    ])->assertRedirect(route('login'));

    $foundation = Foundation::where('name', 'Yayasan Pendidikan Baru')->first();
    expect($foundation)->not->toBeNull();

    $school = School::where('foundation_id', $foundation->id)->first();
    $admin = User::where('email', 'admin-baru@test.local')->first();

    expect($school)->not->toBeNull()
        ->and($admin->role)->toBe(Role::FoundationAdmin)
        ->and($admin->foundation_id)->toBe($foundation->id)
        ->and(AcademicYear::where('school_id', $school->id)->where('is_active', true)->exists())->toBeTrue()
        ->and($foundation->subscription->status)->toBe(SubscriptionStatus::Trial)
        ->and($foundation->subscription->trial_ends_at->isFuture())->toBeTrue();
});

test('onboarding dengan email yang sudah ada ditolak validasi', function () {
    $ctx = makeSchoolContext();

    $this->post(route('onboarding.store'), [
        'foundation_name' => 'Yayasan Lain',
        'school_name' => 'SD Lain',
        'level' => 'sd',
        'admin_name' => 'Admin Lain',
        'admin_email' => $ctx['operator']->email,
        'admin_password' => 'password-rahasia',
        'admin_password_confirmation' => 'password-rahasia',
    ])->assertSessionHasErrors('admin_email');
});
