<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Paginator::defaultView('pager');

        // Fail loudly during development on N+1 queries and mistyped attributes.
        Model::shouldBeStrict(! $this->app->isProduction());
    }
}
