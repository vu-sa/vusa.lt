<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AgendaItemTemplate;
use App\Enums\InstitutionRelationKind;
use App\Enums\ResponsibilityScope;
use App\Events\SearchRelationChanged;
use App\Http\Controllers\AdminController;
use App\Http\Requests\IndexTypeRequest;
use App\Http\Requests\InstitutionTypeRequest;
use App\Http\Requests\SyncTypeModelsRequest;
use App\Http\Traits\ArchivesRecords;
use App\Http\Traits\HandlesSoftDeletes;
use App\Http\Traits\HasTanstackTables;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\InstitutionType;
use App\Models\InstitutionTypeLink;
use App\Models\ResponsibilityGrant;
use App\Services\InstitutionRelationService;
use App\Services\Institutions\InstitutionPassTemplatesPresenter;
use App\Support\Activity\RelationLog;
use App\Support\MorphMap;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Inertia\Inertia;
use Inertia\Response;

class InstitutionTypeController extends AdminController
{
    use ArchivesRecords, HandlesSoftDeletes, HasTanstackTables;

    #[Authorize('viewAny', InstitutionType::class)]
    public function index(IndexTypeRequest $request): Response
    {
        // A short list sent whole: the collection searches, sorts and filters it in the browser.
        $types = InstitutionType::query()
            ->when($request->getShowDeleted(), fn ($query) => $query->onlyTrashed())
            ->orderBy('id')
            ->get();

        return Inertia::render('Admin/Taxonomies/IndexDomainTypes', [
            'typeKind' => 'institutionType',
            'types' => $this->appendForceDeleteBlockedReason($types, $request)->values(),
            'deletedCount' => InstitutionType::onlyTrashed()->count(),
            'abilities' => [
                'update' => $request->user()->can('update', new InstitutionType),
                'delete' => $request->user()->can('delete', new InstitutionType),
                'restore' => $request->user()->can('restore', new InstitutionType),
            ],
        ]);
    }

    #[Authorize('create', InstitutionType::class)]
    public function create(): Response
    {
        return Inertia::render('Admin/Taxonomies/CreateType', [
            'typeKind' => 'institutionType',
            'contentTypes' => InstitutionType::select('id', 'title', 'parent_id')->notArchived()->get(),
            'agendaTemplates' => AgendaItemTemplate::schemas(AgendaItemTemplate::cases()),
        ]);
    }

    // Authorized in InstitutionTypeRequest: the ability depends on the route.
    public function store(InstitutionTypeRequest $request): RedirectResponse
    {
        $type = InstitutionType::query()->create(
            $request->safe()->only('title', 'short_name', 'description', 'parent_id', 'slug', 'extra_attributes')
        );

        return redirect()->route('institutionTypes.show', $type)
            ->with('success', $this->entityMessage('created', 'institutionType'));
    }

    #[Authorize('view', 'type')]
    public function show(InstitutionType $type): Response
    {
        $responsibleDuties = [];

        foreach (ResponsibilityGrant::query()
            ->where('scope_type', ResponsibilityScope::InstitutionType)
            ->where('scope_id', (string) $type->id)
            ->where('grantee_type', MorphMap::alias(Duty::class))
            ->with(['grantee:id,name', 'role'])
            ->get() as $grant) {
            $duty = $grant->grantee;

            if (! $duty instanceof Duty) {
                continue;
            }

            $responsibleDuties[] = [
                'id' => $grant->id,
                'duty_id' => $grant->grantee_id,
                'duty' => (string) $duty->name,
                'label' => $grant->role->displayTitle(),
            ];
        }

        $canManageLinks = ! $type->isArchived() && (auth()->user()?->can('create', InstitutionTypeLink::class) ?? false);

        $type->load([
            'parent:id,title',
            'institutions' => fn ($query) => $query->select('id', 'name'),
        ]);

        return Inertia::render('Admin/Taxonomies/ShowType', [
            'typeKind' => 'institutionType',
            'contentType' => $type->toFullArray(),
            'attachedModels' => $type->institutions->map(fn ($model): array => [
                'id' => $model->getKey(),
                'name' => $model->getAttribute('name'),
            ])->values(),
            'modelOptions' => Inertia::optional(fn () => Institution::query()->select(['id', 'name'])->with('tenants')->orderBy('name')->get()),
            // Duties responsible for every institution of this type (e.g. VU Senatas → CB coordinator).
            'responsibleDuties' => $responsibleDuties,
            'typeLinks' => app(InstitutionRelationService::class)->typeLinksOf($type),
            'relationKinds' => fn () => $canManageLinks ? InstitutionRelationKind::options() : [],
            'passTemplates' => fn () => InstitutionPassTemplatesPresenter::options($canManageLinks),
            'typeOptions' => fn () => $canManageLinks
                ? InstitutionType::query()->notArchived()->orderBy('id')->get(['id', 'title', 'parent_id'])
                    ->map(fn (InstitutionType $option) => ['id' => (string) $option->id, 'name' => $option->title, 'parent_id' => $option->parent_id === null ? null : (string) $option->parent_id])
                    ->values()
                : [],
            'can' => [
                'update' => auth()->user()?->can('update', $type) ?? false,
                'unarchive' => $type->isArchived() && (auth()->user()?->can('unarchive', $type) ?? false),
                'delete' => auth()->user()?->can('delete', $type) ?? false,
                'manageLinks' => $canManageLinks,
            ],
        ]);
    }

