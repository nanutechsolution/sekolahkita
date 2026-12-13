<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\OnlinePaymentController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\ProfileSecurityController;
use App\Http\Controllers\ReportCardController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

// Legal drafts (review by counsel before public release)
Route::view('/privasi', 'legal.privasi')->name('legal.privasi');
Route::view('/syarat', 'legal.syarat')->name('legal.syarat');

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.attempt');
    Route::get('/lupa-sandi', [PasswordResetController::class, 'showForgot'])->name('password.request');
    Route::post('/lupa-sandi', [PasswordResetController::class, 'sendLink'])->middleware('throttle:login')->name('password.email');
    Route::get('/reset-sandi/{token}', [PasswordResetController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-sandi', [PasswordResetController::class, 'reset'])->name('password.update');
    Route::get('/daftar', [OnboardingController::class, 'create'])->name('onboarding.create');
    Route::post('/daftar', [OnboardingController::class, 'store'])->middleware('throttle:onboarding')->name('onboarding.store');
});

Route::post('/keluar', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Webhook: no auth/csrf, HMAC signature verified in controller, rate limited.
Route::post('/webhooks/{school:slug}', WebhookController::class)
    ->middleware('throttle:webhook')->name('webhooks.school');

// 2FA setup/verify (reachable even when subscription suspended, before panel)
Route::middleware('auth')->group(function () {
    Route::get('/profil/keamanan', [ProfileSecurityController::class, 'setup'])->name('profil.keamanan.setup');
    Route::get('/profil/keamanan/verifikasi', [ProfileSecurityController::class, 'showVerify'])->name('profil.keamanan.verify');
    Route::post('/profil/keamanan/verifikasi', [ProfileSecurityController::class, 'verify'])->name('profil.keamanan.verify.attempt');
    Route::post('/profil/keamanan/konfirmasi', [ProfileSecurityController::class, 'confirm'])->name('profil.keamanan.confirm');
    Route::post('/profil/keamanan/nonaktifkan', [ProfileSecurityController::class, 'disableTwoFactor'])->name('profil.keamanan.disable');
    Route::post('/profil/ganti-sandi', [ProfileSecurityController::class, 'changePassword'])->name('profil.sandi.update');
});

// Subscription billing page stays reachable when suspended.
Route::middleware(['auth', 'twofactor'])->group(function () {
    Route::get('/langganan', [SubscriptionController::class, 'index'])->name('langganan');
    Route::post('/langganan', [SubscriptionController::class, 'subscribe'])->name('langganan.subscribe');
});

// Everything below requires an active subscription.
Route::middleware(['auth', 'subscription', 'twofactor'])->group(function () {
    // Portal orang tua & siswa
    Route::get('/portal', [PortalController::class, 'dashboard'])->name('portal');
    Route::get('/portal/tagihan', [PortalController::class, 'invoices'])->name('portal.invoices');
    Route::get('/portal/nilai', [PortalController::class, 'grades'])->name('portal.grades');
    Route::get('/portal/presensi', [PortalController::class, 'attendance'])->name('portal.attendance');
    Route::post('/portal/presensi/keterangan', [PortalController::class, 'submitExcuse'])->name('portal.attendance.excuse');
    Route::post('/portal/tagihan/{invoice}/bayar-online', [OnlinePaymentController::class, 'store'])->name('portal.invoice.pay');
    Route::get('/portal/pembayaran/{payment}', [OnlinePaymentController::class, 'show'])->name('portal.payment.show');
    Route::post('/portal/pembayaran/{payment}/simulasi', [OnlinePaymentController::class, 'simulate'])->name('portal.payment.simulate');
    Route::post('/portal/pembayaran/{payment}/periksa-status', [OnlinePaymentController::class, 'refreshStatus'])->name('portal.payment.refresh');
    Route::get('/portal/rapor/{student}/{semester?}', [ReportCardController::class, 'download'])->name('portal.rapor');
    Route::get('/staf/rapor-kelas/{class}/{semester?}', [ReportCardController::class, 'downloadClass'])->name('staff.rapor.class');
    Route::get('/portal/kartu/{student}', [ReportCardController::class, 'downloadCard'])->name('portal.card');
    Route::get('/staf/kartu-kelas/{class}', [ReportCardController::class, 'downloadCardClass'])->name('staff.cards.class');
    Route::get('/staf/surat-aktif/{student}', [StaffController::class, 'suratAktif'])->name('staff.letter.active');
    Route::get('/portal/transkrip/{student}', [ReportCardController::class, 'downloadTranscript'])->name('portal.transcript');
    Route::get('/portal/dokumen', [DocumentController::class, 'portalIndex'])->name('portal.documents');
    Route::get('/staf/siswa/{student}/dokumen', [DocumentController::class, 'staffIndex'])->name('staff.documents.index');
    Route::post('/staf/siswa/{student}/dokumen', [DocumentController::class, 'store'])->name('staff.documents.store');
    Route::get('/dokumen/{document}/unduh', [DocumentController::class, 'download'])->name('documents.download');
    Route::delete('/dokumen/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');

    // Staff tools (mobile-first, outside Filament)
    Route::get('/staf', [StaffController::class, 'hub'])->name('staff.home');
    Route::get('/staf/jadwal', [StaffController::class, 'jadwalku'])->name('staff.jadwal');
    Route::get('/staf/presensi', [StaffController::class, 'presensi'])->name('staff.presensi');
    Route::post('/staf/promosi-kelas', [StaffController::class, 'bulkPromotion'])->name('staff.promotion.bulk');
    Route::get('/staf/penilaian', [StaffController::class, 'gradeEntry'])->name('staff.grades.entry');
    Route::post('/staf/penilaian', [StaffController::class, 'gradeEntryStore'])->name('staff.grades.store');
    Route::get('/staf/kasir', [StaffController::class, 'kasir'])->name('staff.kasir');
    Route::post('/staf/kasir/{invoice}/tunai', [StaffController::class, 'payCash'])->name('staff.kasir.cash');
    Route::post('/staf/pembayaran/{payment}/refund', [StaffController::class, 'refund'])->name('staff.payment.refund');
    Route::post('/staf/tagihan/generate', [StaffController::class, 'generateInvoices'])->name('staff.invoices.generate');
    Route::get('/staf/piutang', [StaffController::class, 'piutang'])->name('staff.arrears');
    Route::post('/staf/piutang/{invoice}/ingatkan', [StaffController::class, 'remindInvoice'])->name('staff.arrears.remind');
    Route::get('/staf/kuitansi/{payment}', [StaffController::class, 'receipt'])->name('staff.receipt');
    Route::get('/staf/impor', [StaffController::class, 'imporForm'])->name('staff.import.form');
    Route::post('/staf/impor', [StaffController::class, 'impor'])->name('staff.import.store');
    Route::get('/staf/impor/template', [StaffController::class, 'template'])->name('staff.import.template');
    Route::post('/staf/impor-guru', [StaffController::class, 'importTeachers'])->name('staff.import.teachers');
    Route::get('/staf/impor-guru/template', [StaffController::class, 'teacherTemplate'])->name('staff.import.teachers.template');
    Route::get('/staf/ekspor-siswa', [StaffController::class, 'exportSiswa'])->name('staff.export.students');
    Route::get('/staf/ekspor', [StaffController::class, 'exportCenter'])->name('staff.export.center');
    Route::get('/staf/ekspor/nilai', [StaffController::class, 'exportGrades'])->name('staff.export.grades');
    Route::get('/staf/ekspor/presensi', [StaffController::class, 'exportAttendance'])->name('staff.export.attendance');
    Route::get('/staf/ekspor/tunggakan', [StaffController::class, 'exportArrears'])->name('staff.export.arrears');
    Route::get('/staf/ekspor/guru', [StaffController::class, 'exportTeachers'])->name('staff.export.teachers');
    Route::get('/staf/ekspor/dapodik', [StaffController::class, 'exportDapodik'])->name('staff.export.dapodik');
    Route::get('/staf/ekspor/log-audit', [StaffController::class, 'exportAudit'])->name('staff.export.audit');
});
