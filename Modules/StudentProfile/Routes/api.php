<?php

use Modules\StudentProfile\Http\Controllers\StudentProfileController;

Route::middleware(['auth:student', 'json.response','last.login'])
    ->prefix('student/v1')
    ->group(function () {
        Route::get('/student-profile', [
            StudentProfileController::class,
            'index'
        ])->name('student_profile.index');
        Route::get('getProfile', [
            StudentProfileController::class,
            'getProfile'
        ])->name('student_profile.getProfile');
        Route::get('getEnrollFormData', [
            StudentProfileController::class,
            'getEnrollFormData'
        ])->name('student_profile.getEnrollFormData');
        Route::get('/profile/personal-info', [
            StudentProfileController::class,
            'personal_info'
        ])->name('student_profile.personal_info');
        Route::get('profile/enrollment-form-details', [
            StudentProfileController::class,
            'enrollment_form_details'
        ])->name('student_profile.enrollment_form_details');

        /** Check If Address */
        Route::get('getIfAddress', [
            StudentProfileController::class,
            'getIfAddress'
        ])->name('student_profile.getIfAddress');
        Route::get('getAllCountry', [
            StudentProfileController::class,
            'getAllCountry'
        ])->name('student_profile.getAllCountry');
        Route::get('filter/country', [
            StudentProfileController::class,
            'get_countries'
        ])->name('student_profile.get_countries');

        Route::get('getAllState', [
            StudentProfileController::class,
            'getAllState'
        ])->name('student_profile.getAllState');
        Route::get('filter/state', [
            StudentProfileController::class,
            'get_states'
        ])->name('student_profile.get_states');
        Route::post('saveAddress', [
            StudentProfileController::class,
            'saveAddress'
        ])->name('stduent_profile.saveAddress');
        Route::post('address', [
            StudentProfileController::class,
            'addressSave'
        ])->name('student_profile.addressSave');
        /** Check If Address */

        Route::get('getUserForEnrollApi', [
            StudentProfileController::class,
            'getUserForEnrollApi'
        ])->name('student_profile.getUserForEnrollApi');

        Route::get('filter/country_code', [
            StudentProfileController::class,
            'get_country_code'
        ])->name('student_profile.get_country_code');

    });

Route::middleware(['auth:student', 'json.response','last.login'])
    ->prefix('student/v1')
    ->group(function () {
        Route::post('address', [
            StudentProfileController::class,
            'addressSave'
        ])->name('student_profile.addressSave');
        Route::patch('personal-information', [
            StudentProfileController::class,
            'savePersonalInformation'
        ])->name('savePersonalInformation');
    });
