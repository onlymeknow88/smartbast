<?php

namespace App\Providers;

use Inertia\Inertia;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use App\Models\BaAppWf;
use App\Observers\BaAppWfObserver;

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
        // Force HTTPS in production environment
        // if (env('APP_ENV') === 'local') {
        //     URL::forceScheme('https'); // Use forceScheme instead of forceSchema
        // }

        // Register observers
        BaAppWf::observe(BaAppWfObserver::class);

        Vite::prefetch(concurrency: 3);
    }
}
