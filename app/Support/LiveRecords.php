<?php

namespace App\Support;

use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\Reservation;

final class LiveRecords
{
    public const array TYPES = [
        'meeting' => Meeting::class,
        'reservation' => Reservation::class,
        'agendaItem' => AgendaItem::class,
    ];

    public const int THROTTLE = 500;

    public const string DOCUMENT_DISCOVERY = 'document-discovery';

    public static function channel(string $type, string $id): string
    {
        return "records.{$type}.{$id}";
    }

    public static function resolve(string $type, string $id): Meeting|Reservation|AgendaItem|null
    {
        $model = self::TYPES[$type] ?? null;

        $record = $model === null ? null : $model::query()->find($id);

        // An item of a trashed meeting has no page to refresh.
        return $record instanceof AgendaItem && $record->meeting === null ? null : $record;
    }
}
