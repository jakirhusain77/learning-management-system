<?php

use Illuminate\Support\Facades\Route;
use Modules\BookDeliveryLog\Http\Controllers\BookDeliveryLogController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('book_delivery_log', [
            BookDeliveryLogController::class,
            'index'
        ]);
        Route::get('/book_delivery_log/export/csv', [
            BookDeliveryLogController::class,
            'export'
        ]);
        Route::put('/book_delivery_log/manual-order', [
            BookDeliveryLogController::class,
            'manualOrder'
        ]);
    });
