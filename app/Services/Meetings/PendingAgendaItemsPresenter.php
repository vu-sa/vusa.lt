<?php

namespace App\Services\Meetings;

use App\Enums\AgendaItemTemplate;
use App\Enums\InstitutionScope;
use App\Models\AgendaItemHandoff;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\User;
use App\Services\AgendaItemPresenter;
use App\Services\InstitutionScopeResolver;
use App\Support\AgendaTemplates\AgendaTemplateDefinition;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Gate;

/**
 * @phpstan-import-type Person from AgendaItemPresenter
 * @phpstan-import-type Row from PendingAgendaItems
 * @phpstan-import-type Entry from PendingAgendaItems
 * @phpstan-import-type Thread from PendingAgendaItems
 * @phpstan-import-type AgendaTemplateSchema from AgendaTemplateDefinition
 * @phpstan-import-type Received from PendingAgendaItems
 *
 * @phpstan-type SharedPosition list<array{label: string, value: string}>
 * @phpstan-type From array{institution: string, members: list<Person>, meeting_date: string, decision: string|null, student_vote: string|null, student_position: SharedPosition, url: string|null, thread: Thread|null}
 * @phpstan-type To array{institution: string, members: list<Person>, status: 'waiting'|'dismissed'|'listed'|'revising', meeting_date: string|null, decision: string|null, url: string|null, notified_at: string|null, thread: Thread|null}
 */
final class PendingAgendaItemsPresenter
{
    /** @return array{items: list<Row>, dismissed: list<Row>, schemas: list<AgendaTemplateSchema>, can_handle: bool} */
    public static function forInstitution(Institution $institution, User $viewer): array
    {
        $pending = app(PendingAgendaItems::class);
        $institution->loadMissing('tenant');
        $canHandle = $pending->canHandle($viewer, $institution);

        $items = self::visibleRows($pending->waiting([$institution->id]), $viewer);

        return [
            'items' => $items,
            'dismissed' => $canHandle ? self::visibleRows($pending->dismissed($institution), $viewer) : [],
            'schemas' => self::schemas($items),
            'can_handle' => $canHandle,
        ];
    }

    /**
     * @param  list<string>  $receiverIds
     * @return array{items: list<Row>, schemas: list<AgendaTemplateSchema>}
     */
    public static function forMeeting(array $receiverIds, User $viewer): array
    {
        $rows = self::visibleRows(app(PendingAgendaItems::class)->waiting($receiverIds), $viewer);

        $items = collect($rows)->unique('id')->values()->all();

        return ['items' => $items, 'schemas' => self::schemas($items)];
    }

    /**
     * The receiving body need not offer these templates itself, so the rows bring their own.
     *
     * @param  list<Row>  $rows
     * @return list<AgendaTemplateSchema>
     */
    private static function schemas(array $rows): array
    {
        return AgendaItemTemplate::schemas(array_values(array_unique(array_filter(array_column($rows, 'template')), SORT_REGULAR)));
    }

    /**
     * @param  list<string>  $receiverIds
     * @return array{items: list<Row>, total: int}
     */
    public static function forOverview(array $receiverIds, User $viewer): array
    {
        $rows = self::visibleRows(app(PendingAgendaItems::class)->waiting($receiverIds), $viewer);

        return ['items' => array_slice($rows, 0, 5), 'total' => count($rows)];
    }

    /**
     * @param  list<Entry>  $entries
     * @return list<Row>
     */
    private static function visibleRows(array $entries, User $viewer): array
    {
        $pending = app(PendingAgendaItems::class);
        $pending->preloadViewAccess($viewer, array_column($entries, 'item'));
        self::countComments(array_column($entries, 'handoff'));
        $gate = Gate::forUser($viewer);
        $handles = [];
        $views = [];
        $rows = [];

        foreach ($entries as $entry) {
            $item = $entry['item'];
            $receiver = $entry['receiver'];
            $canHandle = $handles[$receiver->id] ??= $pending->canHandle($viewer, $receiver);
            $canView = $views[$item->id] ??= $gate->allows('view', $item);

            if ($canHandle || $canView) {
                $rows[] = self::row($entry, $canView, $canHandle);
            }
        }

        return $rows;
    }

