<?php

namespace App\Services;

use App\Enums\SystemMaintenanceAction;
use App\Http\Middleware\HandleInertiaRequests;
use App\Jobs\ReindexSearchJob;
use App\Models\User;
use App\Services\ContentResolution\ContentPartResolver;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;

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
     * @return bool false only when a synchronous action reported failure
     */
    public function run(SystemMaintenanceAction $action, User $user): bool
    {
        $succeeded = match ($action) {
            SystemMaintenanceAction::RefreshPublicContent => $this->refreshPublicContent(),
            SystemMaintenanceAction::ClearApplicationCache => $this->clearApplicationCache(),
            SystemMaintenanceAction::RestartQueueWorkers => Artisan::call('queue:restart') === Command::SUCCESS,
            SystemMaintenanceAction::SendTestMail => Artisan::call('mail:test', ['email' => $user->email]) === Command::SUCCESS,
            default => $this->queue($action),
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

    private function queue(SystemMaintenanceAction $action): bool
    {
        if ($action === SystemMaintenanceAction::ReindexSearch) {
            ReindexSearchJob::dispatch();
        } else {
            Artisan::queue((string) $action->command());
        }

        return true;
    }
}
