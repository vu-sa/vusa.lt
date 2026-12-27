<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Archive\ArchiveRecord;
use App\Actions\Archive\UnarchiveRecord;
use App\Actions\BuildDutyIndexQuery;
use App\Actions\Dutiables\EnsureTermsUnchanged;
use App\Actions\Duties\CreateDuty;
use App\Actions\Duties\GetAssignableExOfficioDuties;
use App\Actions\GetAttachableTypesForDuty;
use App\Actions\GetTenantsForUpserts;
use App\Actions\Media\SyncImageMedia;
use App\Actions\MergeDuties;
use App\Actions\TrashDuty;
use App\Actions\UpdateDuty;
use App\Http\Controllers\AdminController;
use App\Http\Requests\BatchUpdateDutyUsersRequest;
use App\Http\Requests\CreateDutyRequest;
use App\Http\Requests\IndexDutyRequest;
use App\Http\Requests\MergeDutiesRequest;
use App\Http\Requests\StoreDutyRequest;
use App\Http\Requests\UpdateDutyRequest;
use App\Http\Traits\HandlesSoftDeletes;
use App\Http\Traits\HasTanstackTables;
use App\Models\Duty;
use App\Models\DutyName;
use App\Models\DutyType;
use App\Models\Institution;
use App\Models\InstitutionType;
use App\Models\Pivots\Dutiable;
use App\Models\StudyProgram;
use App\Models\User;
use App\Services\ContactPresentationService;
use App\Services\Duties\DutyAssignmentService;
use App\Services\Duties\DutyPresenter;
use App\Services\Duties\DutyUserWizardPresenter;
use App\Services\DutyAccessService;
use App\Services\DutyPanelPresenter;
use App\Services\DutyResponsibilityPresenter;
use App\Services\Institutions\InstitutionQueries;
use App\Services\ModelAuthorizer as Authorizer;
use App\Services\PostCreateRedirect;
use App\Services\TanstackTableService;
use App\Support\Dutiables\DutiablePeriods;
use App\Support\MorphMap;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class DutyController extends AdminController
{
    use HandlesSoftDeletes, HasTanstackTables;

    public function __construct(public Authorizer $authorizer, private TanstackTableService $tableService, private DutyAssignmentService $assignments) {}

    /**
     * Display a listing of the resource.
     */
    #[Authorize('viewAny', Duty::class)]
    public function index(IndexDutyRequest $request, DutyAccessService $access): Response
    {
        $query = $this->applyTanstackFilters(
            BuildDutyIndexQuery::execute($request, $access),
            $request,
            $this->tableService,
            ['name', 'email'],
        );

        $deletedCount = $this->getTrashedCount($query);

        $duties = $query->paginate($request->getPerPage())
            ->withQueryString();

        $this->appendForceDeleteBlockedReason($duties->getCollection(), $request);

        return Inertia::render('Admin/People/IndexDuty', [
            'duties' => [
                'data' => $duties->getCollection()->map(fn (Duty $duty): array => DutyPresenter::forIndex($duty, $request->user()))->values(),
                'meta' => [
                    'total' => $duties->total(),
                    'per_page' => $duties->perPage(),
                    'current_page' => $duties->currentPage(),
                    'last_page' => $duties->lastPage(),
                    'from' => $duties->firstItem(),
                    'to' => $duties->lastItem(),
                ],
            ],
            'filters' => $request->getFilters(),
            'sorting' => $request->getSorting(),
            'showDeleted' => $request->getShowDeleted(),
            'deletedCount' => $deletedCount,
            'mergePreset' => $request->mergePreset(),
            'dutyTypes' => DutyType::query()->get(['id', 'title'])->map->toFullArray()->values(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    #[Authorize('create', Duty::class)]
    public function create(CreateDutyRequest $request)
    {
        $actor = $request->user();

        return Inertia::render('Admin/People/CreateDuty', [
            'dutyTypes' => GetAttachableTypesForDuty::execute()->values(),
            'assignableInstitutions' => InstitutionQueries::getInstitutionsForUpserts($actor, $this->authorizer),
            'prefillInstitutionId' => $request->validated('institution_id'),
            'assignableTenants' => GetTenantsForUpserts::execute($actor, 'duties.create.padalinys', $this->authorizer),
            'assignableDuties' => GetAssignableExOfficioDuties::execute($actor, $this->authorizer),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    #[Authorize('create', Duty::class)]
    public function store(StoreDutyRequest $request, CreateDuty $create, PostCreateRedirect $redirect)
    {
        $duty = $create->execute($request->validated(), $request->user());

        return redirect($redirect->url($request->user(), $duty, 'duties.show', 'view', 'duties.index'))
            ->with('success', $this->entityMessage('created', 'duty'));
    }

    /**
     * Display the specified resource.
     */
    #[Authorize('view', 'duty')]
    public function show(Duty $duty)
    {
        $loadDuty = fn () => once(function () use ($duty): Duty {
            $duty->loadMissing([
                'institution.tenant',
                'users' => fn ($query) => $query->withPivot('created_at', 'updated_at'),
                'types',
                'formerNames',
            ]);

            return $duty->setRelation('users', app(ContactPresentationService::class)->sortHolders($duty, $duty->users));
        });
        $user = fn () => once(fn () => request()->user());

        return Inertia::render('Admin/People/ShowDuty', [
            'duty' => fn (): array => DutyPresenter::forShow($loadDuty(), $user()),
            'commentsCount' => fn (): int => $duty->comments()->notErased()->count(),
            'files' => Inertia::defer(fn () => DutyPanelPresenter::files($duty->availableFiles()->orderByDesc('file_date')->get()), 'files'),
            'can' => fn (): array => DutyPanelPresenter::abilities($duty, $user()),
            'delegatedSeatTenants' => fn () => DutyPanelPresenter::delegatedSeatTenants($loadDuty(), $user()),
            'otherDuties' => Inertia::defer(fn () => DutyPanelPresenter::otherDuties($duty), 'dutyPanels'),
            'studyPrograms' => Inertia::defer(fn () => DutyPanelPresenter::studyPrograms($this->studyProgramsFor($duty)), 'dutyPanels'),
            'lineage' => Inertia::defer(fn () => DutyPanelPresenter::lineage($duty, $user()), 'dutyPanels'),
            'cadences' => Inertia::defer(fn () => DutyPanelPresenter::cadences($duty), 'dutyPanels'),
            'responsibilities' => Inertia::defer(fn () => DutyResponsibilityPresenter::payload($duty), 'dutyPanels'),
            'quotaTenants' => Inertia::defer(fn () => DutyPanelPresenter::quotaTenants($duty), 'dutyPanels'),
            // Only the add sheet needs these; loaded when it opens.
            'responsibilityOptions' => Inertia::optional(function () use ($user, $duty) {
                abort_unless($user()?->can('update', $duty), 403);

                return DutyResponsibilityPresenter::options($user());
            }),
        ]);
    }

    /**
     * Study programs of the duty's own tenant, for the assignment sheet's picker.
     * Falls back to every programme when the tenant cannot be resolved.
     *
     * @return Collection<int, StudyProgram>
     */
    private function studyProgramsFor(Duty $duty): Collection
    {
        $tenantId = $duty->institution?->tenant_id;
        // A programme already on an assignment stays selectable even from another tenant.
        $inUse = DB::table('dutiable_study_program')->whereIn('dutiable_id', Dutiable::where('duty_id', $duty->id)->select('id'))->select('study_program_id');

        return StudyProgram::query()
            ->where(fn ($query) => $query->offered()
                ->when($tenantId, fn ($query) => $query->where('tenant_id', $tenantId)))
            ->orWhereIn('id', $inUse)
            ->get();
    }

    /**
     * Show the form for editing the specified resource.
     */
    // Owning-tenant admins (can update the duty) and cross-tenant admins
    // (can only manage their tenant's reps) may both open this page.
    #[Authorize('managePeople', 'duty')]
    public function edit(Duty $duty)
    {
        $user = request()->user();
        $canEditDuty = $user->can('update', $duty);

        $actingAssignableTenantIds = $canEditDuty
            ? collect()
            : $this->authorizer->tenants($user, 'duties.update.padalinys')->pluck('id');

        $baseRelations = ['institution', 'types', 'exOfficioTargetDuties', 'assignableTenants'];

        // Owning admin sees all current_users (with pivot tenant_id for display split).
        // Cross-tenant admin sees only reps with their tenant_id on the dutiable row.
        $currentUsersLoad = $canEditDuty
            ? ['current_users' => fn ($q) => $q->withPivot('tenant_id')]
            : ['current_users' => fn ($q) => $q->withPivot('tenant_id')
                ->wherePivotIn('tenant_id', $actingAssignableTenantIds->all())];

        $duty->load(array_merge($baseRelations, $currentUsersLoad));

        if (! $canEditDuty) {
            $duty->setRelation('assignableTenants', $duty->assignableTenants->whereIn('id', $actingAssignableTenantIds)->values());
        }

        // Build a map { tenantId => [userId, ...] } for active cross-tenant reps so the
        // UI can pre-populate each assignable-tenant's user picker.
        // Must match Duty::current_users() semantics: the end date is the last day in
        // office, so a rep whose end_date is today is still active.
        // Ex-officio rows are left out — they are not the picker's to grant or revoke.
        $crossTenantRepsQuery = Dutiable::where('duty_id', $duty->id)
            ->where('dutiable_type', MorphMap::alias(User::class))
            ->whereNotNull('tenant_id')
            ->whereNull('via_dutiable_id')
            ->where(function ($query): void {
                $query->whereNull('end_date')
                    ->orWhereDate('end_date', '>=', today());
            });

        if (! $canEditDuty) {
            $crossTenantRepsQuery->whereIn('tenant_id', $actingAssignableTenantIds->all());
        }

        $assignableTenantUsers = $crossTenantRepsQuery
            ->get(['dutiable_id', 'tenant_id'])
            ->groupBy('tenant_id')
            ->map(fn ($rows) => $rows->pluck('dutiable_id')->values()->all());

        return Inertia::render('Admin/People/EditDuty', [
            'duty' => [
                ...DutyPresenter::withTermPivots($duty, ['current_users']),
                // Edited in both languages, so the localized relation serialization will not do.
                'former_names' => $duty->formerNames
                    ->map(fn (DutyName $former) => ['name' => $former->getTranslations('name'), 'used_until' => $former->used_until->toDateString()])
                    ->values()
                    ->all(),
            ],
            'canEditDuty' => $canEditDuty,
            'actingAssignableTenantIds' => $actingAssignableTenantIds->values()->all(),
            'assignableTenantUsers' => $assignableTenantUsers,
            'exOfficioMembers' => $this->exOfficioMembersForDutyForm($duty, $canEditDuty ? null : $actingAssignableTenantIds),
            'dutyTypes' => GetAttachableTypesForDuty::execute()->values(),
            'assignableInstitutions' => InstitutionQueries::getInstitutionsForUpserts($user, $this->authorizer),
            'assignableTenants' => GetTenantsForUpserts::execute($user, 'duties.update.padalinys', $this->authorizer),
            'assignableDuties' => $canEditDuty ? GetAssignableExOfficioDuties::execute($user, $this->authorizer, $duty) : collect(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    #[Authorize('archive', 'duty')]
    public function archive(Request $request, Duty $duty, ArchiveRecord $action): RedirectResponse
    {
        $action->execute($duty, $request->user());

        // The edit form is closed to an archived record, so it leads to the record page.
        $target = url()->previous() === route('duties.edit', $duty) ? to_route('duties.show', $duty) : back();

        return $target->with('success', $this->entityMessage('archived', 'duty'));
    }

    #[Authorize('unarchive', 'duty')]
    public function unarchive(Request $request, Duty $duty, UnarchiveRecord $action): RedirectResponse
    {
        $action->execute($duty, $request->user());

        return back()->with('success', $this->entityMessage('unarchived', 'duty'));
    }

    #[Authorize('update', 'duty')]
    public function update(UpdateDutyRequest $request, Duty $duty, UpdateDuty $updateDuty): RedirectResponse
    {
        $actor = $request->user();

        $data = $request->validated();
        $mutation = fn () => $updateDuty->execute($duty, $data, $actor);

        // The acting user holding this duty may lose access if its roles, types
        // or institution change beneath them.
        $couldAffectSelf = ! $actor->isSuperAdmin()
            && Dutiable::where('duty_id', $duty->id)
                ->where('dutiable_type', MorphMap::alias(User::class))
                ->where('dutiable_id', $actor->id)
                ->where(function ($query): void {
                    $query->whereNull('end_date')->orWhereDate('end_date', '>=', today());
                })
                ->exists();

        if ($warning = $this->guardSelfLockout($actor, $couldAffectSelf, $request, $mutation)) {
            return $warning;
        }

        return back()->with('success', $this->entityMessage('updated', 'duty'));
    }

    /**
     * Active ex-officio seats on this duty, for display in the edit form.
     *
     * These rows are granted by another duty and end with it, so no picker may
     * grant or revoke them — but they do occupy a seat and count against the
     * assigning tenant's quota, which is why the form still needs to see them.
     * Without this a tenant with 3 of 3 seats filled (one ex officio) reads as 2/3
     * and looks like it has room left.
     *
     * @param  Collection<int, int>|null  $limitToTenantIds  Null = no tenant limit (owning admin).
     * @return array<int, array{dutiable_id: string, user_id: string, name: string, profile_photo_path: string|null, tenant_id: int|null, source_duty_name: string|null}>
     */
    private function exOfficioMembersForDutyForm(Duty $duty, ?Collection $limitToTenantIds): array
    {
        $query = Dutiable::where('duty_id', $duty->id)
            ->where('dutiable_type', MorphMap::alias(User::class))
            ->whereNotNull('via_dutiable_id')
            ->where(function ($query): void {
                $query->whereNull('end_date')
                    ->orWhereDate('end_date', '>=', today());
            });

        if ($limitToTenantIds !== null) {
            $query->whereIn('tenant_id', $limitToTenantIds->all());
        }

        return $query
            ->with(['user:id,name,profile_photo_path', 'viaDutiable.duty:id,name'])
            ->get()
            // A soft-deleted holder leaves the row without a user to name.
            ->filter(fn (Dutiable $row) => $row->user !== null)
            ->map(fn (Dutiable $row) => [
                'dutiable_id' => $row->id,
                'user_id' => $row->dutiable_id,
                'name' => $row->user->name,
                'profile_photo_path' => $row->user->profile_photo_path,
                'tenant_id' => $row->tenant_id,
                'source_duty_name' => $row->viaDutiable?->duty?->name,
            ])
            ->values()
            ->all();
    }

    /**
     * Remove the specified resource from storage.
     */
    #[Authorize('delete', 'duty')]
    public function destroy(Duty $duty, TrashDuty $trashDuty): RedirectResponse
    {
        if (! $trashDuty->execute($duty)) {
            return back()->with('error', __('trash.blocked.duty_has_members'));
        }

        return redirect()->route('duties.index')->with('info', $this->entityMessage('deleted', 'duty'));
    }

    #[Authorize('restore', 'duty')]
    public function restore(Duty $duty): RedirectResponse
    {
        return $this->restoreModel($duty);
    }

    /**
     * Merge one or more duplicate duties into a single kept duty.
     */
    #[Authorize('merge', Duty::class)]
    public function mergeDuties(MergeDutiesRequest $request)
    {
        $kept = Duty::findOrFail($request->validated('target_duty_id'));
        $sources = Duty::query()->whereIn('id', $request->validated('source_duty_ids'))->get();

        $summary = MergeDuties::execute($kept, $sources, $request->user());

        return redirect()->route('duties.edit', $kept)->with('success', trans('forms.merge_duty_summary', [
            'assignments' => $summary['moved_assignments'],
            'collapsed' => $summary['collapsed_assignments'],
            'types' => $summary['moved_types'],
            'roles' => $summary['moved_roles'],
            'exOfficio' => $summary['moved_ex_officio'],
            'quotas' => $summary['moved_tenant_quotas'],
        ]));
    }

    /**
     * Display the duty user update wizard page.
     */
    #[Authorize('viewAny', Duty::class)]
    public function updateUsersWizard(Request $request)
    {
        $actor = $request->user();
        // Upcoming holders already take a quota seat (notEnded), so the wizard lists them too.
        $currentUsersLoad = ['current_or_upcoming_users' => function ($q): void {
            $q->select('users.id', 'name', 'email', 'profile_photo_path', 'profile_photo_focal_point')
                ->withPivot('start_date', 'end_date');
        }];

        // Get institutions the user can access, with their duties and current users
        // Include pivot data (start_date) to detect long-staying users
        $institutions = InstitutionQueries::getInstitutionsForUpserts($actor, $this->authorizer)
            // Inactive duties keep their history but are not staffed any more.
            ->load(['duties' => function ($query) use ($currentUsersLoad): void {
                $query->notArchived()->with($currentUsersLoad);
            }, 'tenant:id,shortname']);

        // Also surface cross-tenant duties the user's tenant may assign reps to.
        // Each such institution is loaded with ONLY the assignable duty(ies),
        // carrying the `assignableTenants` pivot (quota) for the acting tenant.
        $adminReadTenantIds = $this->authorizer
            ->tenants($actor, 'duties.read.padalinys')->pluck('id');

        if ($adminReadTenantIds->isNotEmpty()) {
            // For cross-tenant duties the acting tenant only assigns *into*, show
            // only the reps explicitly assigned for the acting tenant (by tenant_id column).
            $tenantScopedCurrentUsers = ['current_or_upcoming_users' => function ($q) use ($adminReadTenantIds): void {
                $q->select('users.id', 'name', 'email', 'profile_photo_path', 'profile_photo_focal_point')
                    ->wherePivotIn('tenant_id', $adminReadTenantIds->all())
                    ->withPivot('start_date', 'end_date', 'tenant_id');
            }];

            $crossTenantInstitutions = Institution::select('id', 'name', 'alias', 'tenant_id', 'archived_at', 'is_public')
                ->whereHas('duties.assignableTenants', fn ($q) => $q->whereIn('tenants.id', $adminReadTenantIds))
                ->whereNotIn('id', $institutions->pluck('id'))
                ->with([
                    'tenant:id,shortname',
                    'duties' => function ($query) use ($tenantScopedCurrentUsers, $adminReadTenantIds): void {
                        $query->notArchived()
                            ->whereHas('assignableTenants', fn ($q) => $q->whereIn('tenants.id', $adminReadTenantIds))
                            ->with($tenantScopedCurrentUsers);
                    },
                ])
                ->get();

            $crossTenantInstitutions->each(fn (Institution $i) => $i->setAttribute('is_external', true));

            $institutions = $institutions->concat($crossTenantInstitutions);
        }

        // Get data needed for creating institutions and duties
        $assignableTenants = GetTenantsForUpserts::execute($actor, 'institutions.create.padalinys', $this->authorizer);
        $institutionTypes = InstitutionType::query()->get();
        $managedDutyIds = DutyUserWizardPresenter::managedDutyIds($institutions, $actor);
        $updatableTenantIds = $this->authorizer->tenants($actor, 'duties.update.padalinys')->modelKeys();

        return Inertia::render('Admin/People/DutyUserUpdateWizard', [
            // Immediate data for Step 1
            'institutions' => DutyUserWizardPresenter::institutions($institutions, $managedDutyIds, $adminReadTenantIds->all(), $updatableTenantIds),
            'curatorDutyIds' => DutyUserWizardPresenter::curatorDutyIds($institutions, $managedDutyIds),
            // Data for inline institution creation (small datasets, load immediately)
            'assignableTenants' => $assignableTenants,
            'institutionTypes' => $institutionTypes,
            'assignmentQuotas' => fn () => DutyUserWizardPresenter::assignmentQuotas($institutions, $actor, $this->authorizer),
            // Not optional: a follow-up request that gets lost leaves the picker silently empty.
            'studyPrograms' => function () use ($institutions) {
                $termIds = $institutions->pluck('duties')->collapse()
                    ->pluck('current_or_upcoming_users')->collapse()->pluck('pivot.id');
                $assigned = DB::table('dutiable_study_program')->whereIn('dutiable_id', $termIds)->select('study_program_id');

                return DutyPanelPresenter::studyPrograms(StudyProgram::offered()->orWhereIn('id', $assigned)->get());
            },
            // Step 2: Duty creation (only needed if user wants to create a new duty)
            'dutyTypes' => Inertia::optional(fn () => GetAttachableTypesForDuty::execute()->values()),
        ]);
    }

    /**
     * Batch update users for a duty.
     */
    // Authorized in BatchUpdateDutyUsersRequest: the duty and permission to create users.
    public function batchUpdateUsers(BatchUpdateDutyUsersRequest $request, Duty $duty, SyncImageMedia $images): RedirectResponse
    {
        $validated = $request->validated();
        $actingTenantId = $request->actingTenantId();
        $actor = $request->user();
        $mutation = fn () => DB::transaction(fn () => $this->applyWizardChanges($duty, $actingTenantId, $validated, $actor, $images));

        $couldAffectSelf = ! $actor->isSuperAdmin()
            && collect($validated['user_changes'])
                ->contains(fn (array $change) => $change['user_id'] === $actor->id);

        if ($warning = $this->guardSelfLockout($actor, $couldAffectSelf, $request, $mutation)) {
            return $warning;
        }

        $redirect = ($validated['return_to'] ?? null) === 'curators'
            ? redirect()->route('duties.updateUsersWizard', ['mode' => 'curators', 'tenant' => $duty->institution->tenant_id])
            : redirect()->route('duties.show', $duty);

        return $redirect->with('success', __('dutiables.assign.members_updated'));
    }

    /** @param array<string, mixed> $validated */
    private function applyWizardChanges(Duty $duty, ?int $tenantId, array $validated, User $actor, SyncImageMedia $images): void
    {
        $this->assignments->lockDuty($duty);
        app(EnsureTermsUnchanged::class)->execute($duty, $tenantId, $validated['expected_terms'] ?? []);

        $changes = collect($validated['user_changes'])->groupBy('action', preserveKeys: true);
        $createdUsers = [];
        foreach ($validated['new_users'] ?? [] as $data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
            ]);
            $images->fromValidated($user, 'profile_photo', $data, 'profile_photo_media', $actor);
            $createdUsers[$data['temp_id']] = $user->id;
        }

        $removals = $changes->get('remove', collect());
        $additions = $changes->get('add', collect());
        $memberIds = $removals->concat($additions)->pluck('user_id')
            ->map(fn (string $id) => str_starts_with($id, 'new-') ? ($createdUsers[$id] ?? $id) : $id)->unique()->all();
        $members = User::whereKey($memberIds)->get();

        $this->assignments->auditMemberships(collect([$duty]), $members, function () use ($duty, $tenantId, $removals, $additions, $actor, $images, $createdUsers): void {
            foreach ($removals as $index => $change) {
                $this->removeWizardMember($duty, $tenantId, $change, "user_changes.$index");
            }

            $windows = [];
            foreach ($additions as $index => $change) {
                $userId = $change['user_id'];
                if (str_starts_with($userId, 'new-')) {
                    $userId = $createdUsers[$userId] ?? null;
                    if ($userId === null) {
                        continue;
                    }
                }

                [$term, $addedDays] = $this->addWizardTerm($duty, $tenantId, $userId, $change, "user_changes.$index.end_date");
                $images->fromValidated($term, 'photo', $change, 'photo_media', $actor);
                $windows = [...$windows, ...$addedDays];
            }

            $this->assignments->enforceTenantQuota($duty, $tenantId, $actor, 'user_changes', $windows);
        }, actor: $actor);
    }

    /** @param array<string, mixed> $change */
    private function removeWizardMember(Duty $duty, ?int $tenantId, array $change, string $attribute): void
    {
        if (str_starts_with($change['user_id'], 'new-')) {
            return;
        }

        $terms = $this->assignments->manualTerms($duty->id, $change['user_id'], $tenantId)->notEnded();
        if (! (clone $terms)->exists()) {
            throw ValidationException::withMessages(["$attribute.user_id" => __('dutiables.assign.no_manual_term')]);
        }

        $this->assignments->endTerms($terms, $change['end_date'] ?? null, "$attribute.end_date");
    }

    /**
     * @param  array<string, mixed>  $change
     * @return array{Dutiable, list<array{start_date: string, end_date: string|null}>}
     */
    private function addWizardTerm(Duty $duty, ?int $tenantId, string $userId, array $change, string $attribute): array
    {
        $attributes = Arr::only($change, ['start_date', 'end_date', 'study_program_ids', 'study_degrees', 'languages', 'study_program_note']);
        if (array_key_exists('study_program_note', $attributes)) {
            $attributes['study_program_note'] ??= [];
        }

        // Without a start date, older clients update the running term.
        $existing = isset($attributes['start_date'])
            ? null
            : $this->assignments->wizardTermToEdit($duty, $userId, $tenantId, $change['term_id'] ?? null, lock: true);

        if ($existing === null) {
            $term = $this->assignments->startTerm($duty, $userId, $tenantId, $attributes, audit: false, dateAttribute: $attribute);

            return [$term, [DutiablePeriods::dates($term)]];
        }

        $attributes['start_date'] = $existing->start_date->toDateString();
        $endDate = array_key_exists('end_date', $attributes) ? $attributes['end_date'] : $existing->end_date?->toDateString();
        $this->assignments->validateTermEdit($existing, $attributes['start_date'], $endDate, $tenantId, $attribute);
        $windows = $this->assignments->addedSeatPeriods($existing, null, $endDate, $tenantId);
        $existing->update($attributes);

        return [$existing, $windows];
    }

    #[Authorize('forceDelete', 'duty')]
    public function forceDelete(Duty $duty): RedirectResponse
    {
        return $this->forceDeleteModel($duty);
    }
}
