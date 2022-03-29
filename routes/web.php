<?php

Route::get('logs', [
    \Rap2hpoutre\LaravelLogViewer\LogViewerController::class,
    'index'
]);

Route::get('/run-migrations', function () {
    Artisan::call('migrate:fresh --seed');
    return 'completed';
});
