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
use App\Services\MeetingCompletionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * @phpstan-import-type PassRules from InstitutionRelationService
 *
 * @phpstan-type Thread array{id: int, comments_count: int}
 * @phpstan-type Row array{id: string, title: string, template: AgendaItemTemplate|null, template_data: array<string, string|null>, origin: array{id: string, name: string}, receiver: array{id: string, name: string}, confirmed_at: string, url: string|null, can_handle: bool, thread: Thread|null}
 * @phpstan-type OpenEntry array{item: AgendaItem, origin: Institution, receiver: Institution, confirmed_at: Carbon|null, handoff: AgendaItemHandoff|null}
 * @phpstan-type Entry array{item: AgendaItem, origin: Institution, receiver: Institution, confirmed_at: Carbon, handoff: AgendaItemHandoff|null}
 * @phpstan-type Received array{status: 'waiting'|'dismissed'|'revising', item: AgendaItem, origin: Institution|null, handoff: AgendaItemHandoff|null}
 */
final readonly class PendingAgendaItems
{
    /** Rule key for items without a template. The engine follows it, but no form accepts it yet (InstitutionPassesRequest). */
    public const string PLAIN = 'plain';

    public const array ITEM_RELATIONS = ['votes', 'meeting.institutions', 'meeting.tenants'];

    public function __construct(private InstitutionRelationService $relations) {}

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

    /** An item without a template is confirmed only to pass it on, never to finish it. */
    public function passesWithoutTemplate(AgendaItem $item): bool
    {
        return $item->template === null && ($item->confirmed_at !== null || $this->receiversIfAdopted($item) !== []);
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
    public function waiting(array $receiverIds, ?array $itemIds = null, bool $onlyUnnotified = false): array
    {
        $rules = array_intersect_key($this->relations->passRules(), array_flip($receiverIds));
        if ($rules === [] || $itemIds === []) {
            return [];
        }

        $items = AgendaItem::query()
            ->where('type', AgendaItemType::Voting)
            ->whereNotNull('confirmed_at')
            ->where(function (Builder $query) use ($rules, $onlyUnnotified): void {
                foreach ($rules as $receiverId => $originRules) {
                    $query->orWhere(fn (Builder $open) => $this->whereOpenFor($open, $receiverId, $originRules, $onlyUnnotified));
                }
            })
            ->whereHas('votes', fn (Builder $query) => $query->where('decision', VoteValue::Positive->value))
            ->when($itemIds !== null, fn (Builder $query) => $query->whereKey($itemIds))
            ->with(['votes:id,agenda_item_id,is_main,decision', 'meeting.institutions', 'meeting.tenants'])
            ->get(['id', 'meeting_id', 'type', 'title', 'public_title', 'is_private', 'template', 'template_data', 'confirmed_at', 'confirmed_by']);

        if ($items->isEmpty()) {
            return [];
        }

        $entries = [];
        foreach ($this->matchingEntries($items, $rules, $onlyUnnotified) as $entry) {
            if ($entry['confirmed_at'] !== null && $this->hasAcceptedDecision($entry['item'])) {
                $entries[] = $entry;
            }
        }

        return $this->oldestFirst($entries);
    }

    /** @return list<OpenEntry> */
    public function entriesOnceConfirmed(AgendaItem $item): array
    {
        $item->loadMissing('meeting.institutions.types', 'votes');
        $meeting = $item->meeting;
        if ($meeting === null || ! app(MeetingCompletionService::class)->itemIsFilled($item, $meeting->requiresStudentPerspective())) {
            return [];
        }

        return $this->hasAcceptedDecision($item) ? $this->entriesFor($item, $meeting) : [];
    }

    /**
     * Known before the vote, so an editor sees where the item goes if it is adopted.
     *
     * @return list<Institution>
     */
    public function receiversIfAdopted(AgendaItem $item): array
    {
        $item->loadMissing('meeting.institutions', 'votes');
        $refused = $item->outcomeVotes()->contains(fn (Vote $vote): bool => $vote->decision !== null && $vote->decision !== VoteValue::Positive->value);
        if ($item->meeting === null || $refused || $item->type !== AgendaItemType::Voting) {
            return [];
        }

        return array_column($this->entriesFor($item, $item->meeting), 'receiver');
    }

    /** @return list<OpenEntry> */
    private function entriesFor(AgendaItem $item, Meeting $meeting): array
    {
        $origins = array_flip($meeting->institutions->modelKeys());
        $rules = array_filter(array_map(
            fn (array $receiverRules): array => array_intersect_key($receiverRules, $origins),
            $this->relations->passRules(),
        ));

        return $rules === [] ? [] : $this->matchingEntries(new Collection([$item]), $rules, false);
    }

    /**
     * @param  Collection<int, AgendaItem>  $items
     * @param  PassRules  $rules
     * @return list<OpenEntry>
     */
    private function matchingEntries(Collection $items, array $rules, bool $onlyUnnotified): array
    {
        $receivers = Institution::query()->with('tenant')->whereKey(array_keys($rules))->orderBy('id')->get();
        $handoffs = AgendaItemHandoff::query()
            ->whereIn('origin_item_id', $items->modelKeys())
            ->whereIn('institution_id', $receivers->modelKeys())
            ->with(['agendaItem:id,meeting_id', 'agendaItem.meeting:id'])
            ->get()->groupBy('origin_item_id');

        $entries = [];
        foreach ($items as $item) {
            if ($item->meeting === null) {
                continue;
            }

            $meetingInstitutions = $item->meeting->institutions;
            $byReceiver = ($handoffs[$item->id] ?? collect())->keyBy('institution_id');

            foreach ($receivers as $receiver) {
                $handoff = $byReceiver->get($receiver->id);
                if ($meetingInstitutions->contains('id', $receiver->id) || $this->isHandled($handoff, $onlyUnnotified)) {
                    continue;
                }

                $origin = $this->matchingOrigin($item, $rules[$receiver->id]);
                if ($origin !== null) {
                    $entries[] = ['item' => $item, 'origin' => $origin, 'receiver' => $receiver, 'confirmed_at' => $item->confirmed_at, 'handoff' => $handoff];
                }
            }
        }

        return $entries;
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
                    $rule->where('template', $template === self::PLAIN ? null : $template)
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
            $origin = $this->matchingOrigin($item, $rules);
            $confirmed = $item->confirmed_at;

            if ($origin !== null && $confirmed !== null && $this->hasAcceptedDecision($item) && $handoff->agendaItem?->meeting === null) {
                $entries[] = ['item' => $item, 'origin' => $origin, 'receiver' => $receiver, 'confirmed_at' => $confirmed, 'handoff' => $handoff];
            }
        }

        return $this->oldestFirst($entries);
    }

    /**
     * One item as the receiving body meets it; `revising` once its confirmation or result was taken back.
     *
     * @return Received|null
     */
    public function received(Institution $receiver, string $itemId): ?array
    {
        // One snapshot: an edit between the check and the read must not show an unconfirmed version.
        return DB::transaction(fn (): ?array => $this->findReceived($receiver, $itemId));
    }

    /** @return Received|null */
    private function findReceived(Institution $receiver, string $itemId): ?array
    {
        $handoff = AgendaItemHandoff::query()
            ->where(['origin_item_id' => $itemId, 'institution_id' => $receiver->id])
            ->with(['agendaItem.meeting', 'originItem' => fn ($query) => $query->with(self::ITEM_RELATIONS)])
            ->first();
        $waiting = $this->waiting([$receiver->id], [$itemId])[0] ?? null;

        if ($waiting !== null) {
            $item = AgendaItem::query()->with(self::ITEM_RELATIONS)->findOrFail($itemId);

            return ['status' => 'waiting', 'item' => $item, 'origin' => $waiting['origin'], 'handoff' => $handoff];
        }

        $meeting = $handoff?->originItem->meeting;
        if ($meeting === null || ($meeting->trashed() && $handoff->agendaItem === null)) {
            return null;
        }

        $dismissed = array_find($this->dismissed($receiver), fn (array $entry): bool => $entry['item']->id === $itemId);

        return [
            'status' => $dismissed === null ? 'revising' : 'dismissed',
            'item' => $handoff->originItem,
            'origin' => $this->sourceInstitution($handoff->originItem, $receiver->id),
            'handoff' => $handoff,
        ];
    }

    public function sourceInstitution(AgendaItem $item, string $receiverId): ?Institution
    {
        return $this->matchingOrigin($item, $this->relations->passRules()[$receiverId] ?? [])
            ?? $item->meeting?->institutions->first();
    }

    /** @param array<string, array<string, array<string, list<string>>>> $rules */
    private function matchingOrigin(AgendaItem $item, array $rules): ?Institution
    {
        $template = $item->template->value ?? self::PLAIN;

        return $item->meeting?->institutions->first(function (Institution $origin) use ($item, $rules, $template): bool {
            $filter = $rules[$origin->id][$template] ?? null;

            return $filter !== null && array_all($filter, fn (array $values, string $field): bool => in_array($item->template_data[$field] ?? null, $values, true));
        });
    }

    private function hasAcceptedDecision(AgendaItem $item): bool
    {
        if ($item->type !== AgendaItemType::Voting || $item->template?->definition()->isFilled($item->template_data ?? []) === false) {
            return false;
        }

        $votes = $item->outcomeVotes();

        return $votes->isNotEmpty() && $votes->every(fn (Vote $vote): bool => $vote->decision === VoteValue::Positive->value);
    }

    /**
     * @param  list<Entry>  $entries
     * @return list<Entry>
     */
    private function oldestFirst(array $entries): array
    {
        usort($entries, fn (array $a, array $b): int => [$a['confirmed_at'], $a['item']->id, $a['receiver']->id] <=> [$b['confirmed_at'], $b['item']->id, $b['receiver']->id]);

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
