<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ForgetUserAccess;
use App\Actions\ProjectDutyResponsibilities;
use App\Enums\MailingListSourceType;
use App\Enums\ResponsibilityScope;
use App\Http\Controllers\AdminController;
use App\Http\Requests\DestroyRoleUserRequest;
use App\Http\Requests\IndexRoleRequest;
use App\Http\Requests\StoreRoleGrantRequest;
use App\Http\Requests\StoreRoleRequest;
use App\Http\Requests\SyncRoleAttachableTypesRequest;
use App\Http\Requests\UpdateRolePermissionsRequest;
use App\Http\Requests\UpdateRoleRequest;
use App\Models\Duty;
use App\Models\DutyType;
use App\Models\Institution;
use App\Models\InstitutionType;
use App\Models\MailingListSource;
use App\Models\Pivots\Dutiable;
use App\Models\ResponsibilityGrant;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Services\DutyResponsibilityPresenter;
use App\Services\Permissions\PermissionMatrixPresenter;
use App\Services\Permissions\ResponsibilityPermissionGaps;
use App\Services\PostCreateRedirect;
use App\Support\Archive\ArchiveLock;
use App\Support\MorphMap;
use App\Support\Permissions\PermissionCatalog;
use App\Support\Permissions\TypeGrantablePermissions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Atsakomybės: what a duty does, the permissions that work needs, and to whom it is given.
 * Spatie calls them roles; the `roles` table and the Role model hold them.
 */
class ResponsibilityController extends AdminController
{
    #[Authorize('viewAny', Role::class)]
    public function index(IndexRoleRequest $request): Response
    {
        // A short list sent whole: the collection searches, sorts and filters it in the browser.
        return Inertia::render('Admin/Permissions/IndexResponsibility', [
            'responsibilities' => Role::query()->withCount(['permissions', 'duties'])->get()
                ->map(fn (Role $role): array => [
                    'id' => $role->id,
                    'is_super_admin' => $role->isSuperAdmin(),
                    'delete_blocked' => $this->deleteBlockedReason($role) !== null,
                    'title' => $role->displayTitle(),
                    'description' => $role->getTranslation('description', app()->getLocale()) ?: null,
                    'purpose' => $role->purpose?->value,
                    'purpose_label' => $role->purpose ? (string) __($role->purpose->labelKey()) : null,
                    'permissions_count' => $role->permissions_count,
                    'duties_count' => $role->duties_count,
                    'people_count' => $role->currentUsersThroughDuties()->distinct()->count('users.id'),
                    'created_at' => $role->created_at?->toDateTimeString(),
                    'updated_at' => $role->updated_at?->toDateTimeString(),
                ])
                ->sortBy('title')
                ->values(),
        ]);
    }

    #[Authorize('create', Role::class)]
    public function create(): Response
    {
        return Inertia::render('Admin/Permissions/CreateResponsibility');
    }

    #[Authorize('create', Role::class)]
    public function store(StoreRoleRequest $request, PostCreateRedirect $redirect): RedirectResponse
    {
        $role = new Role([
            'name' => Role::generateName($request->validated('title.lt')),
            'title' => array_filter($request->validated('title')),
            'description' => array_filter($request->validated('description') ?? []),
            'guard_name' => 'web',
        ]);
        $role->save();

        return redirect($redirect->url($request->user(), $role, 'responsibilities.show', 'view', 'responsibilities.index'))
            ->with('success', $this->entityMessage('created', 'role'));
    }

