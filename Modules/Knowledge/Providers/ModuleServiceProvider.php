<?php

namespace Modules\Knowledge\Providers;

use Illuminate\Support\ServiceProvider;

class ModuleServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadViewsFrom(
            __DIR__.'/../Resources/views',
            'knowledge'
        );

        $this->loadMigrationsFrom(
            __DIR__.'/../Database/Migrations'
        );
    }
}