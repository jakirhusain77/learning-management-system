<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Laravel\Horizon\Horizon;
use Laravel\Horizon\HorizonApplicationServiceProvider;

class HorizonServiceProvider extends HorizonApplicationServiceProvider
{
    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot(): void
    {
        parent::boot();

        // Horizon::routeSmsNotificationsTo('15556667777');
        // Horizon::routeMailNotificationsTo('example@example.com');
        // Horizon::routeSlackNotificationsTo('slack-webhook-url', '#channel');

        Horizon::night();
    }

    /**
     * Register the Horizon gate.
     *
     * This gate determines who can access Horizon in non-local environments.
     *
     * @return void
     */
    protected function gate(): void
    {
        if (app()->environment('production')) {
            Gate::define('viewHorizon', static function ($user) {
                return in_array($user->email, [
                    'dipanjan@lawikho.in',
                    'umair@lawsikho.in',
                    'sultanul@lawsikho.in',
                    'admin@ipleaders.in'
                ]);
            });
        } else {
            Gate::define('viewHorizon', static function ($user = null) {
                return true;
            });
        }
    }
}