    #[Authorize('view', 'role')]
    public function show(Role $role): Response
    {
        $role->load('permissions:id,name', 'attachable_types:id');
        $held = $role->permissions->pluck('name');

        return Inertia::render('Admin/Permissions/ShowResponsibility', [
            'responsibility' => [
                ...$role->only(['id', 'name']),
                'title' => $role->getTranslations('title'),
                'description' => $role->getTranslations('description'),
                'display_title' => $role->displayTitle(),
                'purpose' => $role->purpose?->value,
                'purpose_label' => $role->purpose ? (string) __($role->purpose->labelKey()) : null,
                'purpose_drives' => $role->purpose ? (string) __($role->purpose->drivesKey()) : null,
                'purpose_scopes' => array_map(fn (ResponsibilityScope $scope) => $scope->value, $role->purpose?->allowedScopes() ?? []),
                'is_super_admin' => $role->isSuperAdmin(),
                'updated_at' => $role->updated_at?->toDateTimeString(),
            ],
            'facts' => $this->facts($role),
            'catalog' => PermissionMatrixPresenter::toFrontend(),
            'grantedPermissions' => $held->filter(PermissionCatalog::isGrantable(...))->values(),
            'legacyPermissions' => $held->reject(PermissionCatalog::isGrantable(...))->values(),
            'attachableTypes' => $role->attachable_types->modelKeys(),
            'dutyTypeOptions' => DutyType::query()->get(['id', 'title', 'parent_id'])
                ->map(fn (DutyType $type): array => ['id' => (int) $type->id, 'title' => (string) $type->getTranslation('title', app()->getLocale()), 'parent_id' => $type->parent_id])
                ->sortBy('title')
                ->values(),
            'typeGrantBlockedBy' => TypeGrantablePermissions::violations($held),
            'grants' => Inertia::defer(fn () => $this->grants($role), 'grants'),
            'people' => Inertia::defer(fn () => $this->people($role), 'people'),
            'grantOptions' => Inertia::optional(fn () => $this->grantOptions()),
            'can' => [
                'update' => request()->user()->can('update', $role) && ! $role->isSuperAdmin(),
                'delete' => request()->user()->can('delete', $role) && $this->deleteBlockedReason($role) === null,
                'manageSettings' => Gate::allows('manage-settings'),
                'removeUsers' => request()->user()->isSuperAdmin(),
            ],
        ]);
    }

    #[Authorize('update', 'role')]
    public function edit(Role $role): Response|RedirectResponse
    {
        if ($role->isSuperAdmin()) {
            return back()->with('info', __('messages.role.not_editable'));
        }

        return Inertia::render('Admin/Permissions/EditResponsibility', [
            'responsibility' => [
                'id' => $role->id,
                'title' => $role->getTranslations('title'),
                'description' => $role->getTranslations('description'),
                'purpose_label' => $role->purpose ? (string) __($role->purpose->labelKey()) : null,
            ],
        ]);
    }

    #[Authorize('update', 'role')]
    public function update(UpdateRoleRequest $request, Role $role): RedirectResponse
    {
        if ($role->isSuperAdmin()) {
            return back()->with('info', __('messages.role.not_editable'));
        }

        $role->update([
            'title' => array_filter($request->validated('title')),
            'description' => array_filter($request->validated('description') ?? []),
        ]);

        return redirect()->route('responsibilities.show', $role)->with('success', $this->entityMessage('updated', 'role'));
    }

    #[Authorize('delete', 'role')]
    public function destroy(Role $role): RedirectResponse
    {
        if ($reason = $this->deleteBlockedReason($role)) {
            return back()->with('error', $reason);
        }

        $holderIds = $this->holderIds($role);

        ProjectDutyResponsibilities::withRoleLock($role->id, function (Role $role): void {
            // One by one, so the projection takes the responsibility off every duty it reached.
            $role->grants()->get()->each->delete();
            $role->delete();
        });

        ForgetUserAccess::execute($holderIds);

        return redirect()->route('responsibilities.index')->with('success', $this->entityMessage('deleted', 'role'));
    }

