<?php

namespace App\Services\Meetings;

use App\Enums\AgendaItemTemplate;
use App\Enums\AgendaItemType;
use App\Enums\VoteValue;
use App\Models\AgendaItemHandoff;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\User;
use App\Models\Vote;
use App\Services\InstitutionRelationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

/**
 * @phpstan-type Row array{id: string, title: string, template: AgendaItemTemplate, template_data: array<string, string|null>, origin: array{id: string, name: string}, receiver: array{id: string, name: string}, decided_at: string, url: string|null}
 * @phpstan-type Entry array{item: AgendaItem, origin: Institution, receiver: Institution, decided_at: Carbon, handoff: AgendaItemHandoff|null}
 */
final class PendingAgendaItems
{
    public const ITEM_RELATIONS = ['votes', 'meeting.institutions', 'meeting.tenants'];

    public function __construct(private readonly InstitutionRelationService $relations) {}

    /** @return list<string> */
    public function receiverIds(): array
    {
        return array_keys($this->relations->passRules());
    }

    /** @param list<string> $receiverIds */
    public function hasRules(array $receiverIds): bool
    {
        return array_intersect_key($this->relations->passRules(), array_flip($receiverIds)) !== [];
    }

    public function canHandle(User $user, Institution $institution): bool
    {
        return Gate::forUser($user)->allows('createFor', [Meeting::class, $institution]);
    }

    /**
     * @param  list<string>  $receiverIds
     * @param  list<string>|null  $itemIds
     * @return list<Entry>
     */
    public function waiting(array $receiverIds, ?array $itemIds = null, ?Carbon $unnotifiedBefore = null): array
    {
        $rules = array_intersect_key($this->relations->passRules(), array_flip($receiverIds));
        if ($rules === [] || $itemIds === []) {
            return [];
        }

        $items = AgendaItem::query()
            ->where('type', AgendaItemType::Voting)
            ->where(function (Builder $query) use ($rules, $unnotifiedBefore): void {
                foreach ($rules as $receiverId => $originRules) {
                    $query->orWhere(fn (Builder $open) => $this->whereOpenFor($open, $receiverId, $originRules, $unnotifiedBefore !== null));
                }
            })
            ->whereHas('votes', fn (Builder $query) => $query->where('decision', VoteValue::Positive->value)
                ->when($unnotifiedBefore !== null, fn (Builder $votes) => $votes->where('updated_at', '<=', $unnotifiedBefore)))
            ->when($itemIds !== null, fn (Builder $query) => $query->whereKey($itemIds))
            ->with(['votes:id,agenda_item_id,is_main,decision,updated_at', 'meeting.institutions', 'meeting.tenants'])
            ->get(['id', 'meeting_id', 'type', 'is_private', 'template', 'template_data']);

        if ($items->isEmpty()) {
            return [];
        }

        $receivers = Institution::query()->with('tenant')->whereKey(array_keys($rules))->orderBy('id')->get();
        $handoffs = AgendaItemHandoff::query()
            ->whereIn('origin_item_id', $items->modelKeys())
            ->whereIn('institution_id', $receivers->modelKeys())
            ->with(['agendaItem:id,meeting_id', 'agendaItem.meeting:id'])
            ->get()->groupBy('origin_item_id');

        $entries = [];
        foreach ($items as $item) {
            $decided = $this->qualifyingDecision($item);
            if ($decided === null || $item->meeting === null || ($unnotifiedBefore !== null && $decided->gt($unnotifiedBefore))) {
                continue;
            }

            $meetingInstitutions = $item->meeting->institutions;
            $byReceiver = ($handoffs[$item->id] ?? collect())->keyBy('institution_id');

            foreach ($receivers as $receiver) {
                $handoff = $byReceiver->get($receiver->id);
                if ($meetingInstitutions->contains('id', $receiver->id) || $this->isHandled($handoff, $unnotifiedBefore !== null)) {
                    continue;
                }

                $origin = $this->matchingOrigin($item, $rules[$receiver->id]);
                if ($origin !== null) {
                    $entries[] = ['item' => $item, 'origin' => $origin, 'receiver' => $receiver, 'decided_at' => $decided, 'handoff' => $handoff];
                }
            }
        }

        return $this->oldestFirst($entries);
    }

    private function isHandled(?AgendaItemHandoff $handoff, bool $countNotified): bool
    {
        return $handoff !== null && ($handoff->dismissed_at !== null
            || $handoff->agendaItem?->meeting !== null
            || ($countNotified && $handoff->notified_at !== null));
    }

