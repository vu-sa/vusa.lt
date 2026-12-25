<?php

namespace App\Actions\Meetings;

use App\Models\AgendaItemHandoff;
use App\Models\Institution;
use App\Models\Pivots\AgendaItem;
use App\Models\User;
use App\Services\Meetings\PendingAgendaItems;
use Illuminate\Support\Facades\DB;

final class SetAgendaItemDismissal
{
    public static function execute(Institution $institution, string $originId, User $actor, bool $dismissed): void
    {
        DB::transaction(function () use ($institution, $originId, $actor, $dismissed): void {
            AgendaItem::query()->lockForUpdate()->findOrFail($originId, ['id']);

            $pair = ['origin_item_id' => $originId, 'institution_id' => $institution->id];

            if ($dismissed) {
                abort_if(app(PendingAgendaItems::class)->waiting([$institution->id], [$originId]) === [], 404);

                AgendaItemHandoff::query()->updateOrCreate($pair, [
                    'dismissed_at' => now(),
                    'dismissed_by' => $actor->id,
                ]);

                return;
            }

            $handoff = AgendaItemHandoff::query()->where($pair)->whereNotNull('dismissed_at')->firstOrFail();
            $handoff->update(['dismissed_at' => null, 'dismissed_by' => null]);
        });
    }
}