    // Authorized in UpdateRolePermissionsRequest: the role whose permissions change.
    public function updatePermissions(UpdateRolePermissionsRequest $request, Role $role): RedirectResponse
    {
        $current = $role->permissions()->pluck('name')->filter(PermissionCatalog::isGrantable(...));
        $requested = collect($request->validated('permissions'));
        $added = $requested->diff($current)->values();
        $removed = $current->diff($requested)->values();
        $gaps = app(ResponsibilityPermissionGaps::class);
        $gapsBefore = count($gaps->forRole($role));

        DB::transaction(function () use ($role, $added, $removed): void {
            $role->auditRelationChange('permissions', function () use ($role, $added, $removed): void {
                if ($removed->isNotEmpty()) {
                    $role->revokePermissionTo($removed->all());
                }

                if ($added->isNotEmpty()) {
                    $role->givePermissionTo($added->all());
                }
            });

            if ($added->isNotEmpty() || $removed->isNotEmpty()) {
                $role->touch();
            }
        });

        $message = __('responsibilities.messages.permissions_saved', ['added' => $added->count(), 'removed' => $removed->count()]);

        return count($gaps->forRole($role->fresh())) > $gapsBefore
            ? back()->with(['success' => $message, 'warning' => __('responsibilities.messages.minimum_unmet')])
            : back()->with('success', $message);
    }

    // Authorized in StoreRoleGrantRequest: the role receiving the grant.
    public function storeGrant(StoreRoleGrantRequest $request, Role $role): RedirectResponse
    {
        ProjectDutyResponsibilities::withRoleLock($role->id, fn (Role $role) => $role->grants()->firstOrCreate([
            'grantee_type' => $request->validated('grantee_type'),
            'grantee_id' => (string) $request->validated('grantee_id'),
            ...$request->scopeColumns(),
        ]));

        return back()->with('success', __('responsibilities.messages.added'));
    }

    #[Authorize('update', 'role')]
    public function destroyGrant(Request $request, Role $role, string $grant): RedirectResponse
    {
        return ProjectDutyResponsibilities::withRoleLock($role->id, function (Role $role) use ($request, $grant): RedirectResponse {
            $responsibilityGrant = $role->grants()->findOrFail($grant);
            ArchiveLock::authorize($responsibilityGrant);

            $warning = $this->guardSelfLockout($request->user(), $this->reachesActor($request->user(), $responsibilityGrant), $request, fn () => $responsibilityGrant->delete());

            return $warning ?? back()->with('success', __('responsibilities.messages.removed'));
        });
    }

    /**
     * Take a role a person holds directly, outside any duty, away from them.
     */
    // Authorized in DestroyRoleUserRequest: super admins only.
    public function destroyUser(DestroyRoleUserRequest $request, Role $role, User $user): RedirectResponse
    {
        abort_unless($role->users()->whereKey($user->getKey())->exists(), 404);

        if ($warning = $this->guardSelfLockout($request->user(), $user->is($request->user()), $request, fn () => $role->auditRelationChange('users', fn () => $user->removeRole($role)))) {
            return $warning;
        }

        ForgetUserAccess::execute([$user->getKey()]);

        return back()->with('success', __('responsibilities.messages.removed'));
    }

    #[Authorize('update', 'role')]
    public function syncAttachableTypes(SyncRoleAttachableTypesRequest $request, Role $role): RedirectResponse
    {
        $role->syncAudited('attachable_types', $request->validated('attachable_types'));

        return back()->with('success', __('messages.role.attachables_updated'));
    }

