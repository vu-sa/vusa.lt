<?php

namespace App\Http\Controllers\Admin;

use App\Actions\AnnounceMeetingInCalendar;
use App\Actions\Cadences\SetMeetingCadenceStart;
use App\Actions\GetRecentlyChangedMeetings;
use App\Actions\GetUserTenantShortnames;
use App\Actions\Meetings\CreateAgendaItems;
use App\Enums\InstitutionScope;
use App\Enums\MeetingType;
use App\Events\MeetingFullyCreated;
use App\Events\RecordUpdated;
use App\Http\Controllers\AdminController;
use App\Http\Requests\AttachMeetingInstitutionRequest;
use App\Http\Requests\IndexMeetingRequest;
use App\Http\Requests\Meetings\DestroyMeetingRequest;
use App\Http\Requests\Meetings\EditMeetingRequest;
use App\Http\Requests\StoreMeetingRequest;
use App\Http\Requests\UpdateMeetingRequest;
use App\Http\Traits\HandlesSoftDeletes;
use App\Http\Traits\HasTanstackTables;
use App\Models\Calendar;
use App\Models\Document;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Services\AgendaItemPresenter;
use App\Services\CheckInService;
use App\Services\InstitutionScopeResolver;
use App\Services\MeetingAccessService;
use App\Services\MeetingCompletionService;
use App\Services\MeetingRepresentativeResolver;
use App\Services\Meetings\MeetingPanelPresenter;
use App\Services\Meetings\MeetingPresenter;
use App\Services\Meetings\PendingAgendaItems;
use App\Services\Meetings\PendingAgendaItemsPresenter;
use App\Services\ModelAuthorizer as Authorizer;
use App\Services\SeasonRewards;
use App\Services\Typesense\MeetingSearchLock;
use App\Support\Archive\ArchiveLock;
use App\Support\LiveRecords;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\LiveProp;

class MeetingController extends AdminController
{
    use HandlesSoftDeletes, HasTanstackTables;

    public function __construct(
        public Authorizer $authorizer,
        private CheckInService $checkInService,
        private MeetingCompletionService $meetingCompletionService,
    ) {}

