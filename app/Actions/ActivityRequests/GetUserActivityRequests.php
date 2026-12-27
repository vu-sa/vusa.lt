<?php

namespace App\Actions\ActivityRequests;

use App\Enums\InstitutionActivityCampaign;
use App\Models\InstitutionActivityRequest;
use App\Models\User;
use App\Support\ActivityRequests\ActivityRequestHistoryMapper;
use Illuminate\Database\Eloquent\Builder;

class GetUserActivityRequests
{
    public function __construct(
        private readonly ResolveAskableInstitutions $askable,
        private readonly ActivityRequestHistoryMapper $mapper,
    ) {}

    /** @return Builder<InstitutionActivityRequest> */
    private function query(User $recipient, User $viewer): Builder
    {
        return InstitutionActivityRequest::query()->where('recipient_id', $recipient->id)
            ->when(! $viewer->is($recipient), fn (Builder $query) => $query
                ->whereIn('institution_id', $this->askable->query($viewer)->select('id')));
    }

    public function visible(User $recipient, User $viewer): bool
    {
        return $this->query($recipient, $viewer)->exists();
    }

    public function history(User $recipient, User $viewer, int $page = 1): array
    {
        $requests = $this->query($recipient, $viewer)
            ->with([...ActivityRequestHistoryMapper::RELATIONS, 'institution.tenants'])
            ->orderByRaw('CASE WHEN answered_at IS NULL AND resolved_at IS NULL AND expires_at > ? THEN 0 ELSE 1 END', [now()])
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(20, page: max(1, $page));

        $requests->getCollection()
            ->filter(fn (InstitutionActivityRequest $request): bool => $request->isOpen() && $request->campaign_type === InstitutionActivityCampaign::MissingMeetings)
            ->loadMissing(['institution.meetings.agendaItems.votes', 'institution.meetings.institutions.types']);

        $this->mapper->preloadMeetingMembership($requests->getCollection(), $viewer);

        return [
            'data' => $requests->getCollection()->map(fn (InstitutionActivityRequest $request) => $this->mapper->forRecipientHistory($request, $viewer))->all(),
            'page' => $requests->currentPage(),
            'next_page' => $requests->hasMorePages() ? $requests->currentPage() + 1 : null,
        ];
    }
}
