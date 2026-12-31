<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Responsibilities\AssignableDutyTypes;
use App\Http\Controllers\AdminController;
use App\Http\Requests\DutyTypeRequest;
use App\Http\Requests\IndexTypeRequest;
use App\Http\Requests\SyncTypeModelsRequest;
use App\Http\Traits\ArchivesRecords;
use App\Http\Traits\HandlesSoftDeletes;
use App\Http\Traits\HasTanstackTables;
use App\Models\Duty;
use App\Models\DutyType;
use App\Models\ResponsibilityGrant;
use App\Models\Role;
use App\Services\ModelAuthorizer;
use App\Support\Activity\RelationLog;
use App\Support\MorphMap;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Inertia\Inertia;
use Inertia\Response;

class DutyTypeController extends AdminController
{
    use ArchivesRecords, HandlesSoftDeletes, HasTanstackTables;

    #[Authorize('viewAny', DutyType::class)]
    public function index(IndexTypeRequest $request): Response
    {
        // A short list sent whole: the collection searches, sorts and filters it in the browser.
        $types = DutyType::query()
            ->when($request->getShowDeleted(), fn ($query) => $query->onlyTrashed())
            ->orderBy('id')
            ->get();

        return Inertia::render('Admin/Taxonomies/IndexDomainTypes', [
            'typeKind' => 'dutyType',
            'types' => $this->appendForceDeleteBlockedReason($types, $request)->values(),
            'deletedCount' => DutyType::onlyTrashed()->count(),
            'abilities' => [
                'update' => $request->user()->can('update', new DutyType),
                'delete' => $request->user()->can('delete', new DutyType),
                'restore' => $request->user()->can('restore', new DutyType),
            ],
        ]);
    }

    #[Authorize('create', DutyType::class)]
    public function create(): Response
    {
        return Inertia::render('Admin/Taxonomies/CreateType', [
            'typeKind' => 'dutyType',
            'contentTypes' => DutyType::select('id', 'title', 'parent_id')->notArchived()->get(),
        ]);
    }

    // Authorized in DutyTypeRequest: the ability depends on the route.
    public function store(DutyTypeRequest $request): RedirectResponse
    {
        $type = DutyType::query()->create(
            $request->safe()->only('title', 'description', 'parent_id')
        );

        return redirect()->route('dutyTypes.show', $type)
            ->with('success', $this->entityMessage('created', 'dutyType'));
    }

    #[Authorize('view', 'type')]
    public function show(DutyType $type): Response
    {
        $type->load([
            'parent:id,title',
            'duties' => fn ($query) => $query->select('id', 'name', 'institution_id')->with('institution:id,name'),
        ]);

        // A type's duties also receive what its ancestors are given.
        $grants = ResponsibilityGrant::query()
            ->where('grantee_type', MorphMap::alias(DutyType::class))
            ->whereIn('grantee_id', array_map(strval(...), DutyType::withAncestorIds([$type->id]) ?: [$type->id]))
            ->with(['role', 'scope', 'grantee'])
            ->get()
            ->sortBy(fn (ResponsibilityGrant $grant): string => ((string) $grant->grantee_id === (string) $type->id ? '0' : '1').$grant->role->displayTitle());

        $actor = request()->user();
        $canManageAssignments = $actor->can('update', $type)
            && AssignableDutyTypes::allowsChanges($actor, [], [$type->id])
            && collect(['duties.update.*', 'duties.update.padalinys', 'duties.update.own'])
                ->contains(fn (string $permission): bool => app(ModelAuthorizer::class)->allows($actor, $permission));

        return Inertia::render('Admin/Taxonomies/ShowType', [
            'typeKind' => 'dutyType',
            'contentType' => [
                ...$type->withoutRelations()->toFullArray(),
                'parent' => $type->parent?->toFullArray(),
            ],
            'responsibilityGrants' => $grants->map(fn (ResponsibilityGrant $grant): array => [
                'id' => $grant->id,
                'inherited_from' => (string) $grant->grantee_id === (string) $type->id || ! $grant->grantee instanceof DutyType ? null : [
                    'title' => (string) $grant->grantee->getTranslation('title', app()->getLocale()),
                    'href' => route('dutyTypes.show', $grant->grantee),
                ],
                'title' => $grant->role->displayTitle(),
                'description' => $grant->role->displayDescription(),
                'href' => $actor->can('view', $grant->role) ? route('responsibilities.show', $grant->role) : null,
                ...$grant->scopePayload(),
                'needs_scope' => $grant->needsScope(),
            ])->values(),
            'attachedModels' => $type->duties->map(fn (Duty $duty): array => [
                'id' => $duty->id,
                'name' => (string) $duty->getTranslation('name', app()->getLocale()),
                'institution' => $duty->institution?->getTranslation('name', app()->getLocale()),
            ])->sortBy([['name', 'asc'], ['institution', 'asc']])->values(),
            'modelOptions' => Inertia::optional(fn () => $canManageAssignments
                ? Duty::query()->with(['tenants', 'institution'])->get()
                    ->map(fn (Duty $duty): array => [
                        'id' => $duty->id, 'name' => (string) $duty->getTranslation('name', app()->getLocale()),
                        'institution' => $duty->institution?->getTranslation('name', app()->getLocale()),
                        'can_change' => $actor->can('update', $duty),
                    ])
                    ->filter(fn (array $duty): bool => $duty['can_change'] || $type->duties->contains('id', $duty['id']))
                    ->sortBy([['name', 'asc'], ['institution', 'asc']])->values()
                : []),
            'responsibleDuties' => [],
            'can' => [
                'update' => auth()->user()?->can('update', $type) ?? false,
                'unarchive' => $type->isArchived() && (auth()->user()?->can('unarchive', $type) ?? false),
                'delete' => auth()->user()?->can('delete', $type) ?? false,
                'manageAssignments' => $canManageAssignments,
                'manageResponsibilities' => $actor->can('viewAny', Role::class),
            ],
        ]);
    }

