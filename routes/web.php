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

Route::get('/test-email', function () {
    \Illuminate\Support\Facades\Mail::send(
        'test.email',
        ['greeting' => 'Hello with Pepipost mail driver'],
        function ($massage) {
            $massage
                ->to('umairparacha0047@gmail.com')
                ->subject('Hello from Pepipost email')
                ->cc(['umairparacha0033@gmail.com'])
                ->bcc(['ayeshaameer7075@gmail.com'])
                ->attach(asset('assets/import/demo/file/assignments-file.csv'))
                ->attach(asset('assets/import/demo/file/enrollments-file.csv'));
        }
    );
    return 'done';
});
