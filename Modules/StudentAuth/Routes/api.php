<?php

use Modules\Student\Http\Controllers\StudentController;
use Modules\StudentAuth\Http\Controllers\NewPasswordController;
use Modules\StudentAuth\Http\Controllers\PasswordResetController;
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

Route::middleware(['json.response','last.login'])
    ->prefix('student/v1')
    ->group(function () {
        Route::middleware(['guest'])->group(function () {
            Route::post('/login/email-verification', [
                StudentAuthController::class,
                'emailVerification'
            ])->name('student.login.email.verification');

            Route::post('/login/password-verification', [
                StudentAuthController::class,
                'passwordVerification'
            ])->name('student.login.password.verification');

            Route::post('/forgot-password/email-verification', [
                PasswordResetController::class,
                'emailVerification'
            ])->name('student.forget-password.email.verification');

            Route::post('/forgot-password/otp-verification', [
                PasswordResetController::class,
                'otpVerification'
            ])->name('student.forget-password.otp.verification');

            Route::post('/forgot-password/create-password', [
                PasswordResetController::class,
                'createPassword'
            ])->name('student.forget-password.create-password');

            Route::post('sso-validation', [
                StudentController::class,
                'sso_validation'
            ])->name('students.login-from-admin.sso-validation');

            Route::post('/edmingle/sso-validation', [
                StudentController::class,
                'edmingle_sso_validation'
            ])->name('students.login-from-edmingle.sso-validation');
        });
        Route::middleware(['auth:student'])->group(function () {
            Route::get('/lms', [StudentAuthController::class, 'lms'])->name(
                'student.lms'
            );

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
            Route::post('/change-password', [
                NewPasswordController::class,
                'change_password'
            ])
                ->middleware(['throttle:6,1'])
                ->name('student.change-password');
        });
    });
