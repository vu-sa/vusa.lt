<?php

namespace App\Http\Controllers\Admin;

use App\Actions\GetUserTenantShortnames;
use App\Actions\Meetings\CreateAgendaItems;
use App\Enums\AgendaItemTemplate;
use App\Enums\VoteValue;
use App\Events\RecordUpdated;
use App\Http\Controllers\AdminController;
use App\Http\Requests\EditAgendaItemRequest;
use App\Http\Requests\ReorderAgendaItemsRequest;
use App\Http\Requests\StoreAgendaItemsRequest;
use App\Http\Requests\UpdateAgendaItemRequest;
use App\Http\Resources\ProblemSummaryResource;
use App\Models\Goal;
use App\Models\Institution;
use App\Models\InstitutionType;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\User;
use App\Models\Vote;
use App\Services\AgendaItemPresenter;
use App\Services\LiveRecordChanges;
use App\Services\MeetingCompletionService;
use App\Services\MeetingRepresentativeResolver;
use App\Services\Meetings\MeetingPanelPresenter;
use App\Services\Meetings\PendingAgendaItemsPresenter;
use App\Services\Typesense\MeetingSearchLock;
use App\Support\Experiments\GoalsExperiment;
use App\Support\LiveRecords;
use App\Tasks\Subscribers\MeetingTaskSubscriber;
use Closure;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\LiveProp;
use Inertia\Response as InertiaResponse;