    /**
     * @param  Entry  $entry
     * @return Row
     */
    private static function row(array $entry, bool $canView, bool $canHandle): array
    {
        $item = $entry['item'];

        return [
            'id' => $item->id,
            'title' => self::title($item, $canView),
            'template' => $item->template,
            'template_data' => self::carriedData($item),
            'origin' => ['id' => $entry['origin']->id, 'name' => (string) $entry['origin']->name],
            'receiver' => ['id' => $entry['receiver']->id, 'name' => (string) $entry['receiver']->name],
            'confirmed_at' => $entry['confirmed_at']->toISOString(),
            'url' => $canView ? route('agendaItems.show', $item->id) : null,
            'can_handle' => $canHandle,
            'thread' => self::thread($entry['handoff']),
        ];
    }

    private static function title(AgendaItem $item, bool $canView): string
    {
        return match (true) {
            $item->template !== null => $item->template->definition()->title(self::carriedData($item)) ?? $item->template->label(),
            $item->is_private && ! $canView => AgendaItemPresenter::publicTitle($item),
            default => (string) $item->title,
        };
    }

    /** @return array<string, string|null> */
    private static function carriedData(AgendaItem $item): array
    {
        $data = [];
        foreach ($item->template?->definition()->carriedFields() ?? [] as $field) {
            $value = $item->template_data[$field] ?? null;
            $data[$field] = is_string($value) ? $value : null;
        }

        return $data;
    }

    /** @return array{here: list<Person>, from: From|null, to: list<To>} */
    public static function handoff(AgendaItem $item, User $viewer): array
    {
        $pending = app(PendingAgendaItems::class);
        $incoming = AgendaItemHandoff::query()->where('agenda_item_id', $item->id)
            ->with([
                'originItem.votes',
                'originItem.meeting' => fn ($query) => $query->withoutGlobalScope(SoftDeletingScope::class)->with(['institutions', 'tenants']),
            ])
            ->orderBy('institution_id')->first();
        $outgoing = AgendaItemHandoff::query()->where('origin_item_id', $item->id)
            ->with(['institution', 'agendaItem' => fn ($query) => $query->with(PendingAgendaItems::ITEM_RELATIONS)])
            ->orderBy('institution_id')->get();

        $linkedItems = $outgoing->pluck('agendaItem')->push($incoming?->originItem)->filter();
        $pending->preloadViewAccess($viewer, $linkedItems);

        self::countComments([$incoming, ...$outgoing->all()]);
        $handoffs = $outgoing->keyBy('institution_id');

        $to = [];
        foreach ($pending->waiting($pending->receiverIds(), [$item->id]) as $entry) {
            $receiver = $entry['receiver'];
            $to[$receiver->id] = self::destination($receiver, 'waiting', $handoffs->get($receiver->id));
        }

        foreach ($outgoing as $handoff) {
            $receiver = $handoff->institution;
            $listed = $handoff->agendaItem;
            if ($receiver === null) {
                continue;
            }

            // Listed first: a trashed meeting restored after a dismissal does hold the item.
            if ($listed?->meeting !== null) {
                $to[$receiver->id] = self::destination($receiver, 'listed', $handoff, $listed, Gate::forUser($viewer)->allows('view', $listed));
            } elseif ($handoff->dismissed_at !== null) {
                $to[$receiver->id] = self::destination($receiver, 'dismissed', $handoff);
            } elseif (! isset($to[$receiver->id])) {
                // Told already, then taken back: the conversation has to stay within reach.
                $to[$receiver->id] = self::destination($receiver, 'revising', $handoff);
            }
        }

        ksort($to);

        return ['here' => AgendaItemPresenter::members($item->meeting->institutions ?? []), 'from' => self::source($incoming, $viewer, $pending), 'to' => array_values($to)];
    }

    /** @return From|null */
    private static function source(?AgendaItemHandoff $incoming, User $viewer, PendingAgendaItems $pending): ?array
    {
        if ($incoming?->originItem->meeting === null) {
            return null;
        }

        $origin = $incoming->originItem;

        return self::from($origin, $origin->meeting, $pending->sourceInstitution($origin, $incoming->institution_id), $incoming, $viewer, passed: $origin->confirmed_at !== null);
    }

    /**
     * @param  bool  $passed  False while the sending body is changing the item: its result is not final then.
     * @return From
     */
    private static function from(AgendaItem $origin, Meeting $meeting, ?Institution $institution, ?AgendaItemHandoff $handoff, User $viewer, bool $passed): array
    {
        return [
            'institution' => (string) $institution?->name,
            'members' => AgendaItemPresenter::members(array_filter([$institution])),
            'meeting_date' => $meeting->start_time->toISOString(),
            'decision' => $passed ? self::sharedOutcome($origin, 'decision') : null,
            'student_vote' => $passed ? self::sharedOutcome($origin, 'student_vote') : null,
            'student_position' => $passed ? self::sharedPosition($origin) : [],
            'url' => ! $meeting->trashed() && AgendaItemPresenter::canRead($origin, $viewer) ? route('agendaItems.show', $origin->id) : null,
            'thread' => self::thread($handoff),
        ];
    }

