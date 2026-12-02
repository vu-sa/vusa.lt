<?php

namespace App\Http\Controllers\Api\Admin;

use App\Actions\ActivityRequests\ResolveActivityRequestRecipients;
use App\Actions\ActivityRequests\ResolveAskableInstitutions;
use App\Actions\ActivityRequests\SendInstitutionActivityRequests;
use App\Enums\InstitutionActivityCampaign;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\ActivityRequests\PreviewInstitutionActivityRequestsRequest;
use App\Models\Institution;
use App\Models\InstitutionCheckIn;
use App\Models\User;
use App\Services\InstitutionActivityStatusService;
use App\Services\RepStatisticsScope;
use App\Support\ActivityRequests\ActivityRequestPlanEntry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Authorize;

/**
 * Feeds the "Paklausti, ar vyko posėdžiai" action window flow: which institutions and people the
 * caller may ask, and who would be emailed for each before they send.
 */
class InstitutionActivityRequestApiController extends ApiController
{
    /**
     * @route GET /api/v1/admin/activity-requests/candidates
     */
    #[Authorize('viewAny', InstitutionCheckIn::class)]
    public function candidates(
        Request $request,
        ResolveAskableInstitutions $askable,
        InstitutionActivityStatusService $statuses,
    ): JsonResponse {
        $institutions = $this->reachable($request, $askable)
            ->with(['types', 'tenant', 'meetings:id,start_time', 'checkIns'])
            ->get();

        $payload = $institutions
            ->map(function (Institution $institution) use ($statuses): array {
                $tracked = RepStatisticsScope::counts($institution);
                $status = $statuses->resolve($institution)->toArray();
                if (! $tracked) {
                    $status['requires_action'] = false;
                    $status['priority'] = 0;
                }

                return [
                    'id' => (string) $institution->id,
                    'name' => is_string($institution->name) ? $institution->name : '',
                    'tenant_id' => $institution->tenant_id,
                    'tenant_shortname' => $institution->tenant?->shortname,
                    'governance_scope' => $institution->governance_scope->value,
                    'tracks_periodicity' => $tracked,
                    'activity_status' => $status,
                ];
            })
            ->sortBy([
                fn (array $a, array $b) => $b['activity_status']['requires_action'] <=> $a['activity_status']['requires_action'],
                fn (array $a, array $b) => $b['tracks_periodicity'] <=> $a['tracks_periodicity'],
                fn (array $a, array $b) => $b['activity_status']['priority'] <=> $a['activity_status']['priority'],
                fn (array $a, array $b) => strcasecmp($a['name'], $b['name']),
            ])
            ->values()
            ->all();

        return $this->jsonSuccess($payload);
    }

    /**
     * @route GET /api/v1/admin/activity-requests/people
     */
    #[Authorize('viewAny', InstitutionCheckIn::class)]
    public function people(Request $request, ResolveAskableInstitutions $askable, ResolveActivityRequestRecipients $recipients): JsonResponse
    {
        return $this->jsonSuccess($recipients->people($this->reachable($request, $askable)
            ->with(['types', 'tenant'])->get(['id', 'name', 'tenant_id'])));
    }

    /** @return Builder<Institution> */
    private function reachable(Request $request, ResolveAskableInstitutions $askable): Builder
    {
        /** @var User $user */
        $user = $request->user();

        return $askable->query($user)->where('is_active', true);
    }

    /**
     * @route POST /api/v1/admin/activity-requests/preview
     */
    public function preview(PreviewInstitutionActivityRequestsRequest $request, SendInstitutionActivityRequests $send): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $plan = $send->plan($request->institutions(), $user, InstitutionActivityCampaign::from($request->validated('campaign_type')), $request->pairs());

        return $this->jsonSuccess(array_map(fn (ActivityRequestPlanEntry $entry): array => $entry->toPreviewArray(), $plan));
    }
}
