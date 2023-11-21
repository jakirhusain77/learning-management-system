<?php

use Illuminate\Support\Facades\Route;
use Rap2hpoutre\LaravelLogViewer\LogViewerController;
use Illuminate\Support\Facades\Log;

$allowedIp = '192.46.212.76';

Route::middleware(['check_ip'])->group(function () use ($allowedIp) {
    Route::get('logs', [LogViewerController::class, 'index']);
});

Route::get(
    'class/zoom',
    '\Modules\Class\Http\Controllers\ClassController@syncUser'
);

// Route::get('/lms-login', '\Modules\Auth\Http\Controllers\AuthController@store');
Route::get('dump-autoload', function()
{
    \Artisan::call('dump-autoload');
    echo 'dump-autoload complete';
});
