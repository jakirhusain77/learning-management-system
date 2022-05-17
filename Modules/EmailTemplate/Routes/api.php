<?php

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/email-templates/show', [
            'Modules\EmailTemplate\Http\Controllers\EmailTemplateController',
            'show'
        ])->name('email-templates.show');
        Route::apiResource('email-templates', 'EmailTemplateController')->only([
            'index',
            'store',
            'update'
        ]);
    });
