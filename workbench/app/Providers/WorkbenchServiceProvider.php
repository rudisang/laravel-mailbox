<?php

namespace Workbench\App\Providers;

use Illuminate\Support\ServiceProvider;

class WorkbenchServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'workbench');
        $this->publishes([
            __DIR__.'/../../resources/images/mailbox.png' => public_path('images/mailbox.png'),
        ], 'laravel-assets');
    }
}