class AgendaItemController extends AdminController
{
    #[Authorize('viewAny', Meeting::class)]
    public function index(Request $request): InertiaResponse
    {
        return Inertia::render('Admin/Representation/IndexAgendaItem', [
            'defaultTenantShortnames' => GetUserTenantShortnames::execute($request->user()),
            'agendaTemplates' => AgendaItemTemplate::schemas(AgendaItemTemplate::cases()),
            'institutionTypes' => InstitutionType::query()->get()->map(fn (InstitutionType $type): array => [
                'id' => $type->id,
                'title' => $type->title,
                'templates' => array_column(Institution::agendaTemplatesForTypes([$type]), 'value'),
            ])->all(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    // Authorized in StoreAgendaItemsRequest: the meeting named in the body.
    public function store(StoreAgendaItemsRequest $request)
    {
        $validatedData = $request->validated();
        $titles = $validatedData['agendaItemTitles'] ?? [];
        $templates = $validatedData['templates'] ?? [];
        $templateData = $validatedData['templateData'] ?? [];
        $selections = $request->handoffSelections();
        $indices = array_keys($titles + $templates);
        sort($indices);

        // Serialised per meeting: two reps adding items at once would otherwise read the same max order.
        app(MeetingSearchLock::class)->run($validatedData['meeting_id'], fn () => DB::transaction(function () use ($request, $selections, $validatedData, $indices, $titles, $templates, $templateData): void {
            CreateAgendaItems::lockOrigins($selections);
            $meeting = Meeting::query()->findOrFail($validatedData['meeting_id']);
            $receivers = $selections === [] ? [] : $meeting->institutions()->pluck('institutions.id')->all();
            $destinations = CreateAgendaItems::destinations($receivers, $selections, $request->user());
            $maxOrder = $meeting->agendaItems()->max('order') ?? 0;
            $rows = [];

            foreach ($indices as $index) {
                $rows["originItemIds.{$index}"] = [
                    'title' => ['lt' => $titles[$index] ?? ''],
                    'template' => $templates[$index] ?? null,
                    'template_data' => $templateData[$index] ?? null,
                    'order' => $maxOrder + $index + 1,
                    'brought_by_students' => $validatedData['broughtByStudentsFlags'][$index] ?? false,
                    'is_private' => $validatedData['privateFlags'][$index] ?? false,
                    'start_time' => $validatedData['startTimes'][$index] ?? null,
                    'end_time' => $validatedData['endTimes'][$index] ?? null,
                ];
            }

            CreateAgendaItems::execute($meeting, $rows, $selections, $destinations);
        }));

        return back()->with(['success' => __('messages.agenda_item.created_many')]);
    }

    /**
     * The agenda item record: outcomes are recorded here directly, text is edited in a sheet.
     *
     * Gated on `view` so coordinators and related-institution viewers can read it and join the
     * discussion; `abilities.update` decides whether the outcome controls are live.
     */
    public function show(Request $request, AgendaItem $agendaItem, MeetingCompletionService $meetingCompletionService)
    {
        // Items of a trashed meeting are kept for its restore, but have no page of their own.
        abort_if($agendaItem->meeting === null, 404);

        $this->authorize('viewSummary', $agendaItem);

        // A public meeting's item outside the user's reach: the item itself, without notes or discussion.
        $readOnly = ! Gate::allows('view', $agendaItem);

        if ($agendaItem->is_private && $readOnly) {
            $meeting = $agendaItem->meeting;
            $meeting->loadMissing(['institutions.types', 'institutions.tenant', 'agendaItems']);

            return Inertia::render('Admin/Representation/ShowAgendaItem', [
                'agendaItem' => AgendaItemPresenter::redacted($agendaItem),
                'siblingAgendaItems' => $meeting->agendaItems->sortBy('order')->map(fn (AgendaItem $item): array => AgendaItemPresenter::publicItem($item)
                )->values()->all(),
                'meetingContext' => $meeting->only(['id', 'title', 'start_time', 'type']),
                'readOnly' => true,
                'isRedacted' => true,
                'meetingAgendaTemplateSchemas' => [],
                'abilities' => ['update' => false, 'delete' => false],
            ]);
        }

        $agendaItem->loadMissing(['votes', 'meeting.institutions.types', 'meeting.institutions.tenant', 'meeting.agendaItems' => function ($query): void {
            $query->orderBy('order')->with(['mainVote', 'votes'])->withCount(['comments' => fn ($query) => $query->notErased()])
                ->withExists(['note as has_notes' => fn ($note) => $note->whereNotNull('notes_html')]);
        }]);

        $meeting = $agendaItem->meeting;

        $missingByItem = collect($meetingCompletionService->missingActions($meeting))
            ->filter(fn (array $action): bool => isset($action['agenda_item_id']))
            ->keyBy('agenda_item_id');

        $siblingAgendaItems = $meeting->agendaItems
            ->map(fn (AgendaItem $item): array => $item->is_private && ! AgendaItemPresenter::canRead($item, $request->user())
                ? AgendaItemPresenter::redacted($item)
                : [
                    'id' => $item->id,
                    'title' => $item->title,
                    'type' => $item->type?->value,
                    'order' => $item->order,
                    'brought_by_students' => (bool) $item->brought_by_students,
                    'main_vote' => $item->mainVote,
                    'comments_count' => $item->comments_count,
                    'has_notes' => (bool) $item->getAttribute('has_notes'),
                    // The previous item's end time seeds this one's start (ShowAgendaItem.vue).
                    'start_time' => $item->start_time,
                    'end_time' => $item->end_time,
                    'missing' => $missingByItem->get((string) $item->getKey()),
                ])
            ->values();

        $channel = new PrivateChannel(LiveRecords::channel('agendaItem', $agendaItem->id));
        $live = fn (Closure $prop): Closure|LiveProp => $readOnly
            ? $prop
            : Inertia::live($prop, on: RecordUpdated::class, channel: $channel, throttle: LiveRecords::THROTTLE);

        return Inertia::render('Admin/Representation/ShowAgendaItem', [
            ...($readOnly ? [] : [
                'handoff' => $live(fn () => PendingAgendaItemsPresenter::handoff($agendaItem, $request->user())),
                'confirmation' => $live(fn () => AgendaItemPresenter::confirmation($agendaItem, $meetingCompletionService, $request->user())),
            ]),
            'agendaItem' => $live(fn () => AgendaItemPresenter::editable($agendaItem, includeTemplateData: ! $readOnly)),
            'siblingAgendaItems' => $live(fn () => $siblingAgendaItems),
            'commentsCount' => (int) ($meeting->agendaItems->firstWhere('id', $agendaItem->id)->comments_count ?? 0),
            'problems' => ProblemSummaryResource::collection(
                $agendaItem->problems()->with(['tenant:id,shortname', 'responsibleUser:id,name'])->orderByDesc('occurred_at')->get()
            )->resolve(),
            'representatives' => MeetingPanelPresenter::representatives(
                app(MeetingRepresentativeResolver::class)->resolve($meeting, withDuties: false)
            ),
            'publicVisibility' => $meeting->publicVisibility(app()->getLocale()),
            'isRedacted' => false,
            'readOnly' => $readOnly,
            'abilities' => [
                'update' => ! $readOnly && Gate::allows('update', $agendaItem),
                'delete' => ! $readOnly && Gate::allows('delete', $agendaItem),
            ],
            // VU SA's own bodies have no separate student position to record.
            'requiresStudentPerspective' => $meeting->requiresStudentPerspective(),
            // Offered to turn a plain item of a templated body into a templated one.
            'meetingAgendaTemplateSchemas' => AgendaItemTemplate::schemas($meeting->agendaTemplates()),
            // Goals pilot: absent outside it, so the page renders exactly as before.
            ...(GoalsExperiment::enabledForUser($request->user()) ? [
                'goalsExperiment' => true,
                'goalLinks' => Inertia::defer(fn (): array => $this->goalLinks($agendaItem, $request->user())),
            ] : []),
        ]);
    }

    /**
     * Goals pilot: the goals this item was logged towards, and those the reader may still add it to.
     *
     * @return array{goals: list<array<string, mixed>>, options: list<array<string, mixed>>}
     */
    private function goalLinks(AgendaItem $agendaItem, User $user): array
    {
        $linked = Goal::query()
            ->whereHas('tenant', fn ($query) => $query->where('goals_enabled', true))
            ->whereHas('steps', fn ($query) => $query->where('agenda_item_id', $agendaItem->id))
            ->with('tenant:id,shortname')
            ->get();

        $summary = fn (Goal $goal): array => [
            'id' => $goal->id,
            'title' => $goal->title,
            'status' => $goal->status->value,
            'tenant' => $goal->tenant->shortname,
            'can_update' => $user->can('update', $goal),
        ];

        return [
            'goals' => $linked->map($summary)->values()->all(),
            'options' => Goal::query()
                ->whereHas('tenant', fn ($query) => $query->where('goals_enabled', true))
                ->whereKeyNot($linked->modelKeys())
                ->with('tenant:id,shortname')
                ->latest()
                ->get()
                ->filter(fn (Goal $goal): bool => $user->can('update', $goal))
                ->map($summary)
                ->values()
                ->all(),
        ];
    }

    /**
     * The old editor URL, kept for links in sent emails and notifications.
     */
    // Authorized in EditAgendaItemRequest: the agenda item must have a meeting.
    public function edit(EditAgendaItemRequest $request, AgendaItem $agendaItem): RedirectResponse
    {
        return redirect()->route('agendaItems.show', [
            'agendaItem' => $agendaItem,
            ...$request->safe()->only(['focus', 'action', 'tab']),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    #[Authorize('update', 'agendaItem')]
    public function update(UpdateAgendaItemRequest $request, AgendaItem $agendaItem)
    {
        $voteIds = app(MeetingSearchLock::class)->run($agendaItem->meeting_id, fn () => DB::transaction(function () use ($request, $agendaItem): ?array {
            // Route binding can predate a template change made by another editor.
            $boundTemplate = $agendaItem->template;
            $agendaItem->refresh();
            abort_if($request->boolean('only_plain') && $agendaItem->template !== null, 409, __('agenda_templates.validation.already_templated'));
            $validated = $request->safe();
            $templateWasRemoved = $boundTemplate !== null && $agendaItem->template === null;
            if (! $templateWasRemoved || ! $validated->has('template_data')) {
                $agendaItem->fill($validated->only('template'));
            }
            $ignored = $request->ignoredTemplateFields($agendaItem->template?->definition());

            $agendaItem->fill($validated->except(['template', 'only_plain', 'votes', 'known_vote_ids', ...$ignored]));

            if (! $validated->has('votes')) {
                $agendaItem->save();

                return null;
            }

            $ids = [];
            AgendaItem::withoutTouching(function () use ($validated, $agendaItem, &$ids): void {
                $agendaItem->touch();
                $ids = $this->syncVotes($agendaItem, $validated['votes'] ?? [], $validated['known_vote_ids'] ?? null);
            });
            app(MeetingTaskSubscriber::class)->refreshAgendaProgress($agendaItem->meeting);

            return $ids;
        }));

        // An editor that is already gone sends its last answers without a page to return to.
        if ($request->wantsJson()) {
            return response()->noContent();
        }

        // Texts save while they are written, with their state beside the field: a toast per pause would be noise.
        $onlyTexts = array_diff(array_keys($request->validated()), ['template_data', 'student_position']) === [];
        $response = $onlyTexts ? back() : back()->with('success', $this->entityMessage('updated', 'agendaItem'));

        // The editor adopts the ids of votes it created, or its next autosave would create them again.
        return $voteIds === null ? $response : $response->with('data', ['voteIds' => $voteIds]);
    }

    /**
     * Sync votes for an agenda item. With `$knownVoteIds`, a vote the editor never saw is kept.
     *
     * @param  list<string>|null  $knownVoteIds
     * @return list<string> the saved vote ids, in payload order
     */
    protected function syncVotes(AgendaItem $agendaItem, array $votes, ?array $knownVoteIds = null): array
    {
        $existingVoteIds = $agendaItem->votes()->pluck('id')->toArray();
        $updatedVoteIds = [];

        // Two people starting the first vote, or a retry after a lost response, record one vote and not two.
        if ($knownVoteIds === [] && count($existingVoteIds) === 1 && count($votes) === 1 && ! isset($votes[0]['id'])) {
            $answers = Arr::only($votes[0], ['is_consensus', 'title', 'student_vote', 'decision', 'student_benefit', 'note']);
            $votes = [['id' => $existingVoteIds[0], ...array_filter($answers, fn (mixed $answer): bool => is_array($answer) ? array_filter($answer) !== [] : filled($answer) && $answer !== false)]];
        }

        foreach ($votes as $voteData) {
            $voteId = $voteData['id'] ?? null;
            if ($voteId !== null) {
                // Update existing vote
                $vote = $agendaItem->votes()->find($voteId);

                abort_if($vote === null, 403, 'Vote does not belong to this agenda item.');

                $vote->update($this->voteChanges($voteData));
                $updatedVoteIds[] = (string) $vote->getKey();
            } else {
                // Create new vote
                $vote = $agendaItem->votes()->create([
                    'is_main' => $voteData['is_main'] ?? false,
                    'is_consensus' => $voteData['is_consensus'] ?? false,
                    'title' => $voteData['title'] ?? null,
                    'student_vote' => $voteData['student_vote'] ?? null,
                    'decision' => $voteData['decision'] ?? null,
                    'student_benefit' => $voteData['student_benefit'] ?? null,
                    'note' => $voteData['note'] ?? null,
                    'order' => $voteData['order'] ?? 0,
                ]);
                $updatedVoteIds[] = (string) $vote->getKey();
            }
        }

        // Delete votes that were removed
        $removable = $knownVoteIds === null ? $existingVoteIds : array_intersect($existingVoteIds, $knownVoteIds);
        $votesToDelete = array_diff($removable, $updatedVoteIds);
        // One model at a time, so each removal is logged in the meeting's history.
        if (! empty($votesToDelete)) {
            $agendaItem->votes()->whereKey($votesToDelete)->get()->each->delete();
        }

        $this->ensureSingleMainVote($agendaItem);

        return $updatedVoteIds;
    }

    /**
     * Only what the editor changed, so two people can record one vote together.
     *
     * @param  array<string, mixed>  $voteData
     * @return array<string, mixed>
     */
    private function voteChanges(array $voteData): array
    {
        $changes = Arr::only($voteData, ['is_main', 'is_consensus', 'title', 'student_vote', 'decision', 'student_benefit', 'note', 'order']);
        foreach (['is_main' => false, 'is_consensus' => false, 'order' => 0] as $field => $default) {
            if (array_key_exists($field, $changes)) {
                $changes[$field] ??= $default;
            }
        }

        // A consensus a colleague marked meanwhile cannot stand beside an answer that contradicts it.
        $contradicts = array_any(['decision', 'student_vote'], fn (string $field): bool => array_key_exists($field, $changes) && $changes[$field] !== VoteValue::Positive->value);

        return $contradicts ? ['is_consensus' => false, ...$changes] : $changes;
    }

    /**
     * Keep at most one main vote whatever the payload said. None is fine: the item's outcome then
     * combines all its votes ({@see AgendaItem::outcomeVotes()}).
     */
    protected function ensureSingleMainVote(AgendaItem $agendaItem): void
    {
        /** @var Collection<int, Vote> $mainVotes */
        $mainVotes = $agendaItem->votes()->where('is_main', true)->orderBy('order')->get();

        $mainVotes->skip(1)->each(fn (Vote $vote) => $vote->update(['is_main' => false]));
    }

    /**
     * Remove the specified resource from storage.
     */
    #[Authorize('delete', 'agendaItem')]
    public function destroy(AgendaItem $agendaItem)
    {
        $meetingId = $agendaItem->meeting_id;
        $agendaItem->delete();

        // Deleted from its own page, `back()` would land on a 404.
        return redirect()->route('meetings.show', $meetingId)
            ->with(['success' => $this->entityMessage('deleted', 'agendaItem')]);
    }

    /**
     * Reorder agenda items for a meeting.
     */
    public function reorder(ReorderAgendaItemsRequest $request)
    {
        $validated = $request->validated();
        $meeting = Meeting::query()->findOrFail($validated['meeting_id']);
        // The meeting's update ability covers the reorder because the relation scopes every row to it.
        $this->authorize('update', $meeting);

        DB::transaction(function () use ($meeting, $validated): void {
            $changed = 0;
            foreach ($validated['agenda_items'] as $item) {
                $changed += $meeting->agendaItems()
                    ->whereKey($item['id'])
                    ->where('order', '<>', $item['order'])
                    ->update(['order' => $item['order']]);
            }

            if ($changed > 0) {
                app(LiveRecordChanges::class)->record('meeting', $meeting->id, $meeting->getConnection());
            }
        });

        return back()->with(['success' => __('messages.order_updated')]);
    }
}
