<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Modules\RevenueAPI\Http\Controllers\RevenueAPIController;

Route::middleware(['json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('get-student-details', [RevenueAPIController::class, 'get_student_details']);
    });