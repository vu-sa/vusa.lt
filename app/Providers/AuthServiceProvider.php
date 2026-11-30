<?php

namespace App\Providers;

use App\Actions\ResolveForbiddenExplanation;
use App\Enums\ModelEnum;
use App\Models\FileableFile;
use App\Models\Goal;
use App\Models\InstitutionCheckIn;
use App\Models\KnowledgeItem;
use App\Models\KnowledgeSection;
use App\Models\LearningStep;
use App\Models\Survey;
use App\Models\User;
use App\Policies\FileableFilePolicy;
use App\Policies\InstitutionCheckInPolicy;
use App\Policies\KnowledgeItemPolicy;
use App\Policies\KnowledgeSectionPolicy;
use App\Services\RepresentativesPresenter;
use App\Settings\SettingsSettings;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    #[\Override]
    protected $policies = [
        KnowledgeItem::class => KnowledgeItemPolicy::class,
        KnowledgeSection::class => KnowledgeSectionPolicy::class,
        // explicit policies that are not inferred from model names
        InstitutionCheckIn::class => InstitutionCheckInPolicy::class,
        FileableFile::class => FileableFilePolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();

        // Implicitly grant "Super Admin" role all permissions
        // This works in the app by using gate-related functions like auth()->user->can() and @can()
        Gate::before(function (User $user, $ability, array $arguments) {
            // These policies enforce invariants even for super admins.
            if (($arguments[0] ?? null) === Goal::class || ($arguments[0] ?? null) instanceof Goal
                || ($arguments[0] ?? null) instanceof LearningStep
                || ($arguments[0] ?? null) instanceof Survey) {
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
                request()->attributes->set('denied_ability', ResolveForbiddenExplanation::permissionFor($ability, $arguments));
            }
        });

        // Define gate for settings management access
        Gate::define('manage-settings', fn (User $user) => app(SettingsSettings::class)->canUserManageSettings($user));
        Gate::define('view-settings', fn (User $user) => app(SettingsSettings::class)->canUserViewSettings($user));

        Gate::define('viewRepresentatives', fn (User $user): bool => RepresentativesPresenter::canView($user));
        Gate::define('viewRepresentative', fn (User $user, User $rep): bool => RepresentativesPresenter::canViewRep($user, $rep));

        // Define gate for administration page access
        // User can access if they have viewAny permission on any administrative model
        // Excludes resource model since it's managed through the Reservations dashboard
        Gate::define('access-administration', function (User $user) {
            $labels = ModelEnum::labels();

            // Remove special cases that don't grant admin access
            $excludedModels = [
                'reservationResource',
                'file',
                'resource', // Managed through Reservations dashboard
            ];

            foreach ($excludedModels as $excluded) {
                $key = array_search($excluded, $labels);
                if ($key !== false) {
                    unset($labels[$key]);
                }
            }

            return array_any($labels, fn ($model) => $user->can('viewAny', 'App\\Models\\'.ucfirst($model)));
        });
    }
}
