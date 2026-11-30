<?php

namespace App\Providers;

use App\Services\SeasonTreeBroadcaster;
use Illuminate\Broadcasting\BroadcastManager;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\ServiceProvider;

class BroadcastServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $createBroadcaster = static fn (Application $app, array $config): SeasonTreeBroadcaster => new SeasonTreeBroadcaster(
            $app->make(BroadcastManager::class)->pusher($config),
            $config['jsonp'] ?? false,
        );
        Broadcast::extend('reverb', $createBroadcaster);
        Broadcast::extend('pusher', $createBroadcaster);

        // Register broadcast authentication routes with web middleware
        // This allows the frontend to authenticate for private channels
        Broadcast::routes(['middleware' => ['web', 'auth']]);

        require base_path('routes/channels.php');
    }
}