    #[Authorize('update', 'type')]
    public function edit(InstitutionType $type): Response
    {
        return Inertia::render('Admin/Taxonomies/EditType', [
            'typeKind' => 'institutionType',
            'contentType' => $type->toFullArray(),
            'contentTypes' => InstitutionType::select('id', 'title', 'parent_id')
                ->where(fn ($query) => $query->whereNull('archived_at')->orWhere('id', $type->parent_id))->get(),
            'agendaTemplates' => AgendaItemTemplate::schemas(AgendaItemTemplate::cases()),
        ]);
    }

    // Authorized in InstitutionTypeRequest: the ability depends on the route.
    public function update(InstitutionTypeRequest $request, InstitutionType $type): RedirectResponse
    {
        $type->update($request->safe()->only('title', 'short_name', 'description', 'parent_id', 'slug', 'extra_attributes'));

        return back()->with('success', $this->entityMessage('updated', 'institutionType'));
    }

    // Authorized in SyncTypeModelsRequest: the bound duty or institution type.
    public function syncModels(SyncTypeModelsRequest $request, InstitutionType $type): RedirectResponse
    {
        $changes = $type->institutions()->sync($request->validated('models'));

        $item = [['id' => (string) $type->id, 'label' => $type->title]];

        Institution::query()->whereKey(array_merge($changes['attached'], $changes['detached']))
            ->each(function (Institution $institution) use ($changes, $item): void {
                $added = in_array($institution->id, $changes['attached'], true);
                RelationLog::record($institution, 'types', attached: $added ? $item : [], detached: $added ? [] : $item);
                SearchRelationChanged::dispatch($institution, 'types');
            });

        return back()->with('success', $this->entityMessage('updated', 'institutionType'));
    }

    #[Authorize('delete', 'type')]
    public function destroy(InstitutionType $type): RedirectResponse
    {
        if ($reason = $type->deleteBlockedReason()) {
            return back()->with('error', $reason);
        }

        $type->delete();

        return redirect()->route('institutionTypes.index')
            ->with('success', $this->entityMessage('deleted', 'institutionType'));
    }

    #[Authorize('restore', 'type')]
    public function restore(InstitutionType $type): RedirectResponse
    {
        return $this->restoreModel($type, $this->entityMessage('restored', 'institutionType'));
    }

    #[Authorize('forceDelete', 'type')]
    public function forceDelete(InstitutionType $type): RedirectResponse
    {
        return $this->forceDeleteModel($type);
    }

    #[Authorize('archive', 'type')]
    public function archive(InstitutionType $type): RedirectResponse
    {
        return $this->archiveModel($type, 'institutionType', route('institutionTypes.edit', $type), route('institutionTypes.show', $type));
    }

    #[Authorize('unarchive', 'type')]
    public function unarchive(InstitutionType $type): RedirectResponse
    {
        return $this->unarchiveModel($type, 'institutionType');
    }
}
