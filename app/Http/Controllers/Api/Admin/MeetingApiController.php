<?php

namespace App\Http\Controllers\Api\Admin;

use App\Actions\Documents\PendingMeetingDocuments;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Meetings\IndexMeetingPendingDocumentsRequest;
use App\Http\Resources\DocumentRowResource;
use App\Models\Meeting;
use App\Services\AgendaItemPresenter;
use App\Services\Institutions\InstitutionQueries;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Authorize;

class MeetingApiController extends ApiController
{
    /**
     * Unpublished SharePoint files this meeting could link, by title or file name.
     *
     * @route GET /api/v1/admin/meetings/{meeting}/pending-documents
     */
    public function pendingDocuments(IndexMeetingPendingDocumentsRequest $request, Meeting $meeting): JsonResponse
    {
        $search = (string) $request->validated('search');

        $documents = PendingMeetingDocuments::query($meeting, $request->user())
            ->when($search !== '', fn (Builder $query) => $query->where(
                fn (Builder $query) => $query->where('title', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%")
            ))
            ->limit(20)
            ->get();

        return $this->jsonSuccess(DocumentRowResource::collection($documents)->resolve($request));
    }

    /**
     * Lightweight meeting detail used by the admin search preview pane.
     * Returns the agenda items, institutions and representatives that are not
     * carried in the Typesense search document.
     *
     * @route GET /api/v1/admin/meetings/{meeting}/preview
     *
     * @routeName api.v1.admin.meetings.preview
     */
    #[Authorize('view', 'meeting')]
    public function preview(Meeting $meeting): JsonResponse
    {
        if ($meeting->trashed()) {
            $this->authorize('restore', $meeting);
        }

        $meeting->load([
            'institutions',
            'agendaItems' => fn ($query) => $query->orderBy('order')->with('votes'),
        ]);

        return $this->jsonSuccess([
            'outcome' => $meeting->outcomeSummary(request()->user()),
            'institutions' => $meeting->institutions
                ->map(fn ($institution) => [
                    'id' => (string) $institution->id,
                    'name' => $institution->name,
                ])->values(),
            'agenda_items' => $meeting->agendaItems
                ->map(fn ($item) => [
                    'id' => (string) $item->id,
                    ...($item->is_private && ! AgendaItemPresenter::canRead($item, request()->user())
                        ? AgendaItemPresenter::redacted($item)
                        : ['title' => $item->title, 'type' => $item->type?->value, 'decision' => $item->outcomeVote()?->decision, 'student_benefit' => $item->outcomeVote()?->student_benefit]),
                ])->values(),
            // Student representatives whose duty was active at the meeting date
            // (same calculation the meeting show page uses), not all-time members.
            'representatives' => $meeting->getRepresentativesActiveAt()
                ->map(fn ($user) => [
                    'id' => (string) $user->id,
                    'name' => $user->name,
                    'profile_photo_path' => $user->profile_photo_path,
                ])->values(),
        ]);
    }

    /**
     * Timed agenda items for a meeting — feeds the timetable content part's
     * "import from meeting" helper. Only items that carry a start time are returned;
     * the timetable shows nothing for untimed questions.
     *
     * @route GET /api/v1/admin/meetings/{meeting}/agenda-items
     *
     * @routeName api.v1.admin.meetings.agendaItems
     */
    #[Authorize('view', 'meeting')]
    public function agendaItems(Meeting $meeting): JsonResponse
    {
        $meeting->load([
            'agendaItems' => fn ($query) => $query->orderBy('order'),
        ]);

        return $this->jsonSuccess(
            $meeting->agendaItems
                ->filter(fn ($item) => ! $item->is_private && filled($item->start_time))
                ->map(fn ($item) => [
                    'title' => $item->title,
                    'startTime' => $item->start_time,
                    'endTime' => $item->end_time,
                ])
                ->values()
                ->all(),
        );
    }

    /**
     * Get recent meetings for the current user's institutions.
     * Used by NewMeetingModal for quick meeting selection.
     *
     * @route GET /api/v1/admin/meetings/recent
     *
     * @routeName api.v1.admin.meetings.recent
     */
    // Self-scoped, so no policy: only institutions where the caller holds a duty or is a secretary.
    public function recent(Request $request): JsonResponse
    {
        $actor = $request->user();
        $sixMonthsAgo = now()->subMonths(6);
        $userInstitutions = InstitutionQueries::getUserInstitutionsForDashboard($actor, meetingsFrom: $sixMonthsAgo);

        if ($userInstitutions->isEmpty()) {
            return $this->jsonSuccess([]);
        }

        $recentMeetings = $userInstitutions
            ->flatMap(fn ($institution) => $institution->meetings
                ->filter(fn ($meeting) => $meeting->start_time >= $sixMonthsAgo)
                ->map(fn ($meeting) => [
                    'id' => (string) $meeting->id,
                    'title' => $meeting->title,
                    'start_time' => $meeting->start_time->toISOString(),
                    'institution_id' => (string) $institution->id,
                    'institution_name' => $institution->name ?? 'Unknown',
                    'agenda_items' => $meeting->agendaItems->map(fn ($item) => ['title' => AgendaItemPresenter::forUser($item, $actor)['title']])->toArray(),
                ]))
            ->sortByDesc('start_time')
            ->unique('id')
            ->take(10)
            ->values()
            ->toArray();

        return $this->jsonSuccess($recentMeetings);
    }
}
