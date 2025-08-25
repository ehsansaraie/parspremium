<?php

namespace App\Providers;

use App\Services\TodoistService;
use Illuminate\Support\ServiceProvider;

class TodoistServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->singleton(TodoistService::class, function ($app) {
            return new TodoistService();
        });

        $this->app->alias(TodoistService::class, 'todoist');
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../../config/todoist.php' => config_path('todoist.php'),
        ], 'todoist-config');
    }
}
