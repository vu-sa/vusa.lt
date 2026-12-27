<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ActivityRequests\GetInstitutionActivityRequestHistory;
use App\Actions\Archive\ArchiveRecord;
use App\Actions\Archive\UnarchiveRecord;
use App\Actions\GenerateInstitutionAlias;
use App\Actions\GetInstitutionIdsUserServes;
use App\Actions\GetTenantsForUpserts;
use App\Actions\GetUserTenantShortnames;
use App\Actions\Institutions\CreateInstitution;
use App\Actions\Institutions\MergeInstitutions;
use App\Actions\UpdateInstitution;
use App\Http\Controllers\AdminController;
use App\Http\Requests\ActivityRequests\ActivityRequestHistoryRequest;
use App\Http\Requests\IndexInstitutionRequest;
use App\Http\Requests\MergeInstitutionsRequest;
use App\Http\Requests\ReorderDutiesRequest;
use App\Http\Requests\StoreInstitutionRequest;
use App\Http\Requests\UpdateInstitutionRequest;
use App\Http\Traits\HandlesSoftDeletes;
use App\Http\Traits\HasTanstackTables;
use App\Models\Duty;
use App\Models\FileableFile;
use App\Models\Institution;
use App\Models\InstitutionLink;
use App\Models\InstitutionType;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\PublicUrl;
use App\Services\AtstovavimasDashboardService;
use App\Services\InstitutionActivityStatusService;
use App\Services\Institutions\InstitutionDeactivationService;
use App\Services\Institutions\InstitutionPassTemplatesPresenter;
use App\Services\Institutions\InstitutionPresenter;
use App\Services\Meetings\PendingAgendaItems;
use App\Services\Meetings\PendingAgendaItemsPresenter;
use App\Services\ModelAuthorizer as Authorizer;
use App\Services\PostCreateRedirect;
use App\Services\StudyPrograms\ProgramCommitteePresenter;
use App\Settings\AtstovavimasSettings;
use App\Settings\MeetingSettings;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class InstitutionController extends AdminController
{
    use HandlesSoftDeletes, HasTanstackTables;

    public function __construct(
        public Authorizer $authorizer,
        private readonly InstitutionActivityStatusService $activityStatusService,
    ) {}

    /**
     * Display a listing of the resource.
     */
    #[Authorize('viewAny', Institution::class)]
    public function index(IndexInstitutionRequest $request): Response
    {
        // Live rows come from Typesense (the scoped key carries the authorization) and the trash
        // from api.v1.admin.trash.index, so the page itself needs no rows.
        return Inertia::render('Admin/People/IndexInstitution', [
            'statusUpdateScope' => fn () => [
                'all' => request()->user()->isSuperAdmin() || $this->authorizer->scope(request()->user(), 'institutions.update.padalinys')->isAllScope,
                'tenantIds' => $this->authorizer->tenants(request()->user(), 'institutions.update.padalinys')->pluck('id')->values(),
            ],
            'deletedCount' => $this->scopedTrashedCount(Institution::query(), 'tenant', 'institutions.read.padalinys'),
            // Following and own institutions are per user, so the index cannot carry them; the page filters Typesense by these ids.
            'followedInstitutionIds' => $request->user()->followedInstitutions()->pluck('institutions.id')->map(fn ($id): string => (string) $id)->values(),
            'ownInstitutionIds' => GetInstitutionIdsUserServes::execute($request->user()),
            'attentionInstitutionIds' => fn () => $this->attentionInstitutionIds($request),
            'defaultTenantShortnames' => GetUserTenantShortnames::execute($request->user()),
            // Compared with each row's type_ids to offer "Sekti" (InstitutionPolicy::follow).
            'publicMeetingTypeIds' => app(MeetingSettings::class)->getPublicMeetingInstitutionTypeIds()->values(),
        ]);
    }

    /** @return list<string>|null */
    private function attentionInstitutionIds(IndexInstitutionRequest $request): ?array
    {
        if (! $request->boolean('attention')) {
            return null;
        }

        $user = $request->user();
        $tenantIds = array_map(intval(...), $request->validated('attention_tenants'));
        $typeIds = array_map(intval(...), $request->validated('attention_types', []));
        app(AtstovavimasSettings::class)->authorizeInstitutionSelection($user, $tenantIds, $typeIds !== []);

        return app(AtstovavimasDashboardService::class)->tenantInstitutionRows($user, $tenantIds, $typeIds)
            ->where('in_summary', true)
            ->where('activity_status.requires_action', true)
            ->pluck('id')->values()->all();
    }

    /**
     * Show the form for creating a new resource.
     */
    #[Authorize('create', Institution::class)]
    public function create(Request $request)
    {
        Inertia::share('seo.title', __('shell.actions.new_institution.title'));

        return Inertia::render('Admin/People/CreateInstitution', [
            'assignableTenants' => GetTenantsForUpserts::execute($request->user(), 'institutions.create.padalinys', $this->authorizer),
            'aliasBaseUrls' => InstitutionPresenter::aliasBaseUrls($this->authorizer->tenants($request->user(), 'institutions.create.padalinys')),
            'institutionTypes' => InstitutionType::query()->get(),
            'committeeTypeIds' => app(AtstovavimasSettings::class)->studyProgramCommitteeTypeIds(),
            'studyPrograms' => ProgramCommitteePresenter::programOptions($request->user()),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    #[Authorize('create', Institution::class)]
    public function store(StoreInstitutionRequest $request, CreateInstitution $create, PostCreateRedirect $redirect)
    {
        $institution = $create->execute($request->validated(), $request->user());

        return redirect($redirect->url($request->user(), $institution, 'institutions.show', 'viewSummary', 'institutions.index'))
            ->with('success', $this->entityMessage('created', 'institution'));
    }

    /**
     * Display the specified resource.
     */
    // Authorized in ActivityRequestHistoryRequest: the bound institution or user.
    public function show(ActivityRequestHistoryRequest $request, Institution $institution): Response
    {
        // An active institution outside the user's reach opens as its public face: overview,
        // members and (public) meetings — no discussion, files, tasks, relations or management.
        $readOnly = fn (): bool => once(fn () => ! Gate::allows('view', $institution));

        $loadInstitution = fn (): Institution => once(function () use ($institution): Institution {
            $summary = $this->activityStatusService
                ->withSummary(Institution::query()->select('institutions.id')->whereKey($institution->id))
                ->withCount(['duties', 'meetings', 'problems'])
                ->firstOrFail();

            $institution->setRawAttributes([...$institution->getAttributes(), ...$summary->getAttributes()], true);
            $institution->setRelation('types', $summary->types);
            $institution->setRelation('checkIns', $summary->checkIns);
            $institution->loadMissing('tenant:id,shortname', 'duties.'.InstitutionPresenter::DUTY_HOLDERS)
                ->append(['has_public_meetings', 'governance_scope']);

            return $institution;
        });

        $showsMeetings = fn (): bool => once(fn () => ! $readOnly() || $loadInstitution()->has_public_meetings);
        $activityStatus = fn () => once(fn () => $this->activityStatusService->resolve($loadInstitution()));

        $loadMeetings = function (BelongsToMany $query): Collection {
            /** @var Collection<int, Meeting> $meetings */
            $meetings = $query->get();

            foreach ($meetings as $meeting) {
                $meetingTenants = $meeting->tenants;
                $meeting->agendaItems->each(fn (AgendaItem $item) => $item->setRelation('tenants', $meetingTenants));
            }

            return $meetings;
        };

        $meetingQuery = fn () => $institution->meetings()
            ->select(['meetings.id', 'title', 'start_time', 'type', 'meetings.created_at'])
            ->withCount('agendaItems')
            ->with([
                'agendaItems' => fn ($query) => $query->select(['id', 'meeting_id', 'order', 'is_private', 'type', 'template', 'template_data', 'confirmed_at'])->chaperone('meeting'),
                'agendaItems.votes:id,agenda_item_id,is_main,decision,student_vote,student_benefit,is_consensus',
                'institutions:id',
                'tenants',
                'institutions.types:id',
            ])
            ->withExists([
                'availableFiles as protocol_exists' => fn ($query) => $query->where('file_type', FileableFile::TYPE_PROTOCOL),
                'availableFiles as report_exists' => fn ($query) => $query->where('file_type', FileableFile::TYPE_REPORT),
            ])
            ->orderByDesc('start_time');
        $overviewMeetings = fn () => once(fn () => ! $showsMeetings() ? collect() : $loadMeetings($meetingQuery()->where('start_time', '<=', now())->limit(3)));
        $canViewActivityRequests = app(GetInstitutionActivityRequestHistory::class)->visible($institution, $request->user());

        $hasPassRules = app(PendingAgendaItems::class)->hasRules([$institution->id]);

        return Inertia::render('Admin/People/ShowInstitution', [
            'commentsCount' => fn (): int => $readOnly() ? 0 : $institution->comments()->notErased()->count(),
            ...($hasPassRules ? ['pendingAgendaItems' => Inertia::defer(fn () => PendingAgendaItemsPresenter::forInstitution($institution, $request->user()))] : []),
            'institution' => fn () => InstitutionPresenter::forShow($loadInstitution(), $readOnly()),
            'canViewActivityRequests' => $canViewActivityRequests,
            ...($canViewActivityRequests ? ['activityRequests' => Inertia::optional(fn () => InstitutionPresenter::activityRequests($institution, $request->user(), $request->historyPage()))] : []),
            'readOnly' => fn (): bool => $readOnly(),
            'overview' => fn () => InstitutionPresenter::overview($loadInstitution(), $showsMeetings(), $activityStatus(), $overviewMeetings()),
            'files' => Inertia::optional(fn () => $readOnly() ? [] : InstitutionPresenter::files($institution)),
            'committeePrograms' => fn () => ProgramCommitteePresenter::forInstitution($institution, $request->user()),
            'overviewDuties' => fn () => InstitutionPresenter::duties($loadInstitution(), 3, $request->user()->can('update', $institution)),
            'upcomingMeeting' => fn () => $showsMeetings() ? InstitutionPresenter::meetings($loadMeetings($meetingQuery()->where('start_time', '>', now())->reorder('start_time')->limit(1)))[0] ?? null : null,
            'duties' => Inertia::optional(fn () => InstitutionPresenter::duties($institution, withUpcoming: $request->user()->can('update', $institution))),
            'incompleteTasksCount' => fn () => $readOnly() ? 0 : InstitutionPresenter::incompleteTasksCount($institution),
            'tasks' => Inertia::optional(fn () => $readOnly() ? [] : InstitutionPresenter::tasks($institution)),
            'problems' => Inertia::optional(fn () => InstitutionPresenter::problems($institution)),
            'relatedInstitutions' => Inertia::optional(fn () => $readOnly() ? [] : InstitutionPresenter::relatedInstitutions($institution)),
            'institutionLinks' => Inertia::optional(fn () => $readOnly() ? [] : InstitutionPresenter::institutionLinks($institution)),
            'relationKinds' => fn () => InstitutionPresenter::relationKinds($request->user()->can('create', InstitutionLink::class)),
            'passTemplates' => fn () => InstitutionPassTemplatesPresenter::options($request->user()->can('create', InstitutionLink::class)),
            'can' => fn () => InstitutionPresenter::abilities($institution, $request->user(), $readOnly()),
            'management' => Inertia::optional(fn () => $request->user()->can('update', $institution)
                ? InstitutionPresenter::management($institution) : null),
            'assignmentTerms' => Inertia::optional(fn () => $request->user()->can('update', $institution) ? InstitutionPresenter::assignmentTerms($institution) : []),
            'assignmentPicker' => Inertia::optional(fn () => $request->user()->can('update', $institution)
                ? InstitutionPresenter::assignmentPicker($institution, $request->user()) : []),
            'subscription' => fn () => InstitutionPresenter::subscription($institution, $request->user()),
            'isOwn' => fn (): bool => in_array($institution->id, GetInstitutionIdsUserServes::execute($request->user()), true),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    #[Authorize('update', 'institution')]
    public function edit(Request $request, Institution $institution)
    {
        $institution->load('types');

        Inertia::share('seo.title', $institution->name);

        return Inertia::render('Admin/People/EditInstitution', [
            'deactivation' => app(InstitutionDeactivationService::class)->summary($institution),
            'duties' => $institution->duties()->with(InstitutionPresenter::DUTY_HOLDERS)->orderBy('order')->get(['id', 'name', 'order', 'institution_id'])
                ->map(fn (Duty $duty): array => [
                    'id' => $duty->id,
                    'name' => $duty->name,
                    'can_view' => $request->user()->can('view', $duty->setRelation('institution', $institution)),
                    'current_users' => $duty->current_users->map(InstitutionPresenter::member(...))->values(),
                ]),
            'institution' => [
                ...$institution->toFullArray(),
                'image_media' => $institution->imageData('image'),
                'logo_media' => $institution->imageData('logo'),
                'types' => $institution->types->pluck('id'),
                'study_program_ids' => $institution->studyPrograms()->pluck('study_programs.id'),
                'public_url' => $institution->publicUrl('lt'),
                'alias_pinned' => GenerateInstitutionAlias::isPinned($institution),
                'public_urls' => $institution->publicUrls()->get(['id', 'url', 'locale', 'created_at']),
            ],
            'institutionTypes' => InstitutionType::query()->get(),
            'committeeTypeIds' => app(AtstovavimasSettings::class)->studyProgramCommitteeTypeIds(),
            'studyPrograms' => ProgramCommitteePresenter::programOptions($request->user(), $institution),
            'assignableTenants' => GetTenantsForUpserts::execute($request->user(), 'institutions.update.padalinys', $this->authorizer),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    #[Authorize('archive', 'institution')]
    public function archive(Request $request, Institution $institution, ArchiveRecord $action): RedirectResponse
    {
        $action->execute($institution, $request->user());

        return back()->with('success', $this->entityMessage('archived', 'institution'));
    }

    #[Authorize('unarchive', 'institution')]
    public function unarchive(Request $request, Institution $institution, UnarchiveRecord $action): RedirectResponse
    {
        $action->execute($institution, $request->user());

        return back()->with('success', $this->entityMessage('unarchived', 'institution'));
    }

    #[Authorize('update', 'institution')]
    public function update(UpdateInstitutionRequest $request, Institution $institution, UpdateInstitution $update)
    {
        $update->execute($institution, $request->validated(), $request->user());

        return back()->with('success', $this->entityMessage('updated', 'institution'));
    }

    /**
     * Remove the specified resource from storage.
     */
    #[Authorize('delete', 'institution')]
    public function destroy(Institution $institution)
    {
        // check if auth user is from this institution
        if (auth()->user()->institutions->contains($institution)) {
            return back()->with('error', __('messages.institution.cannot_delete_own'));
        }

        $institution->delete();

        return redirect()->route('institutions.index')->with('info', $this->entityMessage('deleted', 'institution'));
    }

    /**
     * Restore the specified resource from storage.
     */
    #[Authorize('restore', 'institution')]
    public function restore(Institution $institution): RedirectResponse
    {
        $response = $this->restoreModel($institution, $this->entityMessage('restored', 'institution'));
        $institution->refresh();

        if ($institution->trashed() || ! request()->user()->can('viewSummary', $institution)) {
            return $response;
        }

        return redirect()->route('institutions.show', $institution);
    }

    /**
     * Remove a legacy public URL (an old alias that still 301-redirects here).
     */
    #[Authorize('update', 'institution')]
    public function destroyPublicUrl(Institution $institution, PublicUrl $publicUrl): RedirectResponse
    {
        $publicUrl->delete();

        return back()->with('info', $this->entityMessage('deleted', 'publicUrl'));
    }

    /**
     * reorderDuties
     * Duties are ordered in the frontend array by the user. The order is saved in the database
     *
     * @return RedirectResponse
     */
    // Authorized in ReorderDutiesRequest: every institution that owns a selected duty.
    public function reorderDuties(ReorderDutiesRequest $request)
    {
        $duties = collect($request->validated('duties'));

        DB::transaction(function () use ($duties): void {
            $dutyModels = Duty::whereIn('id', $duties->pluck('id'))->get()->keyBy('id');

            foreach ($duties as $duty) {
                $dutyModel = $dutyModels->get($duty['id']);

                if ($dutyModel) {
                    $dutyModel->order = $duty['order'];
                    $dutyModel->save();
                }
            }
        });

        return back()->with('success', __('messages.order_updated'));
    }

    #[Authorize('merge', Institution::class)]
    public function mergeInstitutions(MergeInstitutionsRequest $request): RedirectResponse
    {
        $target = MergeInstitutions::execute(
            $request->validated('target_institution_id'),
            $request->validated('source_institution_ids'),
            $request->user(),
        );

        return to_route('institutions.show', $target)->with('success', __('messages.merged'));
    }

    #[Authorize('forceDelete', 'institution')]
    public function forceDelete(Institution $institution): RedirectResponse
    {
        return $this->forceDeleteModel($institution);
    }
}
