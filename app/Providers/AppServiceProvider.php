<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Set default string length for MySQL compatibility
        Schema::defaultStringLength(191);

        // Force URL scheme sesuai environment
        // - Local: paksa http:// agar asset URL tidak jadi https:// akibat proxy header
        // - Production: paksa https:// untuk keamanan
        if ($this->app->environment('local')) {
            URL::forceScheme('http');
        } else {
            URL::forceScheme('https');
        }

        // Prevent lazy loading in non-production to catch N+1 queries
        Model::preventLazyLoading(!$this->app->isProduction());

        // Prevent silently discarding attributes that are not in $fillable
        Model::preventSilentlyDiscardingAttributes(!$this->app->isProduction());
    }
}
