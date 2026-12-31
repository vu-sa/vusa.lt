<?php

namespace App\Services;

use App\Enums\SystemMaintenanceAction;
use App\Http\Middleware\HandleInertiaRequests;
use App\Jobs\RunSystemMaintenance;
use App\Models\User;
use App\Services\ContentResolution\ContentPartResolver;
use App\Services\Monitoring\MaintenanceRunLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Throwable;

class SystemMaintenanceService
{
    /**
     * Every tag the public site caches content under.
     */
    public const PUBLIC_CONTENT_CACHE_TAGS = [
        'homepage', 'navigation', 'banners', 'quick_links', 'pages',
        'calendar', 'documents', 'sitemap', ContentPartResolver::CACHE_TAG,
    ];

    /**
     * @return bool whether an action completed synchronously or was accepted for processing
     */
    public function run(SystemMaintenanceAction $action, User $user): bool
    {
        if ($action->isQueued()) {
            return $this->queue($action, $user);
        }

        $succeeded = match ($action) {
            SystemMaintenanceAction::RefreshPublicContent => $this->refreshPublicContent(),
            SystemMaintenanceAction::ClearApplicationCache => $this->clearApplicationCache(),
            SystemMaintenanceAction::RestartQueueWorkers => Artisan::call('queue:restart') === Command::SUCCESS,
            SystemMaintenanceAction::SendTestMail => Artisan::call('mail:test', ['email' => $user->email]) === Command::SUCCESS,
            default => false,
        };

        activity()
            ->causedBy($user)
            ->event('system_maintenance')
            ->withProperties(['action' => $action->value, 'succeeded' => $succeeded])
            ->log('system_maintenance');

        return $succeeded;
    }

    private function refreshPublicContent(): bool
    {
        Cache::tags(self::PUBLIC_CONTENT_CACHE_TAGS)->flush();

        foreach (HandleInertiaRequests::SHARED_CACHE_KEYS as $key) {
            Cache::forget($key);
        }

        NavigationService::clearCache();
        IcalendarService::clearCache();

        return true;
    }

    private function clearApplicationCache(): bool
    {
        return Artisan::call('cache:clear') === Command::SUCCESS;
    }

    private function queue(SystemMaintenanceAction $action, User $user): bool
    {
        $runs = app(MaintenanceRunLog::class);
        $run = $runs->enqueue($action, $user);
        if (! $run['created']) {
            return true;
        }

        try {
            $job = new RunSystemMaintenance($run['id'], $action);
            $connection = $job->connection ?? config('queue.default');

            // Scout registers its import commands in the CLI process.
            if (app()->isLocal() && config("queue.connections.{$connection}.driver") === 'sync') {
                $job->onConnection('background');
            }

            Bus::dispatch($job);
            $accepted = true;
        } catch (Throwable $exception) {
            $runs->finish($run['id'], 'failed', expectedState: 'queued');
            report($exception);
            $accepted = false;
        }

        activity()
            ->causedBy($user)
            ->event('system_maintenance')
            ->withProperties(['action' => $action->value, 'accepted' => $accepted, 'run_id' => $run['id']])
            ->log('system_maintenance');

        return $accepted;
    }
}
