<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::defaultView('pagination.harvesta');

        // Any N+1 query throws outside production, so tests catch missing eager loads.
        Model::preventLazyLoading(! $this->app->isProduction());
    }
}
