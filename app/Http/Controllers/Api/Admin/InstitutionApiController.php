<?php

namespace App\Http\Controllers\Api\Admin;

use App\Actions\Cadences\ResolveCadenceWindows;
use App\Actions\Institutions\CreateInstitution;
use App\Enums\AgendaItemTemplate;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Cadences\MeetingCadenceSuggestionRequest;
use App\Http\Requests\StoreInstitutionRequest;
use App\Models\Cadence;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\User;
use App\Services\Cadences\CadencePresenter;
use App\Services\InstitutionRelationService;
use App\Services\Institutions\InstitutionDeactivationService;
use App\Services\Institutions\InstitutionPresenter;
use App\Services\Meetings\PendingAgendaItems;
use App\Services\Meetings\PendingAgendaItemsPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

class InstitutionApiController extends ApiController
{
    #[Authorize('viewArchiveStatus', 'institution')]
    public function status(Institution $institution, InstitutionDeactivationService $deactivation): JsonResponse
    {
        $summary = $deactivation->summary($institution);

        return $this->jsonSuccess([
            ...$institution->only(['is_active', 'is_archived', 'archived_at', 'is_public']),
            'archive' => [
                'endingCount' => $summary['endingCount'],
                'effectiveEndDate' => $summary['effectiveEndDate'],
                'hasSuccessor' => $institution->successors()->exists(),
                'blockers' => [
                    ...array_map(fn (array $term): array => ['kind' => 'term', ...$term], $summary['blockers']),
                    ...array_map(fn (array $meeting): array => ['kind' => 'meeting', ...$meeting], $summary['meetingBlockers']),
                ],
            ],
        ]);
    }

    /** For the meeting wizard, when the body is not among the caller's own: whoever may create its meeting may read it. */
    #[Authorize('createFor', [Meeting::class, 'institution'])]
    public function agendaTemplates(Institution $institution): JsonResponse
    {
        return $this->jsonSuccess(AgendaItemTemplate::schemas($institution->agendaTemplates()));
    }

    #[Authorize('view', 'institution')]
    public function cadenceStarts(Institution $institution): JsonResponse
    {
        return $this->jsonSuccess(CadencePresenter::starts($institution, request()->user()));
    }

    #[Authorize('view', 'institution')]
    public function cadenceFollowers(Institution $institution): JsonResponse
    {
        return $this->jsonSuccess(InstitutionPresenter::cadenceFollowers($institution, request()->user()));
    }

    #[Authorize('createFor', [Meeting::class, 'institution'])]
    public function meetingCadenceSuggestion(MeetingCadenceSuggestionRequest $request, Institution $institution): JsonResponse
    {
        $suggestion = null;

        if ($request->user()->can('update', $institution)) {
            $starts = $institution->cadenceStarts()->get();
            if (($institution->cadence_institution_id === null && $starts->isNotEmpty()) || $institution->cadenceDutyFollowers()->exists() || $institution->cadenceInstitutionFollowers()->exists()) {
                $date = Carbon::parse($request->validated('start_time'))->startOfDay();
                $distance = fn (Cadence $cadence): float => $date->diffInDays($cadence->start_date, absolute: true);
                $shared = ResolveCadenceWindows::shared();
                $cadence = $shared->whereNotIn('id', $starts->pluck('cadence_id'))
                    ->filter(fn (Cadence $cadence): bool => $distance($cadence) <= 120)
                    ->sortBy($distance)
                    ->first(fn (Cadence $cadence): bool => ResolveCadenceWindows::orderedWithStart($shared, $starts, $institution->id, $cadence->id, $date));
                $suggestion = $cadence === null ? null : CadencePresenter::row($cadence);
            }
        }

        return $this->jsonSuccess(['suggested_cadence' => $suggestion]);
    }

    public function pendingAgendaItems(Institution $institution, PendingAgendaItems $pending): JsonResponse
    {
        $viewer = request()->user();
        if (! $pending->canHandle($viewer, $institution)) {
            $this->authorize('view', $institution);
        }

        return $this->jsonSuccess(PendingAgendaItemsPresenter::forInstitution($institution, $viewer));
    }

    #[Authorize('view', 'institution')]
    public function preview(Institution $institution): JsonResponse
    {
        if ($institution->trashed()) {
            $this->authorize('restore', $institution);
        }

        $institution->load([
            'types',
            'duties.current_users',
        ]);

        $meetings = $institution->meetings()
            ->when($institution->trashed(), fn ($query) => $query->withTrashed())
            ->with(['institutions.types', 'agendaItems.votes'])
            ->orderByDesc('start_time')
            ->limit(5)
            ->get();
        $viewer = request()->user();

        return $this->jsonSuccess([
            'types' => $institution->types
                ->map(fn ($type) => [
                    'id' => (string) $type->id,
                    'title' => $type->title,
                ])->values(),
            'last_meetings' => $meetings
                ->map(fn ($meeting) => [
                    'id' => (string) $meeting->id,
                    'title' => $meeting->title,
                    'start_time' => $meeting->start_time->timestamp,
                    'deleted' => $meeting->trashed(),
                    // Seeing the institution does not grant its meetings' records.
                    'outcome' => Gate::forUser($viewer)->allows('view', $meeting) ? $meeting->outcomeSummary($viewer) : null,
                ])->values(),
            'representatives' => $institution->duties
                ->flatMap->current_users
                ->unique('id')
                ->map(fn ($user) => [
                    'id' => (string) $user->id,
                    'name' => $user->name,
                    'profile_photo_path' => $user->profile_photo_path,
                ])->values(),
            'last_representatives' => InstitutionPresenter::lastRepresentatives($institution),
            // Decides what to restore with it; a live institution lists its duties on its page.
            'duties' => $institution->trashed() ? InstitutionPresenter::dutiesInTrashPreview($institution) : [],
            'related_institutions' => app(InstitutionRelationService::class)->summaryFor($institution),
        ]);
    }

    /**
     * Who has held a duty here, for the Nariai popover. Gated like the record page, because the
     * collection also lists public institutions the viewer cannot open.
     */
    #[Authorize('view', 'institution')]
    public function memberTerms(Institution $institution): JsonResponse
    {
        return $this->jsonSuccess($institution->duties()->with('users:id,name')->get()
            ->flatMap(fn (Duty $duty) => $duty->users->map(fn (User $user) => [
                'name' => $user->name,
                'start_date' => $user->pivot->start_date->toDateString(),
                'end_date' => $user->pivot->end_date?->toDateString(),
            ]))
            ->values());
    }

    #[Authorize('create', Institution::class)]
    public function store(StoreInstitutionRequest $request, CreateInstitution $create): JsonResponse
    {
        return $this->jsonCreated([
            'institution' => $create->execute($request->validated(), $request->user()),
        ], $this->entityMessage('created', 'institution'));
    }
}