    #[Authorize('update', 'type')]
    public function edit(DutyType $type): Response
    {
        return Inertia::render('Admin/Taxonomies/EditType', [
            'typeKind' => 'dutyType',
            'contentType' => $type->toFullArray(),
            'contentTypes' => DutyType::select('id', 'title', 'parent_id')
                ->where(fn ($query) => $query->whereNull('archived_at')->orWhere('id', $type->parent_id))->get(),
        ]);
    }

    // Authorized in DutyTypeRequest: the ability depends on the route.
    public function update(DutyTypeRequest $request, DutyType $type): RedirectResponse
    {
        $type->update($request->safe()->only('title', 'description', 'parent_id'));

        return back()->with('success', $this->entityMessage('updated', 'dutyType'));
    }

    // Authorized in SyncTypeModelsRequest: the bound duty or institution type.
    public function syncModels(SyncTypeModelsRequest $request, DutyType $type): RedirectResponse
    {
        $changes = $type->duties()->sync([
            ...$request->validated('models'),
            ...$type->duties()->onlyTrashed()->pluck('duties.id')->all(),
        ]);
        $item = [['id' => (string) $type->id, 'label' => $type->title]];

        Duty::query()->whereKey(array_merge($changes['attached'], $changes['detached']))
            ->each(function (Duty $duty) use ($changes, $item): void {
                $added = in_array($duty->id, $changes['attached'], true);
                RelationLog::record($duty, 'types', attached: $added ? $item : [], detached: $added ? [] : $item);
            });

        return back()->with('success', $this->entityMessage('updated', 'dutyType'));
    }

    #[Authorize('delete', 'type')]
    public function destroy(DutyType $type): RedirectResponse
    {
        if ($reason = $type->deleteBlockedReason()) {
            return back()->with('error', $reason);
        }

        $type->delete();

        return redirect()->route('dutyTypes.index')
            ->with('success', $this->entityMessage('deleted', 'dutyType'));
    }

    #[Authorize('restore', 'type')]
    public function restore(DutyType $type): RedirectResponse
    {
        return $this->restoreModel($type, $this->entityMessage('restored', 'dutyType'));
    }

    #[Authorize('forceDelete', 'type')]
    public function forceDelete(DutyType $type): RedirectResponse
    {
        return $this->forceDeleteModel($type);
    }

    #[Authorize('archive', 'type')]
    public function archive(DutyType $type): RedirectResponse
    {
        return $this->archiveModel($type, 'dutyType', route('dutyTypes.edit', $type), route('dutyTypes.show', $type));
    }

    #[Authorize('unarchive', 'type')]
    public function unarchive(DutyType $type): RedirectResponse
    {
        return $this->unarchiveModel($type, 'dutyType');
    }
}
