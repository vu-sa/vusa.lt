<?php

namespace App\Providers;

use App\Actions\ResolveForbiddenExplanation;
use App\Enums\ModelEnum;
use App\Models\Goal;
use App\Models\LearningStep;
use App\Models\Survey;
use App\Models\User;
use App\Services\ModelAuthorizer;
use App\Support\Archive\ArchiveLock;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerGateHooks();

        // Whoever may change the settings may also open them; super admins pass in Gate::before.
        Gate::define('manage-settings', fn (User $user) => app(ModelAuthorizer::class)->allows($user, 'settings.update.*'));
        Gate::define('view-settings', fn (User $user) => $user->can('manage-settings')
            || app(ModelAuthorizer::class)->allows($user, 'settings.read.*'));

        $this->registerAdminAccessGate();
    }

    private function registerGateHooks(): void
    {
        // Implicitly grant "Super Admin" role all permissions
        // This works in the app by using gate-related functions like auth()->user->can() and @can()
        Gate::before(function (User $user, string $ability, array $arguments) {
            if ($this->isArchiveBlocked($ability, $arguments)) {
                return ArchiveLock::denial();
            }

            // These policies enforce invariants even for super admins.
            if ($this->subjectEnforcesSuperAdminInvariants($arguments[0] ?? null)) {
                return null;
            }

            if ($user->isSuperAdmin()) {
                return true;
            }
        });

        // Remembers what was denied so the 403 page can name the missing permission (U8).
        Gate::after(function (User $user, string $ability, $result, array $arguments): void {
            $denied = $result instanceof Response ? $result->denied() : $result === false;

            if ($denied) {
                $archived = $result instanceof Response && $result->code() === ArchiveLock::CODE;
                request()->attributes->set('denied_ability', $archived ? null : ResolveForbiddenExplanation::permissionFor($ability, $arguments));
            }
        });
    }

    /** @param array<int, mixed> $arguments */
    private function isArchiveBlocked(string $ability, array $arguments): bool
    {
        return ! str_starts_with($ability, 'view')
            && ! in_array($ability, ['follow', 'unarchive', 'restore', 'forceDelete'], true)
            && array_any($arguments, ArchiveLock::blocks(...));
    }

    private function subjectEnforcesSuperAdminInvariants(mixed $subject): bool
    {
        return $subject === Goal::class
            || $subject instanceof Goal
            || $subject instanceof LearningStep
            || $subject instanceof Survey;
    }

    private function registerAdminAccessGate(): void
    {
        // Define gate for administration page access
        // User can access if they have viewAny permission on any administrative model
        // Excludes resource model since it's managed through the Reservations dashboard
        Gate::define('access-administration', function (User $user) {
            $excludedModels = [
                'reservationResource',
                'file',
                'resource', // Managed through Reservations dashboard
            ];

            $labels = array_diff(ModelEnum::labels(), $excludedModels);

            return array_any($labels, fn ($model) => $user->can('viewAny', 'App\\Models\\'.ucfirst($model)));
        });
    }
}
