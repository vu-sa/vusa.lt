<?php

namespace App\Services\Meetings;

use App\Enums\AgendaItemTemplate;
use App\Models\AgendaItemHandoff;
use App\Models\Institution;
use App\Models\Pivots\AgendaItem;
use App\Models\User;
use App\Services\AgendaItemPresenter;
use App\Support\AgendaTemplates\AgendaTemplateDefinition;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Gate;

/**
 * @phpstan-import-type Row from PendingAgendaItems
 * @phpstan-import-type Entry from PendingAgendaItems
 * @phpstan-import-type Thread from PendingAgendaItems
 * @phpstan-import-type AgendaTemplateSchema from AgendaTemplateDefinition
 *
 * @phpstan-type From array{institution: string, meeting_date: string, decision: string|null, student_vote: string|null, url: string|null, thread: Thread|null}
 * @phpstan-type To array{institution: string, status: 'waiting'|'dismissed'|'listed', meeting_date: string|null, decision: string|null, url: string|null, notified_at: string|null, thread: Thread|null}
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
                $rows[] = self::row($entry, $canView);
            }
        }

        return $rows;
    }

    /**
     * @param  Entry  $entry
     * @return Row
     */
    private static function row(array $entry, bool $canView): array
    {
        $item = $entry['item'];
        $template = $item->template;
        $definition = $template?->definition();
        $data = [];
        foreach ($definition?->carriedFields() ?? [] as $field) {
            $value = $item->template_data[$field] ?? null;
            $data[$field] = is_string($value) ? $value : null;
        }

        return [
            'id' => $item->id,
            'title' => match (true) {
                $template !== null => $definition->title($data) ?? $template->label(),
                $item->is_private && ! $canView => AgendaItemPresenter::publicTitle($item),
                default => (string) $item->title,
            },
            'template' => $template,
            'template_data' => $data,
            'origin' => ['id' => $entry['origin']->id, 'name' => (string) $entry['origin']->name],
            'receiver' => ['id' => $entry['receiver']->id, 'name' => (string) $entry['receiver']->name],
            'confirmed_at' => $entry['confirmed_at']->toISOString(),
            'url' => $canView ? route('agendaItems.show', $item->id) : null,
            'thread' => self::thread($entry['handoff']),
        ];
    }

    /** @return array{from: From|null, to: list<To>} */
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
            }
        }

        ksort($to);

        return ['from' => self::source($incoming, $viewer, $pending), 'to' => array_values($to)];
    }

    /** @return From|null */
    private static function source(?AgendaItemHandoff $incoming, User $viewer, PendingAgendaItems $pending): ?array
    {
        if ($incoming?->originItem->meeting === null) {
            return null;
        }

        $origin = $incoming->originItem;

        $institution = $pending->sourceInstitution($origin, $incoming->institution_id);

        return [
            'institution' => (string) $institution?->name,
            'meeting_date' => $origin->meeting->start_time->toISOString(),
            'decision' => self::sharedOutcome($origin, 'decision'),
            'student_vote' => self::sharedOutcome($origin, 'student_vote'),
            'url' => ! $origin->meeting->trashed() && AgendaItemPresenter::canRead($origin, $viewer) ? route('agendaItems.show', $origin->id) : null,
            'thread' => self::thread($incoming),
        ];
    }

    /**
     * @param  'waiting'|'dismissed'|'listed'  $status
     * @return To
     */
    private static function destination(Institution $receiver, string $status, ?AgendaItemHandoff $handoff, ?AgendaItem $item = null, bool $canView = false): array
    {
        return [
            'institution' => (string) $receiver->name,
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
