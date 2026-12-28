<?php

namespace App\Actions;

use App\Services\InstitutionAccessService;
use App\Services\MeetingAccessService;
use App\Services\ModelAuthorizer;
use App\Services\Permissions\PermissionMapBuilder;
use App\Services\Typesense\TypesenseScopedKeyService;
use App\Support\AuthorityCacheExpiry;
use App\Support\GanttAccessRevision;
use Illuminate\Support\Facades\DB;

/**
 * Drops every cache derived from a user's access, after their roles or permissions change.
 */
class ForgetUserAccess
{
    /**
     * @param  iterable<int|string>  $userIds
     */
    public static function execute(iterable $userIds): void
    {
        $userIds = collect($userIds)->map(strval(...))->filter()->unique()->values();

        if ($userIds->isEmpty()) {
            return;
        }

        // Waiting for commit prevents another request from re-warming caches from the old state.
        DB::afterCommit(function () use ($userIds): void {
            $authorizer = app(ModelAuthorizer::class);

            foreach ($userIds as $userId) {
                $authorizer->resetCache($userId);
                PermissionMapBuilder::forgetCachedMaps($userId);
                InstitutionAccessService::invalidateForUser($userId);
                TypesenseScopedKeyService::invalidateForUser($userId);
                AuthorityCacheExpiry::forget($userId);
                GanttAccessRevision::forget($userId);
            }

            app(MeetingAccessService::class)->flush();
        });
    }
}