    /**
     * Display a listing of the resource.
     */
    #[Authorize('viewAny', Meeting::class)]
    public function index(IndexMeetingRequest $request)
    {
        // Live rows come from Typesense (the scoped key carries the authorization) and the trash
        // from api.v1.admin.trash.index, so the page itself needs no rows.
        return Inertia::render('Admin/Representation/IndexMeeting', [
            'deletedCount' => app(MeetingAccessService::class)->trashedMeetings(Meeting::onlyTrashed(), $request->user())->count(),
            'recentlyChanged' => $request->getShowDeleted() ? [] : GetRecentlyChangedMeetings::execute($request->user())->all(),
            'defaultTenantShortnames' => GetUserTenantShortnames::execute($request->user()),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    // Authorized in StoreMeetingRequest: meeting creation and any linked calendar event.
    public function store(StoreMeetingRequest $request)
    {
        $validatedData = $request->validated();
        $selections = $request->handoffSelections();

        DB::beginTransaction();

        try {
            $institution = Institution::query()->lockForUpdate()->findOrFail($validatedData['institution_id']);
            ArchiveLock::authorize($institution);
            CreateAgendaItems::lockOrigins($selections);
            $destinations = CreateAgendaItems::destinations([$validatedData['institution_id']], $selections, $request->user());
            $meetingType = $validatedData['type'] ?? null;

            // Created from an existing announcement: the meeting takes over the event's
            // timing rather than leaving the pair to drift (Meeting::syncCalendarEventTiming
            // then pushes it back, so both ends have to agree from the start).
            $announcement = isset($validatedData['calendar_id'])
                ? Calendar::query()->whereNull('meeting_id')->find($validatedData['calendar_id'])
                : null;

            // An email decision only has a deadline, so the event keeps its own hours, as in MeetingCalendarController.
            $sharesTiming = $announcement !== null && $meetingType !== MeetingType::Email->value;
            $announcedEnd = $sharesTiming ? $announcement->end_date : null;

            $meeting = Meeting::create([
                'start_time' => $validatedData['start_time'],
                'description' => $validatedData['description'] ?? null,
                'type' => $meetingType,
                'end_time' => $announcedEnd?->greaterThan(Carbon::parse($validatedData['start_time'])) ? $announcedEnd : null,
            ]);

            if ($announcement !== null) {
                $announcement->meeting_id = $meeting->id;
                // From here on the meeting owns the timing (Meeting::syncCalendarEventTiming),
                // so the announcement adopts it now rather than drifting until the next edit.
                if ($sharesTiming) {
                    $announcement->date = $meeting->start_time;
                    $announcement->end_date = $meeting->end_time;
                }
                $announcement->save();
            }

            if (isset($validatedData['starts_cadence_id'])) {
                SetMeetingCadenceStart::execute($meeting, $institution, $validatedData['starts_cadence_id']);
            }

            $meeting->attachAudited('institutions', $validatedData['institution_id']);

            // Adjust any overlapping check-ins for this institution
            $meetingDate = Carbon::parse($validatedData['start_time']);
            $this->checkInService->adjustForMeeting($institution, $meetingDate);
            SeasonRewards::forgetTenant($institution->tenant_id);

            $rows = [];
            foreach ($validatedData['agendaItems'] ?? [] as $index => $agendaItemData) {
                $rows["agendaItems.{$index}.origin_item_id"] = [
                    'title' => ['lt' => $agendaItemData['title'] ?? ''],
                    'template' => $agendaItemData['template'] ?? null,
                    'template_data' => $agendaItemData['template_data'] ?? null,
                    'description' => isset($agendaItemData['description']) ? ['lt' => $agendaItemData['description']] : null,
                    'order' => $agendaItemData['order'],
                    'brought_by_students' => $agendaItemData['brought_by_students'] ?? false,
                    'is_private' => $agendaItemData['is_private'] ?? false,
                    'start_time' => $agendaItemData['start_time'] ?? null,
                    'end_time' => $agendaItemData['end_time'] ?? null,
                ];
            }
            CreateAgendaItems::execute($meeting, $rows, $selections, $destinations);

            if ($validatedData['announce_in_calendar'] ?? false) {
                AnnounceMeetingInCalendar::execute($meeting);
            }

            DB::commit();

            // Dispatch event after meeting is fully set up with all relationships
            event(new MeetingFullyCreated($meeting));

            // For Inertia requests (from modal), redirect to meeting show page. The action
            // window can ask to land straight in the bulk agenda dialog, which the show
            // page opens from `?action=add-bulk`.
            $parameters = ['meeting' => $meeting];

            if ($validatedData['open_bulk_agenda'] ?? false) {
                $parameters['action'] = 'add-bulk';
            }

            return redirect()->route('meetings.show', $parameters)->with(['success' => $this->entityMessage('created', 'meeting')]);

        } catch (ValidationException|AuthorizationException $e) {
            DB::rollBack();

            throw $e;
        } catch (\Throwable $e) {
            // \Throwable, not \Exception: a \TypeError (or any other \Error) between
            // beginTransaction() and commit() must still roll back, or the transaction depth
            // leaks for the rest of the process.
            DB::rollBack();

            return back()->withErrors(['general' => $e->getMessage()])->with(['error' => __('messages.meeting.create_failed')]);
        }
    }

    /**
     * Display the specified resource.
     */
    #[Authorize('viewSummary', 'meeting')]
    public function show(Meeting $meeting)
    {
        // Public summaries expose the agenda without internal panels or sibling navigation.
        $readOnly = fn (): bool => once(fn (): bool => ! Gate::allows('view', $meeting));

        $loadMeeting = fn () => once(function () use ($meeting) {
            $meeting->loadMissing([
                'institutions.types',
                'institutions.tenant',
                'agendaItems' => function ($query): void {
                    $query->with('votes')->withCount(['comments' => fn ($query) => $query->notErased()])
                        ->withExists(['note as has_notes' => fn ($note) => $note->whereNotNull('notes_html')])
                        ->orderBy('order');
                },
            ])->loadExists([
                'calendarEvent as calendar_event_exists',
            ]);

            return $meeting;
        });

        $representatives = fn () => once(fn () => app(MeetingRepresentativeResolver::class)->resolve($loadMeeting(), withDuties: false));

        // The primary institution determines the canonical public host.
        $primaryInstitution = fn () => once(fn () => $loadMeeting()->institutions->first());

        $canDelete = fn () => once(fn () => ! $readOnly() && Gate::allows('delete', $meeting));
        $canUpdate = fn () => once(fn () => ! $readOnly() && Gate::allows('update', $meeting));
        $canCreateAgendaItems = fn () => once(fn () => Gate::allows('createFor', [AgendaItem::class, $meeting]));

        $agendaItemAbilities = fn () => once(function () use ($loadMeeting, $readOnly) {
            $m = $loadMeeting();
            $meetingTenants = $m->institutions->pluck('tenant')->filter()->unique('id')->values();
            $m->agendaItems->each(fn (AgendaItem $item) => $item->setRelation('tenants', $meetingTenants)->setRelation('meeting', $m));

            return $m->agendaItems->mapWithKeys(fn (AgendaItem $item): array => [
                (string) $item->getKey() => [
                    'update' => ! $readOnly() && Gate::allows('update', $item),
                    'delete' => ! $readOnly() && Gate::allows('delete', $item),
                ],
            ]);
        });

        $missingActions = fn () => once(fn (): array => collect($this->meetingCompletionService->missingActions($loadMeeting()))
            ->filter(function (array $action) use ($agendaItemAbilities, $canCreateAgendaItems): bool {
                if ($action['type'] === 'agenda_missing') {
                    return $canCreateAgendaItems();
                }

                return $agendaItemAbilities()->get($action['agenda_item_id'], [])['update'] ?? false;
            })
            ->values()
            ->all());

        $receiverIds = $canCreateAgendaItems() ? $meeting->institutions->modelKeys() : [];
        $hasPassRules = $receiverIds !== [] && app(PendingAgendaItems::class)->hasRules($receiverIds);
        $channel = $readOnly() ? null : new PrivateChannel(LiveRecords::channel('meeting', $meeting->id));
        $live = fn (Closure $prop): Closure|LiveProp => $channel === null
            ? $prop
            : Inertia::live($prop, on: RecordUpdated::class, channel: $channel, throttle: LiveRecords::THROTTLE);

        return Inertia::render('Admin/Representation/ShowMeeting', [
            ...($hasPassRules ? ['pendingAgendaItems' => Inertia::defer(fn () => PendingAgendaItemsPresenter::forMeeting($receiverIds, request()->user()))] : []),
            'meeting' => $live(fn () => MeetingPresenter::forShow($loadMeeting(), request()->user(), $readOnly(), $agendaItemAbilities)),
            'readOnly' => fn (): bool => $readOnly(),
            'files' => Inertia::optional(fn () => MeetingPanelPresenter::files($meeting, $readOnly())),
            'filesCount' => fn (): int => $readOnly() ? 0 : $meeting->availableFiles()->count(),
            'representatives' => $live(fn () => MeetingPanelPresenter::representatives($representatives())),
            'abilities' => $live(fn () => MeetingPresenter::abilities(
                $canUpdate(),
                $canDelete(),
                $canDelete() && $meeting->isDiscardable(),
                $canCreateAgendaItems(),
                $canUpdate() && Document::query()->linkableTo($meeting)->manageableBy(request()->user())->exists(),
                $canUpdate() && Gate::allows('create', Document::class),
            )),
            'completion' => $live(fn () => MeetingPresenter::completion(
                $this->completionStatus($loadMeeting(), $readOnly()),
                $missingActions(),
            )),
            'publicVisibility' => $live(fn () => MeetingPresenter::publicVisibility($loadMeeting(), app()->getLocale())),
            'availableInstitutionsForAttach' => Inertia::optional(fn () => $canUpdate()
                ? MeetingPanelPresenter::availableInstitutionsForAttach($meeting, request()->user())
                : []),
            'governanceScope' => fn () => $this->governanceScopeFor($loadMeeting()),
            'recordNavigation' => fn () => $readOnly() || $primaryInstitution() === null ? null : $this->institutionMeetingNavigation($loadMeeting(), $primaryInstitution()),
            'tasks' => Inertia::optional(fn () => $readOnly() ? [] : MeetingPanelPresenter::tasks($meeting)),
            'incompleteTasksCount' => $live(fn () => $readOnly() ? 0 : $meeting->tasks()->whereNull('completed_at')->count()),
            // Without comments the thread waits behind „Pridėti komentarą“.
            'commentsCount' => fn (): int => $readOnly() ? 0 : $meeting->comments()->notErased()->count(),
            // A linked document that is not published reaches only those who may decide on it.
            'documents' => Inertia::optional(fn () => $readOnly() ? [] : MeetingPanelPresenter::documents($meeting, request()->user())),
            'pendingDocuments' => Inertia::optional(fn () => $readOnly() ? [] : MeetingPanelPresenter::pendingDocuments($meeting, request()->user())),
            // Loaded only when "Iš ankstesnio posėdžio" is opened in the add-items sheet.
            'recentAgendas' => Inertia::optional(fn () => $readOnly() ? [] : $this->recentAgendasFor($meeting)),
        ]);
    }

    /** @return 'complete'|'incomplete'|'no_items'|null */
    private function completionStatus(Meeting $meeting, bool $readOnly): ?string
    {
        if ($readOnly && $meeting->agendaItems->contains(fn (AgendaItem $item): bool => $item->is_private)) {
            return null;
        }

        return $this->meetingCompletionService->calculate($meeting);
    }

    /** @return array{position: int, total: int, previousHref: string|null, nextHref: string|null, previousDate: string|null, nextDate: string|null, previousType: MeetingType|null, nextType: MeetingType|null}|null */
    private function institutionMeetingNavigation(Meeting $meeting, Institution $institution): ?array
    {
        $siblings = app(MeetingAccessService::class)->visibleMeetings($institution->meetings()->getQuery(), request()->user());
        $total = (clone $siblings)->count();

        if ($total < 2 || ! (clone $siblings)->whereKey($meeting->getKey())->exists()) {
            return null;
        }

        $beside = fn (string $operator): Builder => (clone $siblings)->where(fn (Builder $query) => $query
            ->where('meetings.start_time', $operator, $meeting->start_time)
            ->orWhere(fn (Builder $same) => $same
                ->where('meetings.start_time', $meeting->start_time)
                ->where('meetings.id', $operator, $meeting->getKey())));
        $columns = ['meetings.id', 'meetings.start_time', 'meetings.type'];
        $previous = $beside('<')->orderByDesc('meetings.start_time')->orderByDesc('meetings.id')->first($columns);
        $next = $beside('>')->orderBy('meetings.start_time')->orderBy('meetings.id')->first($columns);

        return [
            'position' => $beside('<')->count() + 1,
            'total' => $total,
            'previousHref' => $previous === null ? null : route('meetings.show', $previous),
            'nextHref' => $next === null ? null : route('meetings.show', $next),
            'previousDate' => $previous?->start_time->toIso8601String(),
            'nextDate' => $next?->start_time->toIso8601String(),
            'previousType' => $previous?->type,
            'nextType' => $next?->type,
        ];
    }

    /**
     * Earlier agendas of the same institutions, to start a recurring meeting's agenda from.
     *
     * @return list<array{id: string, start_time: string, institution_name: string, agenda_items: list<array{title: string, is_private: bool}>}>
     */
    private function recentAgendasFor(Meeting $meeting): array
    {
        $institutionIds = $meeting->institutions->pluck('id');

        return app(MeetingAccessService::class)->visibleMeetings(Meeting::query(), request()->user())
            ->whereKeyNot($meeting->getKey())
            ->whereHas('institutions', fn ($query) => $query->whereIn('institutions.id', $institutionIds))
            ->whereHas('agendaItems')
            ->with(['institutions:id,name', 'agendaItems' => fn ($query) => $query->orderBy('order')])
            ->latest('start_time')
            ->limit(6)
            ->get()
            ->map(fn (Meeting $recent): array => [
                'id' => (string) $recent->getKey(),
                'start_time' => $recent->start_time->toISOString(),
                'institution_name' => (string) $recent->institutions->first()?->getTranslation('name', app()->getLocale()),
                // Lithuanian: the template refills a new agenda, which is written in Lithuanian.
                'agenda_items' => $recent->agendaItems
                    ->filter(fn (AgendaItem $item): bool => ! $item->is_private || AgendaItemPresenter::canRead($item, request()->user()))
                    ->map(fn (AgendaItem $item): array => [
                        'title' => (string) $item->getTranslation('title', 'lt'),
                        'is_private' => (bool) $item->is_private,
                    ])
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * The scope that decides which vote fields this meeting asks for.
     *
     * A joint VU/VU SA meeting keeps the student perspective, so an external institution wins.
     */
    private function governanceScopeFor(Meeting $meeting): string
    {
        $scopes = $meeting->institutions->map(fn (Institution $institution) => $institution->governance_scope);

        $external = $scopes->first(fn (InstitutionScope $scope) => $scope->isExternal());

        return ($external ?? $scopes->first() ?? InstitutionScopeResolver::DEFAULT)->value;
    }

    /**
     * Meetings are edited on their record page; the URL stays for public edit links and search.
     */
    #[Authorize('update', 'meeting')]
    public function edit(EditMeetingRequest $request, Meeting $meeting): RedirectResponse
    {
        return redirect()->route('meetings.show', [
            'meeting' => $meeting,
            ...$request->safe()->only(['tab', 'action']),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    #[Authorize('update', 'meeting')]
    public function update(UpdateMeetingRequest $request, Meeting $meeting)
    {
        $validated = $request->validated();

        DB::transaction(function () use ($meeting, $validated): void {
            $meeting = Meeting::query()->lockForUpdate()->findOrFail($meeting->id);
            $attributes = Arr::except($validated, ['starts_cadence_id']);
            if (! array_key_exists('starts_cadence_id', $validated)) {
                $meeting->update($attributes);

                return;
            }

            $cadenceId = $validated['starts_cadence_id'];
            // On a joint meeting the institution whose cadence it already begins comes first.
            $institution = $meeting->institutions()
                ->withExists(['cadenceStarts as begins_here' => fn ($starts) => $starts->where('meeting_id', $meeting->id)])
                ->get()->sortByDesc('begins_here')->first();
            if ($institution === null && $cadenceId !== null) {
                throw ValidationException::withMessages(['starts_cadence_id' => __('messages.meeting.institution_required')]);
            }

            // Unlinked before the move, or the beginning would follow the meeting to its new day.
            if ($institution !== null && $cadenceId === null) {
                SetMeetingCadenceStart::execute($meeting, $institution, null);
            }
            $meeting->update($attributes);
            if ($institution !== null && $cadenceId !== null) {
                SetMeetingCadenceStart::execute($meeting, $institution, $cadenceId);
            }
        });

        return back()->with('success', $this->entityMessage('updated', 'meeting'));
    }

    /**
     * Remove the specified resource from storage.
     */
    #[Authorize('delete', 'meeting')]
    public function destroy(DestroyMeetingRequest $request, Meeting $meeting)
    {
        $redirect_url = $request->validated('redirect_to') ?? back()->getTargetUrl();

        // `delete` suffices for a discardable meeting: it holds nothing but what its creator just typed.
        $discarded = app(MeetingSearchLock::class)->run($meeting->id, fn (): bool => DB::transaction(function () use ($meeting): bool {
            $fresh = Meeting::query()->lockForUpdate()->find($meeting->id);

            if ($fresh === null) {
                return false;
            }

            if ($fresh->isDiscardable()) {
                $fresh->forceDelete();

                return true;
            }

            $fresh->delete();

            return false;
        }));

        return redirect($redirect_url)->with('success', $discarded ? __('messages.meeting.discarded') : $this->entityMessage('deleted', 'meeting'));
    }

    #[Authorize('restore', 'meeting')]
    public function restore(Meeting $meeting): RedirectResponse
    {
        return $this->restoreModel($meeting, $this->entityMessage('restored', 'meeting'));
    }

    /**
     * Attach an additional institution to a joint meeting.
     */
    #[Authorize('update', 'meeting')]
    public function attachInstitution(AttachMeetingInstitutionRequest $request, Meeting $meeting): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated, $meeting): void {
            $institution = Institution::query()->lockForUpdate()->findOrFail($validated['institution_id']);
            ArchiveLock::authorize($institution);
            ArchiveLock::authorize($meeting->refresh());
            $meeting->attachAudited('institutions', $institution->id);
            SeasonRewards::forgetTenant($institution->tenant_id);
        });

        return back()->with('success', __('messages.linked'));
    }

    /**
     * Detach an institution from a meeting (joint meeting must keep at least one).
     */
    #[Authorize('update', 'meeting')]
    public function detachInstitution(Meeting $meeting, Institution $institution): RedirectResponse
    {
        $detached = DB::transaction(function () use ($meeting, $institution): bool {
            // Two people removing different institutions at once must not leave the meeting with none.
            $locked = Meeting::query()->lockForUpdate()->findOrFail($meeting->id);

            if ($locked->institutions()->count() <= 1) {
                return false;
            }

            $this->authorize('detachInstitution', [$locked, $institution]);
            $locked->detachAudited('institutions', $institution->id);
            $institution->cadenceStarts()->where('meeting_id', $locked->id)->update(['meeting_id' => null]);

            return true;
        });

        if (! $detached) {
            return back()->with('error', __('messages.meeting.institution_required'));
        }

        SeasonRewards::forgetTenant($institution->tenant_id);

        return back()->with('success', __('messages.unlinked'));
    }

    #[Authorize('forceDelete', 'meeting')]
    public function forceDelete(Meeting $meeting): RedirectResponse
    {
        return $this->forceDeleteModel($meeting);
    }
}
