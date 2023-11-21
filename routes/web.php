<?php

use Illuminate\Support\Facades\Route;
use Rap2hpoutre\LaravelLogViewer\LogViewerController;

if(request()->ip() === '192.46.212.76'){
Route::get('logs', [LogViewerController::class, 'index']);
}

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
