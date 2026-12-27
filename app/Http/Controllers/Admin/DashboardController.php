<?php

namespace App\Http\Controllers\Admin;

use App\Actions\GetFollowedInstitutions;
use App\Actions\GetInstitutionIdsUserServes;
use App\Actions\GetRecentlyEditedRecords;
use App\Actions\GetUpcomingMeetingsForUser;
use App\Enums\InstitutionActivityCampaign;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Requests\ShowAdminHomeRequest;
use App\Models\Calendar;
use App\Models\Form;
use App\Models\Institution;
use App\Models\InstitutionActivityRequest;
use App\Models\Meeting;
use App\Models\News;
use App\Models\Reservation;
use App\Models\Task;
use App\Models\User;
use App\Services\Appearance\HeroPhotos;
use App\Services\InstitutionActivityStatusService;
use App\Services\InstitutionRelationService;
use App\Services\ModelAuthorizer as Authorizer;
use App\Services\RepStatisticsScope;
use App\Services\Reservations\ReservationPresenter;
use App\Services\SeasonTreeHomePresenter;
use App\Settings\FormSettings;
use App\Support\Season;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class DashboardController extends AdminController
{
    use ApiResponses;

    /** "Sekamos institucijos" rows before the list links to the full, filtered collection. */
    public const int FOLLOWED_PREVIEW_COUNT = 5;

    /** Maximum rows in Pradžia's merged "Institucijos" section; open requests are never cut off. */
    public const int HOME_INSTITUTIONS_LIMIT = 5;

    public function __construct(
        public Authorizer $authorizer,
        private readonly InstitutionActivityStatusService $activityStatusService,
    ) {}

    public function index(ShowAdminHomeRequest $request)
    {
        $user = fn () => once(fn () => $request->user());
        $loadUserDuties = fn () => once(function () use ($user) {
            $u = $user();
            $u->loadMissing('current_duties.institution.tenant.primary_institution.media');

            return $u;
        });

        $taskStats = fn () => once(function () use ($user) {
            $counts = Task::openTaskCountsFor($user());

            return [
                'total' => $counts['tasks_count'],
                'overdue' => $counts['overdue_tasks_count'],
                'dueSoon' => $counts['due_soon_tasks_count'],
            ];
        });

        $upcomingTasks = fn () => once(fn () => $this->upcomingTasks($user()));

        $upcomingMeetings = fn () => once(fn () => GetUpcomingMeetingsForUser::execute($user()));

        // These panels share a deferred request to keep the attention queue available first.
        $secondary = 'secondary';

        $homeInstitutions = Inertia::defer(
            fn () => $this->homeInstitutions($user()),
            $secondary,
        );

        $upcomingCalendarEvents = Inertia::defer(
            fn () => $this->upcomingCalendarEvents(),
            $secondary,
        );

        $latestNews = Inertia::defer(
            fn () => $this->latestNews(),
            $secondary,
        );

        $recentlyEdited = Inertia::defer(
            fn () => GetRecentlyEditedRecords::execute($user())->all(),
            $secondary,
        );

        $season = app(Season::class)->current();

        return Inertia::render('Admin/ShowAdminHome', [
            ...($season !== null && Season::decorationsEnabled($user()) ? [
                'seasonTree' => Inertia::defer(fn () => SeasonTreeHomePresenter::summary($season, $user()), 'season'),
            ] : []),
            ...($season === null && Season::decorationsEnabled($user()) ? [
                'seasonCountdown' => fn () => app(Season::class)->countdown(),
            ] : []),
            'pendingInstitutionRequests' => fn () => $this->pendingInstitutionRequests($user()),
            'actionWindowLaunch' => fn () => $request->actionWindowLaunch($user()),
            'taskStats' => fn () => $taskStats(),
            'upcomingTasks' => fn () => $upcomingTasks(),
            'upcomingMeetings' => fn () => $upcomingMeetings()['items'],
            'upcomingMeetingsTotal' => fn () => $upcomingMeetings()['total'],
            'heroImage' => function () use ($loadUserDuties): ?array {
                $photo = app(HeroPhotos::class)->chosenBy($loadUserDuties());

                return $photo === null ? null : ['url' => $photo['url'], 'srcset' => $photo['srcset'], 'focalPoint' => $photo['focalPoint']];
            },
            'homeInstitutions' => $homeInstitutions,
            'upcomingCalendarEvents' => $upcomingCalendarEvents,
            'latestNews' => $latestNews,
            'recentlyEdited' => $recentlyEdited,
            'registrationForms' => fn () => $this->registrationForms($user()),
            'reservationDraft' => fn () => ReservationPresenter::cartSummary($user()),
        ]);
    }

    private function upcomingTasks(User $user): Collection
    {
        return $user->tasks()
            ->whereNull('completed_at')
            ->notFromPastTermOf($user)
            ->where('due_date', '<=', now()->addDays(14))
            ->orderBy('due_date')
            ->orderBy('tasks.id')
            ->with(['taskable' => fn (MorphTo $morphTo) => $morphTo->constrain([
                Institution::class => fn ($query) => $query->select('id', 'name'),
                Meeting::class => fn ($query) => $query->select('id', 'title'),
                Reservation::class => fn ($query) => $query->select('id', 'name'),
                User::class => fn ($query) => $query->select('id', 'name'),
            ])])
            ->take(3)
            ->get()
            ->map(fn (Task $task) => [
                'id' => $task->id,
                'name' => $task->name,
                'due_date' => $task->due_date?->toISOString(),
                'has_timed_deadline' => $task->hasTimedDeadline(),
                'is_overdue' => $task->isOverdue(),
                'taskable_type' => $task->taskable_type ?? '',
                'taskable_id' => $task->taskable_id,
                'taskable' => $task->taskable === null ? null : [
                    'id' => (string) $task->taskable_id,
                    'name' => $task->taskable->getAttribute('title') ?? $task->taskable->getAttribute('name'),
                ],
                'action_type' => $task->action_type?->value,
            ]);
    }

    public function institutionGraph()
    {
        abort_unless($this->authorizer->allows(auth()->user(), 'institutions.read.padalinys'), 403);

        $today = today();
        $institutions = Institution::withCount([
            'users' => fn ($query) => $query
                ->whereDate('dutiables.start_date', '<=', $today)
                ->where(fn ($query) => $query->whereNull('dutiables.end_date')
                    ->orWhereDate('dutiables.end_date', '>=', $today))
                ->select(DB::raw('count(distinct users.id)')),
        ])->get(['id', 'name', 'tenant_id', 'archived_at', 'is_public']);

        $relations = app(InstitutionRelationService::class);
        $graphs = Cache::remember('dashboard:institution-graphs:'.app()->getLocale().':'.InstitutionRelationService::version(), now()->addDay(), fn () => [
            'institutions' => $relations->institutionGraph(),
            'types' => $relations->typeGraph(),
        ]);

        return Inertia::render('Admin/ShowInstitutionGraph', [
            'institutions' => $institutions,
            'institutionRelationships' => $graphs['institutions'],
            'types' => $graphs['types']['nodes'],
            'typeRelationships' => $graphs['types']['edges'],
        ]);
    }

    /**
     * Open activity requests grouped by institution (oldest request first per institution), sent
     * immediately so waiting questions never hide behind a deferred skeleton.
     *
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    private function pendingInstitutionRequests(User $user): array
    {
        $requests = InstitutionActivityRequest::query()
            ->where('recipient_id', $user->id)
            ->open()
            ->whereHas('institution')
            ->with('institution.types')
            ->orderBy('created_at')
            ->orderBy('expires_at')
            ->orderBy('id')
            ->get();

        $requests->where('campaign_type', InstitutionActivityCampaign::MissingMeetings)
            ->loadMissing(['institution.meetings.agendaItems.votes', 'institution.meetings.institutions.types']);

        $items = $requests
            ->groupBy('institution_id')
            ->map(function (Collection $group): ?array {
                /** @var InstitutionActivityRequest $oldest */
                $oldest = $group->first();
                $institution = $oldest->institution;

                if ($institution === null) {
                    return null;
                }

                return [
                    'id' => (string) $institution->id,
                    'name' => $institution->name,
                    'governance_scope' => $institution->governance_scope,
                    'is_active' => ! $institution->isArchived(),
                    'is_archived' => $institution->isArchived(),
                    'archived_at' => $institution->archived_at?->toJSON(),
                    'is_public' => $institution->is_public,
                    'can_record' => false,
                    'is_followed' => false,
                    'activity_request' => [
                        'id' => (string) $oldest->id,
                        'campaign_type' => $oldest->campaign_type->value,
                        'period_start' => $oldest->period_start->toDateString(),
                        'period_end' => $oldest->period_end?->toDateString(),
                        'expires_at' => $oldest->expires_at->toISOString(),
                        'answer_url' => $oldest->answerUrl(),
                        'incomplete_meetings_count' => $oldest->campaign_type === InstitutionActivityCampaign::MissingMeetings
                            ? $oldest->incompleteMeetings()->count()
                            : null,
                        'pending_count' => $group->count(),
                    ],
                ];
            })
            ->filter()
            ->values()
            ->all();

        return [
            'items' => $items,
            'total' => $requests->count(),
        ];
    }

    /**
     * Unified Pradžia "Institucijos" section: pending activity requests (never cut off), own
     * institutions needing attention (overdue, no activity, approaching), then followed institutions,
     * deduplicated by institution id.
     *
     * @return array{items: list<array<string, mixed>>, followedTotal: int, requestsTotal: int}
     */
    private function homeInstitutions(User $user): array
    {
        $pending = $this->pendingInstitutionRequests($user);
        $followedIds = GetFollowedInstitutions::institutionIds($user);
        $followedLookup = $followedIds->flip();

        $requestRows = array_map(
            fn (array $row): array => [
                ...$row,
                'is_followed' => $followedLookup->has($row['id']),
            ],
            $pending['items'],
        );

        $seenIds = array_flip(array_column($requestRows, 'id'));
        $remainingSlots = max(0, self::HOME_INSTITUTIONS_LIMIT - count($requestRows));

        $ownRows = [];
        if ($remainingSlots > 0) {
            $servedIds = collect(GetInstitutionIdsUserServes::execute($user))
                ->map(fn ($id): string => (string) $id)
                ->reject(fn (string $id): bool => isset($seenIds[$id]))
                ->values();

            if ($servedIds->isNotEmpty()) {
                $ownRows = array_slice(
                    $this->institutionsNeedingAttention($servedIds, $followedLookup),
                    0,
                    $remainingSlots,
                );

                foreach ($ownRows as $row) {
                    $seenIds[$row['id']] = true;
                }

                $remainingSlots -= count($ownRows);
            }
        }

        $followedRows = [];
        if ($remainingSlots > 0) {
            $remainingFollowedIds = $followedIds
                ->reject(fn (string $id): bool => isset($seenIds[$id]))
                ->values();

            if ($remainingFollowedIds->isNotEmpty()) {
                $followedRows = $this->followedInstitutionRows($remainingFollowedIds, $remainingSlots);
            }
        }

        return [
            'items' => [...$requestRows, ...$ownRows, ...$followedRows],
            'followedTotal' => $followedIds->count(),
            'requestsTotal' => $pending['total'],
        ];
    }

    /**
     * Institutions whose meeting cadence needs a nudge.
     *
     * @param  Collection<int, string>  $userInstitutionIds
     * @param  Collection<string, int>  $followedLookup
     * @return list<array<string, mixed>>
     */
    private function institutionsNeedingAttention(Collection $userInstitutionIds, Collection $followedLookup): array
    {
        $userInstitutions = $this->activityStatusService->withSummary(Institution::query()
            ->whereIn('id', $userInstitutionIds))
            ->get()
            ->filter(RepStatisticsScope::counts(...));

        return $userInstitutions
            ->map(function (Institution $institution) use ($followedLookup): array {
                $activityStatus = $this->activityStatusService->resolve($institution);

                return [
                    'id' => (string) $institution->id,
                    'name' => $institution->name,
                    'governance_scope' => $institution->governance_scope,
                    'is_active' => ! $institution->isArchived(),
                    'is_archived' => $institution->isArchived(),
                    'archived_at' => $institution->archived_at?->toJSON(),
                    'is_public' => $institution->is_public,
                    'tracks_periodicity' => true,
                    'can_record' => true,
                    'is_followed' => $followedLookup->has((string) $institution->id),
                    ...$activityStatus->toArray(),
                ];
            })
            ->filter(fn (array $status): bool => $status['requires_action'])
            ->sortBy([
                ['priority', 'desc'],
                ['name', 'asc'],
            ])
            ->values()
            ->all();
    }

    /**
     * Followed-only rows with their activity status and last activity, without a record button.
     *
     * @param  Collection<int, string>  $institutionIds
     * @return list<array<string, mixed>>
     */
    private function followedInstitutionRows(Collection $institutionIds, int $limit): array
    {
        return $this->activityStatusService->withSummary(
            Institution::query()
                ->whereKey($institutionIds)
                ->orderBy('name->lt')
                ->limit($limit)
        )
            ->get()
            ->map(function (Institution $institution): array {
                $counted = RepStatisticsScope::counts($institution);
                $activityStatus = $counted ? $this->activityStatusService->resolve($institution)->toArray() : ['status' => null];

                return [
                    'id' => (string) $institution->id,
                    'name' => $institution->name,
                    'governance_scope' => $institution->governance_scope,
                    'is_active' => ! $institution->isArchived(),
                    'is_archived' => $institution->isArchived(),
                    'archived_at' => $institution->archived_at?->toJSON(),
                    'is_public' => $institution->is_public,
                    'tracks_periodicity' => $counted,
                    'can_record' => false,
                    'is_followed' => true,
                    ...$activityStatus,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * The shared registration forms (members, student reps) this user may open, for Sparčioji prieiga.
     *
     * @return array<int, array{key: string, href: string}>
     */
    private function registrationForms(User $user): array
    {
        $formSettings = app(FormSettings::class);
        $configured = array_filter([
            'member' => $formSettings->member_registration_form_id,
            'student_rep' => $formSettings->student_rep_registration_form_id,
        ]);

        if ($configured === []) {
            return [];
        }

        $forms = Form::query()->whereIn('id', $configured)->get()->keyBy('id');

        return collect($configured)
            ->map(fn (string $formId, string $key): ?array => ($form = $forms->get($formId)) !== null && $user->can('view', $form)
                ? ['key' => $key, 'href' => route('forms.show', $form)]
                : null)
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Upcoming published calendar events for Pradžia's events and news list.
     *
     * @return array<int, array<string, mixed>>
     */
    private function upcomingCalendarEvents(): array
    {
        return Calendar::query()
            ->where('is_draft', false)
            ->upcoming()
            ->orderBy('date')
            ->take(3)
            ->get()
            ->map(fn (Calendar $event) => [
                'id' => $event->id,
                'title' => $event->title,
                'date' => $event->date->toISOString(),
                'end_date' => $event->end_date?->toISOString(),
                'is_all_day' => (bool) $event->is_all_day,
                'public_url' => $event->publicUrl(app()->getLocale()),
            ])
            ->all();
    }

    private function latestNews(): array
    {
        return News::query()
            ->where('draft', false)
            ->whereNotNull('publish_time')
            ->where('publish_time', '<=', now())
            ->where('lang', app()->getLocale())
            ->with(['tenant:id,shortname,alias', 'media'])
            ->orderByDesc('publish_time')
            ->take(3)
            ->get()
            ->map(fn (News $news) => [
                'id' => $news->id,
                'title' => $news->title,
                'permalink' => $news->permalink,
                'lang' => $news->lang,
                'publish_time' => $news->publish_time,
                'image' => $news->imageData('image'),
                'public_url' => $news->publicUrl(),
            ])
            ->all();
    }
}
