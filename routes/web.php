<?php

Route::get('logs', [
    \Rap2hpoutre\LaravelLogViewer\LogViewerController::class,
    'index'
]);

Route::get(
    'class/zoom',
    '\Modules\Class\Http\Controllers\ClassController@syncUser'
);

// Route::get('/run-migrations', function () {
//     Artisan::call('migrate:fresh --seed');
//     return 'completed';
// });

Route::get('/run-migrations-only', function () {
    Artisan::call('migrate');
    return 'completed';
});

// Route::get('/lms-login', '\Modules\Auth\Http\Controllers\AuthController@store');
