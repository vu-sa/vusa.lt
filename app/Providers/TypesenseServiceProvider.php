<?php

namespace App\Providers;

use GuzzleHttp\Client as HttpClient;
use Illuminate\Support\ServiceProvider;
use Laravel\Scout\EngineManager;
use Laravel\Scout\Engines\TypesenseEngine;
use Typesense\Client;

class TypesenseServiceProvider extends ServiceProvider
{
    #[\Override]
    public function register(): void
    {
        $this->app->singleton(Client::class, function (): Client {
            $settings = config('scout.typesense.client-settings');
            // With one retry this stays under the 60 s a default queue worker allows a job.
            $settings['client'] = new HttpClient(['connect_timeout' => 2, 'timeout' => 25]);

            return new Client($settings);
        });
    }

    public function boot(): void
    {
        self::registerScoutDriver($this->app->make(EngineManager::class));
    }

    public static function registerScoutDriver(EngineManager $manager): void
    {
        $manager->extend('typesense', function ($app): TypesenseEngine {
            $config = config('scout.typesense');

            return new TypesenseEngine($app->make(Client::class), $config['max_total_results'] ?? 1000, $config);
        });
    }
}