    /**
     * @return array<string, int>
     */
    private function facts(Role $role): array
    {
        $grants = $role->grants()->get(['grantee_type']);

        return [
            'permissions' => $role->permissions->filter(fn ($permission) => PermissionCatalog::isGrantable($permission->name))->count(),
            'duties' => $role->duties()->count(),
            'direct' => $grants->where('grantee_type', MorphMap::alias(Duty::class))->count(),
            'via_types' => $grants->where('grantee_type', MorphMap::alias(DutyType::class))->count(),
            'via_institutions' => $grants->where('grantee_type', MorphMap::alias(Institution::class))->count(),
            'users' => $role->users()->count(),
            'people' => $role->currentUsersThroughDuties()->distinct()->count('users.id'),
            'gaps' => count(app(ResponsibilityPermissionGaps::class)->forRole($role)),
        ];
    }

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    private function grants(Role $role): array
    {
        $grants = $role->grants()
            ->with(['scope', 'grantee' => fn (MorphTo $grantee) => $grantee
                ->morphWith([Duty::class => ['institution:id,name,tenant_id', 'institution.tenant:id,shortname']])])
            ->get();
        $currentHolders = Duty::query()
            ->whereIn('id', $grants->where('grantee_type', MorphMap::alias(Duty::class))->pluck('grantee_id'))
            ->withCount('current_users')
            ->pluck('current_users_count', 'id');
        $gaps = collect(app(ResponsibilityPermissionGaps::class)->forRole($role))->keyBy(fn (array $gap) => $gap['duty']->id);
        $institutionGrants = $grants->where('grantee_type', MorphMap::alias(Institution::class));
        $institutionDutyCounts = ResponsibilityGrant::institutionDutyCounts($institutionGrants->modelKeys());

        return [
            'duties' => $grants->where('grantee_type', MorphMap::alias(Duty::class))
                ->flatMap(function (ResponsibilityGrant $grant) use ($currentHolders, $gaps): array {
                    $duty = $grant->grantee;

                    if (! $duty instanceof Duty) {
                        return [];
                    }

                    return [[
                        'id' => $grant->id,
                        'duty' => ['id' => $duty->id, 'name' => (string) $duty->getTranslation('name', app()->getLocale())],
                        'institution' => $duty->institution ? ['id' => $duty->institution->id, 'name' => (string) $duty->institution->getTranslation('name', app()->getLocale())] : null,
                        'tenant' => $duty->institution?->tenant ? (string) __($duty->institution->tenant->shortname) : null,
                        ...$grant->scopePayload(),
                        'holders_count' => (int) ($currentHolders[$grant->grantee_id] ?? 0),
                        'missing_permissions' => $gaps->get($grant->grantee_id)['missing'] ?? [],
                    ]];
                })
                ->sortBy(fn (array $row): string => ($row['tenant'] ?? '').($row['institution']['name'] ?? '').$row['duty']['name'])
                ->values()
                ->all(),
            'dutyTypes' => $grants->where('grantee_type', MorphMap::alias(DutyType::class))
                ->flatMap(function (ResponsibilityGrant $grant): array {
                    $type = $grant->grantee;

                    if (! $type instanceof DutyType) {
                        return [];
                    }

                    return [[
                        'id' => $grant->id,
                        'type' => ['id' => (int) $type->id, 'title' => (string) $type->getTranslation('title', app()->getLocale())],
                        ...$grant->scopePayload(),
                        'duties_count' => $this->reachedDutyCount($grant),
                        'needs_scope' => $grant->needsScope(),
                    ]];
                })
                ->values()
                ->all(),
            'institutions' => $institutionGrants
                ->flatMap(function (ResponsibilityGrant $grant) use ($institutionDutyCounts): array {
                    $institution = $grant->grantee;

                    if (! $institution instanceof Institution) {
                        return [];
                    }

                    return [[
                        'id' => $grant->id,
                        'institution' => ['id' => $institution->id, 'name' => (string) $institution->getTranslation('name', app()->getLocale())],
                        ...$grant->scopePayload(),
                        'duties_count' => (int) ($institutionDutyCounts[$grant->id] ?? 0),
                    ]];
                })
                ->values()
                ->all(),
            'exemptions' => DutyResponsibilityPresenter::exemptions($role, request()->user()),
            'users' => $this->directUsers($role),
        ];
    }

    /**
     * People holding the role directly rather than through a duty. Such a role applies in every
     * padalinys they hold a duty in, so those padaliniai are listed with them.
     *
     * @return list<array<string, mixed>>
     */
    private function directUsers(Role $role): array
    {
        return User::query()
            ->whereHas('roles', fn (Builder $roles) => $roles->whereKey($role->getKey()))
            ->with('current_duties:id,institution_id', 'current_duties.institution:id,tenant_id', 'current_duties.institution.tenant:id,shortname')
            ->orderBy('name')
            ->get(['id', 'name', 'profile_photo_path'])
            ->map(fn (User $user): array => [
                ...$user->only(['id', 'name', 'profile_photo_path']),
                'tenants' => $role->isSuperAdmin() ? [] : $user->current_duties
                    ->pluck('institution.tenant.shortname')
                    ->filter()
                    ->unique()
                    ->sort()
                    ->map(fn (string $shortname): string => (string) __($shortname))
                    ->values()
                    ->all(),
            ])
            ->all();
    }