    /**
     * Narrows in SQL, so items already handled or outside the rule are not loaded again on every visit.
     *
     * @param  Builder<AgendaItem>  $query
     * @param  array<string, array<string, array<string, list<string>>>>  $originRules
     */
    private function whereOpenFor(Builder $query, string $receiverId, array $originRules, bool $unnotified): void
    {
        $handled = AgendaItemHandoff::query()->select('origin_item_id')->where('institution_id', $receiverId)
            ->where(fn (Builder $handoff) => $handoff->whereNotNull('dismissed_at')
                ->orWhereHas('agendaItem.meeting')
                ->when($unnotified, fn (Builder $notified) => $notified->orWhereNotNull('notified_at')));

        $originsByRule = [];
        foreach ($originRules as $originId => $passes) {
            foreach ($passes as $template => $filter) {
                $key = $template.json_encode($filter);
                $originsByRule[$key] ??= ['template' => $template, 'filter' => $filter, 'origins' => []];
                $originsByRule[$key]['origins'][] = $originId;
            }
        }

        $query->whereNotIn('id', $handled)->where(function (Builder $any) use ($originsByRule): void {
            foreach ($originsByRule as ['template' => $template, 'filter' => $filter, 'origins' => $origins]) {
                $any->orWhere(function (Builder $rule) use ($template, $filter, $origins): void {
                    $rule->where('template', $template)
                        ->whereHas('meeting.institutions', fn (Builder $institutions) => $institutions->whereKey($origins));
                    foreach ($filter as $field => $values) {
                        $rule->whereIn("template_data->{$field}", $values);
                    }
                });
            }
        });
    }

    /**
     * Only items that would wait again if restored: a corrected decision or rule must not keep a name on the list.
     *
     * @return list<Entry>
     */
    public function dismissed(Institution $receiver): array
    {
        $handoffs = AgendaItemHandoff::query()
            ->where('institution_id', $receiver->id)
            ->whereNotNull('dismissed_at')
            ->with(['agendaItem.meeting', 'originItem' => fn ($query) => $query->with(self::ITEM_RELATIONS)])
            ->get();

        $rules = $this->relations->passRules()[$receiver->id] ?? [];
        $entries = [];
        foreach ($handoffs as $handoff) {
            $item = $handoff->originItem;
            $origin = $item === null ? null : $this->matchingOrigin($item, $rules);
            $decided = $item === null ? null : $this->qualifyingDecision($item);

            if ($origin !== null && $decided !== null && $handoff->agendaItem?->meeting === null) {
                $entries[] = ['item' => $item, 'origin' => $origin, 'receiver' => $receiver, 'decided_at' => $decided, 'handoff' => $handoff];
            }
        }

        return $this->oldestFirst($entries);
    }

    public function sourceInstitution(AgendaItem $item, string $receiverId): ?Institution
    {
        return $this->matchingOrigin($item, $this->relations->passRules()[$receiverId] ?? [])
            ?? $item->meeting?->institutions->first();
    }

    /** @param array<string, array<string, array<string, list<string>>>> $rules */
    private function matchingOrigin(AgendaItem $item, array $rules): ?Institution
    {
        $template = $item->template?->value;
        if ($template === null) {
            return null;
        }

        return $item->meeting?->institutions->first(function (Institution $origin) use ($item, $rules, $template): bool {
            $filter = $rules[$origin->id][$template] ?? null;

            return $filter !== null && array_all($filter, fn (array $values, string $field): bool => in_array($item->template_data[$field] ?? null, $values, true));
        });
    }

    private function qualifyingDecision(AgendaItem $item): ?Carbon
    {
        if (! $item->template?->definition()->isFilled($item->template_data ?? [])) {
            return null;
        }

        $votes = $item->outcomeVotes();
        if ($votes->isEmpty() || ! $votes->every(fn (Vote $vote): bool => $vote->decision === VoteValue::Positive->value)) {
            return null;
        }

        $latest = $votes->max('updated_at');

        return $latest instanceof Carbon ? $latest : null;
    }

    /**
     * @param  list<Entry>  $entries
     * @return list<Entry>
     */
    private function oldestFirst(array $entries): array
    {
        usort($entries, fn (array $a, array $b): int => [$a['decided_at'], $a['item']->id, $a['receiver']->id] <=> [$b['decided_at'], $b['item']->id, $b['receiver']->id]);

        return $entries;
    }

    /** @param iterable<AgendaItem> $items */
    public function preloadViewAccess(User $user, iterable $items): void
    {
        /** @var Collection<int, Meeting> $meetings */
        $meetings = new Collection;
        foreach ($items as $item) {
            $meeting = $item->meeting;
            if ($meeting !== null) {
                $item->setRelation('tenants', $meeting->tenants);
                $meetings->put(spl_object_id($meeting), $meeting);
            }
        }

        Meeting::preloadMembershipAtMeetingTime($user, $meetings->values());
    }
}
