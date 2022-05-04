<?php

Route::get('logs', [
    \Rap2hpoutre\LaravelLogViewer\LogViewerController::class,
    'index'
]);

Route::get('class/zoom', '\Modules\Class\Http\Controllers\ClassController@index');

Route::get('/run-migrations', function () {
    Artisan::call('migrate:fresh --seed');
    return 'completed';
});
