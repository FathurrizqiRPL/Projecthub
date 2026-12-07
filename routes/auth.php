<?php

use App\Http\Controllers\Auth\AuthController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('login', [AuthController::class, 'showLogin'])
        ->name('login');
    Route::post('login', [AuthController::class, 'login'])
        ->name('login.store');
});

Route::middleware(['auth', 'account.active'])->group(function (): void {
    Route::get('change-password', [AuthController::class, 'showChangePassword'])
        ->name('password.change');
    Route::put('change-password', [AuthController::class, 'changePassword'])
        ->name('password.change.update');

    Route::get('email-setup', [AuthController::class, 'showEmailSetup'])
        ->name('email.setup');
    Route::post('email-setup', [AuthController::class, 'storeEmail'])
        ->name('email.setup.store');
    Route::post('email-setup/verify', [AuthController::class, 'verifyEmail'])
        ->name('email.setup.verify');
    Route::post('email-setup/resend', [AuthController::class, 'resendEmailVerification'])
        ->name('email.setup.resend');

    Route::post('logout', [AuthController::class, 'logout'])
        ->name('logout');
});
