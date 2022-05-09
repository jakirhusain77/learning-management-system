<?php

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

Route::middleware(['json.response'])->prefix('v1')->group(function () {
    Route::middleware(['guest'])->group(function () {

        Route::post('/Authstudent/login', [StudentAuthController::class, 'store'])
            ->middleware('guest');

        // Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
        //     ->middleware('guest')
        //     ->name('password.email');

        // Route::post('/reset-password', [NewPasswordController::class, 'store'])
        //     ->middleware('guest')
        //     ->name('password.update');
    });
});
