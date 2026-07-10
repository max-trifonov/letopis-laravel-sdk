<?php

namespace Letopis\Laravel;

use Illuminate\Support\ServiceProvider;
use Letopis\Laravel\Observers\LetopisObserver;

class LetopisServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/letopis.php', 'letopis');

        $this->app->singleton(LetopisManager::class, function ($app) {
            return new LetopisManager($app['config']['letopis']);
        });

        $this->app->alias(LetopisManager::class, 'letopis');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/letopis.php' => config_path('letopis.php'),
            ], 'letopis-config');
        }

        $this->registerConfigObservers();
    }

    private function registerConfigObservers(): void
    {
        $observations = $this->app['config']->get('letopis.observe', []);

        if (empty($observations)) {
            return;
        }

        $manager = $this->app->make(LetopisManager::class);

        foreach ($observations as $modelClass => $config) {
            if (!class_exists($modelClass)) {
                continue;
            }

            // Normalise: 'collection' is required; fall back to table name if missing
            if (!isset($config['collection'])) {
                $config['collection'] = fn($m) => $m->getTable();
            }

            LetopisObserver::register($modelClass, new LetopisObserver($manager, $config));
        }
    }
}
