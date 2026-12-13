<?php

use App\Http\Controllers\Api\PortalApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/login', [PortalApiController::class, 'login'])->middleware('throttle:login');

    Route::middleware(['auth:sanctum', 'subscription'])->group(function () {
        Route::post('/logout', [PortalApiController::class, 'logout']);
        Route::get('/me', [PortalApiController::class, 'me']);
        Route::get('/students', [PortalApiController::class, 'students']);
        Route::get('/students/{student}/invoices', [PortalApiController::class, 'studentInvoices']);
        Route::get('/students/{student}/grades', [PortalApiController::class, 'studentGrades']);
        Route::get('/students/{student}/attendance', [PortalApiController::class, 'studentAttendance']);
        Route::post('/invoices/{invoice}/pay', [PortalApiController::class, 'payInvoice']);
    });
});
