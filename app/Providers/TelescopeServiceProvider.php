<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Laravel\Telescope\IncomingEntry;
use Laravel\Telescope\Telescope;
use Laravel\Telescope\TelescopeApplicationServiceProvider;

class TelescopeServiceProvider extends TelescopeApplicationServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register(): void
    {
        Telescope::night();

        $this->hideSensitiveRequestDetails();

        Telescope::filter(function (IncomingEntry $entry) {
            if (
                $this->app->environment('local') ||
                $this->app->environment('staging')
            ) {
                return true;
            }

            return $entry->isReportableException() ||
                $entry->isFailedRequest() ||
                $entry->isFailedJob() ||
                $entry->isScheduledTask() ||
                $entry->hasMonitoredTag();
        });
    }

    /**
     * Prevent sensitive request details from being logged by Telescope.
     *
     * @return void
     */
    protected function hideSensitiveRequestDetails(): void
    {
        if ($this->app->environment('local')) {
            return;
        }

        Telescope::hideRequestParameters(['_token']);

        Telescope::hideRequestHeaders([
            'cookie',
            'x-csrf-token',
            'x-xsrf-token'
        ]);
    }

    /**
     * Register the Telescope gate.
     *
     * This gate determines who can access Telescope in non-local environments.
     *
     * @return void
     */
    protected function gate(): void
    {

        if (app()->environment('staging')) {
            Gate::define('viewTelescope', static function ($user) {
                // Check if the request is coming from the allowed VPN IP address
                // $allowedVPNIP = '192.46.212.76';
                // $requestIP = request()->ip();

                // return $requestIP === $allowedVPNIP;

                if (request()->ip() == '192.46.212.76') {
                    return true;
                }
            });
        } else {
            // Allow access in other environments
            Gate::define('viewTelescope', static function ($user = null) {
                return true;
            });
        }
        // if (app()->environment('production')) {
        //     Gate::define('viewTelescope', static function ($user) {
        //         return in_array($user->email, [
        //             'dipanjan@lawikho.in',
        //             'umair@lawsikho.in',
        //             'sultanul@lawsikho.in',
        //             'admin@ipleaders.in'
        //         ]);
        //     });
        // } else {
        //     Gate::define('viewTelescope', static function ($user = null) {
        //         return true;
        //     });
        // }
    }
}
