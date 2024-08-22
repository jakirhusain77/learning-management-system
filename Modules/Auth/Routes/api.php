<?php

use Modules\Auth\Http\Controllers\AuthController;
use Modules\Auth\Http\Controllers\AuthenticatedSessionController;
use Modules\Auth\Http\Controllers\EmailVerificationNotificationController;
use Modules\Auth\Http\Controllers\NewPasswordController;
use Modules\Auth\Http\Controllers\PasswordResetLinkController;
use Modules\Auth\Http\Controllers\RegisteredUserController;
use Modules\Auth\Http\Controllers\VerifyEmailController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware(['json.response'])->prefix('v1')->group(function () {
    Route::middleware(['guest'])->group(function () {
        Route::post('/register', [RegisteredUserController::class, 'store'])
            ->middleware('guest');

        Route::post('/login', [AuthController::class, 'store'])
            ->middleware('guest');

        Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
            ->middleware('guest')
            ->name('password.email');

        Route::post('/reset-password', [NewPasswordController::class, 'store'])
            ->middleware('guest')
            ->name('password.update');
    });
    Route::middleware(['auth:sanctum'])->group(function () {
        $throttleText = 'throttle:6,1';
        Route::post('/logout', [AuthController::class, 'destroy'])
            ->name('logout');

        Route::post('/email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
            ->middleware([$throttleText])
            ->name('verification.send');

        Route::get('/verify-email/{id}/{hash}', [VerifyEmailController::class, '__invoke'])
            ->middleware(['signed', $throttleText])
            ->name('verification.verify');

        Route::post('/update-password', [NewPasswordController::class, 'update_password'])
            ->middleware([$throttleText])
            ->name('update-password');
    });
});
