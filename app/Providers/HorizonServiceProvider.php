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
        $allowedIps = explode(',', config('app.allowed_ips'));
        \Log::info("Horizon Service Provider 1- " . json_encode($allowedIps));
        \Log::info("Horizon Service Provider 2- " . request()->server('HTTP_CF_CONNECTING_IP'));

        Gate::define('viewHorizon', function ($user = null) use ($allowedIps) {
            if (in_array(request()->server('HTTP_CF_CONNECTING_IP'), $allowedIps)) {
                return true;
            }
        });
    }
}
