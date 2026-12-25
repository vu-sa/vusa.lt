<?php

namespace App\Actions\Meetings;

use App\Models\AgendaItemHandoff;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\User;
use App\Services\Meetings\PendingAgendaItems;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class CreateAgendaItems
{
    /**
     * Lock before the transaction's first consistent read so a waiting writer sees the winning handoff.
     *
     * @param  array<string, array{origin: string, template: string|null}>  $selections
     */
    public static function lockOrigins(array $selections): void
    {
        if ($selections !== []) {
            AgendaItem::query()->whereKey(array_column($selections, 'origin'))->orderBy('id')->lockForUpdate()->get(['id']);
        }
    }

    /**
     * @param  list<string>  $receiverIds
     * @param  array<string, array{origin: string, template: string|null}>  $selections
     * @return array<string, list<string>>
     */
    public static function destinations(array $receiverIds, array $selections, User $viewer): array
    {
        if ($selections === []) {
            return [];
        }

        $pending = app(PendingAgendaItems::class);
        $entries = $pending->waiting($receiverIds, array_column($selections, 'origin'));
        $pending->preloadViewAccess($viewer, array_column($entries, 'item'));
        $byOrigin = [];
        foreach ($entries as $entry) {
            $byOrigin[$entry['item']->id][] = $entry;
        }

        $gate = Gate::forUser($viewer);
        $seen = [];
        $errors = [];
        $destinations = [];

        foreach ($selections as $field => ['origin' => $origin, 'template' => $template]) {
            if (isset($seen[$origin])) {
                $errors[$field] = __('agenda_handoffs.duplicate');

                continue;
            }

            $seen[$origin] = true;
            $matches = $byOrigin[$origin] ?? [];
            $item = $matches[0]['item'] ?? null;
            if ($item === null || $item->template?->value !== $template
                || (! $gate->allows('view', $item) && ! array_any($matches, fn (array $entry): bool => $pending->canHandle($viewer, $entry['receiver'])))) {
                $errors[$field] = __('agenda_handoffs.unavailable');

                continue;
            }

            $destinations[$field] = array_map(fn (array $entry): string => $entry['receiver']->id, $matches);
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $destinations;
    }

    /**
     * The caller resolves destinations with the origin rows locked.
     *
     * @param  array<string, array<string, mixed>>  $rows
     * @param  array<string, array{origin: string, template: string|null}>  $selections
     * @param  array<string, list<string>>  $destinations
     */
    public static function execute(Meeting $meeting, array $rows, array $selections, array $destinations): void
    {
        foreach ($rows as $field => $attributes) {
            $item = $meeting->agendaItems()->create($attributes);
            foreach ($destinations[$field] ?? [] as $receiverId) {
                AgendaItemHandoff::query()->updateOrCreate([
                    'origin_item_id' => $selections[$field]['origin'],
                    'institution_id' => $receiverId,
                ], [
                    'agenda_item_id' => $item->id,
                    'dismissed_at' => null,
                    'dismissed_by' => null,
                ]);
            }
        }
    }
}
