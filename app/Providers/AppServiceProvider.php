<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register(): void
    {
            $allowedIp = '192.46.212.76';
            $currentIp = request()->ip();
        if (
            $currentIp === $allowedIp
            // $this->app->environment('local') ||
            // $this->app->environment('staging') ||
            // $this->app->environment('uat') ||
            // $this->app->environment('production')
        ) {
            $this->app->register(
                \Laravel\Telescope\TelescopeServiceProvider::class
            );
            $this->app->register(TelescopeServiceProvider::class);
        }
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot(): void
    {
        Schema::defaultStringLength(255);
        JsonResource::withoutWrapping();
        Model::unguard();
    }
}
