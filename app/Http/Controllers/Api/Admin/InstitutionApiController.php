<?php

namespace App\Http\Controllers\Api\Admin;

use App\Actions\Institutions\CreateInstitution;
use App\Actions\UpdateInstitution;
use App\Enums\AgendaItemTemplate;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\Admin\UpdateRecordActivityRequest;
use App\Http\Requests\StoreInstitutionRequest;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\User;
use App\Services\InstitutionRelationService;
use App\Services\Institutions\InstitutionDeactivationService;
use App\Services\Meetings\PendingAgendaItems;
use App\Services\Meetings\PendingAgendaItemsPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Support\Facades\Gate;

class InstitutionApiController extends ApiController
{
    #[Authorize('update', 'institution')]
    public function status(Institution $institution, InstitutionDeactivationService $deactivation): JsonResponse
    {
        return $this->jsonSuccess([
            'is_active' => (bool) $institution->is_active,
            'deactivation' => $deactivation->summary($institution),
        ]);
    }

    public function updateStatus(UpdateRecordActivityRequest $request, Institution $institution, UpdateInstitution $update): JsonResponse
    {
        $update->execute($institution, $request->validated(), $request->user());

        return $this->jsonSuccess(['is_active' => (bool) $institution->fresh()->is_active], $this->entityMessage('updated', 'institution'));
    }

    /** For the meeting wizard, when the body is not among the caller's own: whoever may create its meeting may read it. */
    #[Authorize('createFor', [Meeting::class, 'institution'])]
    public function agendaTemplates(Institution $institution): JsonResponse
    {
        return $this->jsonSuccess(AgendaItemTemplate::schemas($institution->agendaTemplates()));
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
        $institution->load([
            'types',
            'duties.current_users',
        ]);

        $meetings = $institution->meetings()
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