    /** @return SharedPosition */
    private static function sharedPosition(AgendaItem $item): array
    {
        $definition = $item->template?->definition();
        if ($definition === null) {
            $text = trim((string) $item->student_position);

            return $text === '' ? [] : [['label' => __('meetings.item.student_position'), 'value' => $text]];
        }

        $labels = array_column($definition->schema()['fields'], 'label', 'key');
        $position = [];
        foreach ($definition->sharedPositionFields() as $field) {
            $value = trim((string) ($item->template_data[$field] ?? ''));
            if ($value !== '') {
                $position[] = ['label' => (string) $labels[$field], 'value' => $value];
            }
        }

        return $position;
    }

    /**
     * @param  Received  $received
     * @return array{id: string, status: 'waiting'|'dismissed'|'revising', title: string, template_schema: AgendaTemplateSchema|null, template_data: array<string, string|null>, notified_at: string|null, from: From}
     */
    public static function received(array $received, User $viewer): array
    {
        ['status' => $status, 'item' => $item, 'origin' => $origin, 'handoff' => $handoff] = $received;
        $meeting = $item->meeting ?? abort(404);
        $passed = $status !== 'revising';
        $canView = AgendaItemPresenter::canRead($item, $viewer);
        self::countComments([$handoff]);

        return [
            'id' => $item->id,
            'status' => $status,
            'title' => $passed ? self::title($item, $canView) : $handoff->title ?? AgendaItemPresenter::publicTitle($item),
            'template_schema' => $passed ? $item->template?->definition()->schema() : null,
            'template_data' => $passed ? self::carriedData($item) : [],
            'notified_at' => $handoff?->notified_at?->toISOString(),
            'from' => self::from($item, $meeting, $origin, $handoff, $viewer, $passed),
        ];
    }

    /** @return array{id: string, name: string, members: list<Person>, governance_scope: InstitutionScope} */
    public static function receiver(Institution $institution): array
    {
        return ['id' => $institution->id, 'name' => (string) $institution->name, 'members' => AgendaItemPresenter::members([$institution]), 'governance_scope' => app(InstitutionScopeResolver::class)->forInstitution($institution)];
    }

    /** @return array{id: string, start_time: string}|null */
    public static function upcomingMeeting(Institution $institution, User $viewer): ?array
    {
        $meeting = $institution->meetings()->where('start_time', '>', now())->reorder('start_time')->first();

        return $meeting !== null && Gate::forUser($viewer)->allows('update', $meeting)
            ? ['id' => $meeting->id, 'start_time' => $meeting->start_time->toISOString()]
            : null;
    }

    /**
     * @param  'waiting'|'dismissed'|'listed'|'revising'  $status
     * @return To
     */
    private static function destination(Institution $receiver, string $status, ?AgendaItemHandoff $handoff, ?AgendaItem $item = null, bool $canView = false): array
    {
        return [
            'institution' => (string) $receiver->name,
            'members' => AgendaItemPresenter::members([$receiver]),
            'status' => $status,
            'meeting_date' => $item?->meeting?->start_time->toISOString(),
            'decision' => $item !== null && $canView ? self::sharedOutcome($item, 'decision') : null,
            'url' => $item !== null && $canView ? route('agendaItems.show', $item->id) : null,
            'notified_at' => $status === 'waiting' ? $handoff?->notified_at?->toISOString() : null,
            'thread' => self::thread($handoff),
        ];
    }

    /** @param array<array-key, AgendaItemHandoff|null> $handoffs */
    private static function countComments(array $handoffs): void
    {
        new Collection(array_values(array_filter($handoffs)))->loadCount(['comments' => fn ($query) => $query->whereNull('erased_at')]);
    }

    /** @return Thread|null */
    private static function thread(?AgendaItemHandoff $handoff): ?array
    {
        return $handoff === null ? null : ['id' => $handoff->id, 'comments_count' => (int) $handoff->getAttribute('comments_count')];
    }

    private static function sharedOutcome(AgendaItem $item, string $field): ?string
    {
        $value = $item->sharedOutcomeValue($field);

        return is_string($value) ? $value : null;
    }
}
