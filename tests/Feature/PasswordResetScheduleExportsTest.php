<?php

use App\Filament\Resources\AuditLogs\AuditLogResource;
use App\Filament\Resources\Subscriptions\SubscriptionResource;
use App\Models\AuditLog;
use App\Models\ScheduleEntry;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;

test('reset kata sandi: tautan dikirim, token dipakai, login dengan sandi baru berhasil', function () {
    Notification::fake();
    $ctx = makeSchoolContext();
    $user = $ctx['parent'];

    $this->post(route('password.email'), ['email' => $user->email])->assertRedirect();
    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use (&$token) {
        $token = $notification->token;

        return true;
    });

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'password-baru-123',
        'password_confirmation' => 'password-baru-123',
    ])->assertRedirect(route('login'));

    Auth::logout();
    $this->post(route('login.attempt'), ['email' => $user->email, 'password' => 'password-baru-123'])
        ->assertRedirect(route('portal'));
    $this->assertAuthenticatedAs($user);
});

test('token reset tidak valid ditolak', function () {
    $ctx = makeSchoolContext();

    $this->post(route('password.update'), [
        'token' => 'token-palsu',
        'email' => $ctx['parent']->email,
        'password' => 'password-baru-123',
        'password_confirmation' => 'password-baru-123',
    ])->assertSessionHasErrors('email');
});

test('halaman jadwal guru menampilkan jadwal mengajarnya hari ini', function () {
    $ctx = makeSchoolContext();
    ScheduleEntry::create([
        'foundation_id' => $ctx['foundation']->id,
        'school_id' => $ctx['school']->id,
        'class_id' => $ctx['class']->id,
        'subject_id' => $ctx['subject']->id,
        'teacher_id' => $ctx['teacher']->id,
        'day_of_week' => now()->dayOfWeekIso,
        'start_time' => '07:00:00',
        'end_time' => '08:00:00',
    ]);
    ScheduleEntry::create([
        'foundation_id' => $ctx['foundation']->id,
        'school_id' => $ctx['school']->id,
        'class_id' => $ctx['class']->id,
        'subject_id' => $ctx['subject']->id,
        'teacher_id' => $ctx['homeroom']->id,
        'day_of_week' => now()->dayOfWeekIso,
        'start_time' => '09:00:00',
        'end_time' => '10:00:00',
    ]);

    $this->actingAs($ctx['teacherUser'])
        ->get(route('staff.jadwal'))
        ->assertOk()
        ->assertSee('07:00–08:00')
        ->assertDontSee('09:00–10:00');
});

test('query panel log audit dan langganan ter-scope ke tenant pengguna non-super', function () {
    $a = makeSchoolContext();
    $b = makeSchoolContext();

    AuditLog::create([
        'user_id' => $b['operator']->id,
        'foundation_id' => $b['foundation']->id,
        'school_id' => $b['school']->id,
        'action' => 'rahasia-tenant-b',
    ]);

    $this->actingAs($a['principal']);
    $auditIds = AuditLogResource::getEloquentQuery()->pluck('id');
    $bLog = AuditLog::where('action', 'rahasia-tenant-b')->first();
    expect($auditIds)->not->toContain($bLog->id);

    $this->actingAs($a['foundationAdmin']);
    $subscriptionIds = SubscriptionResource::getEloquentQuery()->pluck('id')->all();
    expect($subscriptionIds)->toContain($a['subscription']->id)
        ->and($subscriptionIds)->not->toContain($b['subscription']->id);
});

test('ekspor dapodik dan log audit dapat diunduh staf berhak', function () {
    $ctx = makeSchoolContext();
    AuditLog::create([
        'user_id' => $ctx['operator']->id,
        'foundation_id' => $ctx['foundation']->id,
        'school_id' => $ctx['school']->id,
        'action' => 'contoh.aksi',
    ]);

    $this->actingAs($ctx['operator'])
        ->get(route('staff.export.dapodik'))
        ->assertOk();

    $principal = enableTwoFactorFor($ctx['principal']);
    $response = $this->actingAs($principal)
        ->withSession(['two_factor_verified_user_id' => $principal->id])
        ->get(route('staff.export.audit'));
    $response->assertOk();
    expect($response->headers->get('content-disposition'))->toContain('log-audit.xlsx');
});