    /**
     * Current holders, each with the duties that give them the responsibility.
     *
     * @return list<array<string, mixed>>
     */
    private function people(Role $role): array
    {
        return $role->duties()
            ->with(['current_users:id,name,profile_photo_path', 'institution:id,name'])
            ->get()
            ->flatMap(fn (Duty $duty) => $duty->current_users->map(fn (User $user): array => [
                'user' => $user->only(['id', 'name', 'profile_photo_path']),
                'duty' => ['id' => $duty->id, 'name' => (string) $duty->getTranslation('name', app()->getLocale()), 'institution' => (string) $duty->institution?->getTranslation('name', app()->getLocale())],
            ]))
            ->groupBy('user.id')
            ->map(fn (Collection $rows): array => [
                ...$rows->first()['user'],
                'duties' => $rows->pluck('duty')->values()->all(),
            ])
            ->sortBy('name')
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function grantOptions(): array
    {
        return [
            'institutions' => Institution::query()->notArchived()->with('tenant:id,shortname')->get(['id', 'name', 'tenant_id'])
                ->map(fn (Institution $institution): array => [
                    'id' => $institution->id,
                    'name' => trim((string) $institution->getTranslation('name', app()->getLocale()).' · '.__((string) $institution->tenant?->shortname), ' ·'),
                ])
                ->sortBy('name')
                ->values(),
            'tenants' => Tenant::query()->orderBy('shortname')->get(['id', 'shortname'])
                ->map(fn (Tenant $tenant): array => ['id' => (string) $tenant->id, 'shortname' => (string) __($tenant->shortname)]),
            'institutionTypes' => InstitutionType::query()->get(['id', 'title', 'parent_id'])
                ->map(fn (InstitutionType $type): array => [
                    'id' => (string) $type->id,
                    'title' => (string) $type->getTranslation('title', app()->getLocale()),
                    'parent_id' => $type->parent_id === null ? null : (string) $type->parent_id,
                ])
                ->sortBy('title')
                ->values(),
        ];
    }

    /**
     * Why the responsibility must stay: the app finds people by it, or a mailing list takes people by it.
     */
    private function deleteBlockedReason(Role $role): ?string
    {
        if ($role->isSuperAdmin()) {
            return (string) __('messages.role.not_deletable');
        }

        if ($role->purpose !== null) {
            return (string) __('responsibilities.messages.purpose_blocks_delete', ['purpose' => __($role->purpose->labelKey())]);
        }

        $lists = MailingListSource::query()
            ->where('type', MailingListSourceType::Responsibility)
            ->where('source_id', strtolower($role->id))
            ->with('mailingList:id,address')
            ->get()
            ->pluck('mailingList.address')
            ->filter()
            ->unique();

        return $lists->isEmpty() ? null : (string) __('responsibilities.messages.list_blocks_delete', ['lists' => $lists->implode(', ')]);
    }

    private function reachesActor(User $actor, ResponsibilityGrant $grant): bool
    {
        if ($actor->isSuperAdmin()) {
            return false;
        }

        return $actor->current_duties()
            ->whereIn('duties.id', ResponsibilityGrant::dutyIdsQuery(ResponsibilityGrant::query()->whereKey($grant->id)))
            ->exists();
    }

    private function reachedDutyCount(ResponsibilityGrant $grant): int
    {
        return Duty::query()
            ->whereIn('duties.id', ResponsibilityGrant::dutyIdsQuery(ResponsibilityGrant::query()->whereKey($grant->id)))
            ->count();
    }

    /**
     * @return Collection<int, string>
     */
    private function holderIds(Role $role): Collection
    {
        return Dutiable::query()
            ->whereIn('duty_id', $role->duties()->select('duties.id'))
            ->where('dutiable_type', MorphMap::alias(User::class))
            ->distinct()
            ->pluck('dutiable_id')
            ->merge($role->users()->pluck('users.id'))
            ->map(strval(...))
            ->unique()
            ->values();
    }
}
