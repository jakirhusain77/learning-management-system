<?php

use Modules\StudentAuth\Http\Controllers\NewPasswordController;
use Modules\StudentAuth\Http\Controllers\PasswordResetLinkController;
use Modules\StudentAuth\Http\Controllers\StudentAuthController;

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

Route::middleware(['json.response'])
    ->prefix('student/v1')
    ->group(function () {
        // Route::post('/student/login', [StudentAuthenticationController::class, 'authenticate']);

        Route::middleware(['guest'])->group(function () {
            Route::post('/login/email-verification', [
                StudentAuthController::class,
                'emailVerification'
            ])->middleware('guest');

            Route::post('/login/password-verification', [
                StudentAuthController::class,
                'passwordVerification'
            ])->middleware('guest');

            Route::post('/student/forgot-password', [
                PasswordResetLinkController::class,
                'store'
            ])
                ->middleware('guest')
                ->name('password.student.email');

            // Route::post('/student/reset-password', [NewPasswordController::class, 'store'])
            //     ->middleware('guest')
            //     ->name('password.student.update');
        });
        Route::middleware(['auth:student'])->group(function () {
            Route::post('/student/logout', [
                StudentAuthController::class,
                'destroy'
            ])->name('student.logout');

            // Route::post('/email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
            //     ->middleware(['throttle:6,1'])
            //     ->name('verification.send');

            // Route::get('/verify-email/{id}/{hash}', [VerifyEmailController::class, '__invoke'])
            //     ->middleware(['signed', 'throttle:6,1'])
            //     ->name('verification.verify');

            Route::post('/student/update-password', [
                NewPasswordController::class,
                'update_password'
            ])
                ->middleware(['throttle:6,1'])
                ->name('student.update-password');
            Route::post('/change-password', [NewPasswordController::class, 'change_password'])
                ->middleware(['throttle:6,1'])
                ->name('student.change-password');
        });
    });
