<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\Admin\ActivityLogIndexRequest;
use App\Http\Resources\ActivityResource;
use App\Models\Activity;
use App\Models\AgendaItemNote;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\Pivots\Dutiable;
use App\Models\Pivots\ReservationResource;
use App\Models\Step;
use App\Models\Vote;
use App\Services\Activity\HideUpcomingHolders;
use App\Services\ActivityChangeFormatter;
use App\Services\AgendaItemPresenter;
use App\Support\Auditables;
use App\Support\MorphMap;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\JsonResponse;

/**
 * Serves a subject's activity-log feed for the ActivityLogViewer frontend.
 * Read follows the same "see it -> audit it" rule as the discussion API
 * (CommentApiController): a change history is strictly weaker information
 * than the record it describes, so it authorizes against the subject's own
 * `view` ability rather than inventing an unseeded `audit` permission.
 */
class ActivityLogApiController extends ApiController
{
    public function __construct(protected ActivityChangeFormatter $formatter, private readonly HideUpcomingHolders $upcomingHolders) {}

    /**
     * Cursor-paginated activity feed for a subject. By default returns the
     * whole tree (see App\Support\ActivityRoots) rooted at the subject;
     * `scope=self` narrows to just the subject's own activities.
     */
    public function index(ActivityLogIndexRequest $request, string $subjectType, string $subjectId): JsonResponse
    {
        $subject = Auditables::resolve($subjectType, $subjectId);

        abort_if($subject === null, 404, 'Auditable subject not found.');

        $this->authorize('view', $subject);

        $scope = $request->validated('scope', 'tree');

        $query = Activity::query()
            ->when(
                $scope === 'self',
                fn ($q) => $q->whereMorphedTo('subject', $subject),
                // Own changes separately: a duty's are rooted at its institution, an agenda item's at its meeting.
                fn ($q) => $q->where(fn ($q) => $q
                    ->whereMorphedTo('subject', $subject)
                    ->orWhere(fn ($q) => $q->beneath($subject))),
            )
            ->when($request->validated('event'), fn ($q, $event) => $q->where('event', $event))
            ->when(
                $request->validated('subject_type'),
                fn ($q, $type) => $q->where('subject_type', MorphMap::alias(Auditables::subjectClassFor($type)))
            )
            ->when($request->validated('causer_id'), fn ($q, $causerId) => $q->where('causer_id', $causerId))
            ->with([
                'causer:id,name,profile_photo_path',
                'subject' => fn (MorphTo $subject) => $subject->morphWith([
                    AgendaItem::class => ['meeting.institutions:id', 'tenants'],
                    Vote::class => ['agendaItem.meeting.institutions:id', 'agendaItem.tenants'],
                    AgendaItemNote::class => ['agendaItem.meeting.institutions:id', 'agendaItem.tenants'],
                    Step::class => ['agendaItem.meeting.institutions:id', 'agendaItem.tenants'],
                    Dutiable::class => ['user:id,name', 'duty.institution'],
                    ReservationResource::class => ['resource'],
                ]),
            ])
            ->orderByDesc('id');

        // cursorPaginate() resolves the current cursor itself from the
        // request's "cursor" query parameter -- no manual decoding needed.
        $activities = $query->cursorPaginate((int) $request->validated('per_page', 25));

        $user = $request->user();
        $entries = collect($activities->items());
        $items = $entries->map(fn (Activity $activity): ?AgendaItem => match (true) {
            $activity->subject instanceof AgendaItem => $activity->subject,
            $activity->subject instanceof Vote, $activity->subject instanceof AgendaItemNote,
            $activity->subject instanceof Step => $activity->subject->agendaItem,
            default => null,
        });

        if (! $user->isSuperAdmin()) {
            /** @var Collection<int, Meeting> $meetings */
            $meetings = new Collection($items
                ->filter(fn (?AgendaItem $item): bool => $item !== null && $item->is_private)
                ->map(fn (AgendaItem $item): ?Meeting => $item->meeting)
                ->filter()->values()->all());
            Meeting::preloadMembershipAtMeetingTime($user, $meetings);
        }

        $visible = $entries->filter(function (Activity $activity, int $index) use ($items, $user): bool {
            if ($activity->subject === null && in_array($activity->subjectClass(), [AgendaItem::class, AgendaItemNote::class, Vote::class, Step::class], true)) {
                return $user->isSuperAdmin();
            }

            $item = $items[$index];

            return $item === null || ! $item->is_private || AgendaItemPresenter::canRead($item, $user);
        })->values();
        $visible = $this->upcomingHolders->hide($visible, $user);

        $this->formatter->prepare($visible);

        return $this->jsonCursorPaginated($activities, ActivityResource::collection($visible), additionalMeta: [
            'has_related' => Activity::query()->beneath($subject)->exists(),
        ]);
    }
}
