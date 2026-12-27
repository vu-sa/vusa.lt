<?php

namespace App\Listeners;

use App\Events\SearchRelationChanged;
use App\Jobs\SyncMeetingOutcomeIndex;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\Vote;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Events\Dispatcher;

/**
 * Re-indexes the documents that embed a relation when it changes: meetings and agenda items
 * carry their institutions' type ids (the facts public visibility is decided from), so a type
 * or institution change must reach them — as it must the public meeting index. Meetings and
 * agenda items also carry the outcome of their votes, so those writes reach them too.
 */
class SyncRelationSearchIndex
{
    public function subscribe(Dispatcher $events): void
    {
        $events->listen(SearchRelationChanged::class, fn (SearchRelationChanged $event) => $this->relationChanged($event));
        $events->listen('eloquent.updated: '.Institution::class, function (Institution $institution): void {
            if ($institution->wasChanged(['archived_at', 'tenant_id'])) {
                $this->institutionFactsChanged($institution);
            }
        });

        foreach (['trashed', 'restored'] as $event) {
            $events->listen("eloquent.{$event}: ".Institution::class, fn (Institution $institution) => $this->reindexInstitutionMeetings($institution));
        }

        foreach (['saved', 'deleted'] as $event) {
            $events->listen("eloquent.{$event}: ".AgendaItem::class, fn (AgendaItem $item) => SyncMeetingOutcomeIndex::dispatch($item->meeting_id));
            $events->listen("eloquent.{$event}: ".Vote::class, fn (Vote $vote) => $this->voteChanged($vote));
        }
    }

    private function voteChanged(Vote $vote): void
    {
        $meetingId = AgendaItem::query()->whereKey($vote->agenda_item_id)->value('meeting_id');

        if ($meetingId !== null) {
            SyncMeetingOutcomeIndex::dispatch($meetingId);
        }
    }

    private function relationChanged(SearchRelationChanged $event): void
    {
        match (true) {
            $event->model instanceof Institution && $event->relation === 'types' => $this->institutionFactsChanged($event->model),
            $event->model instanceof Meeting && $event->relation === 'institutions' => $this->meetingInstitutionsChanged($event->model),
            // DutiableChanged already reindexes assignment changes.
            default => null,
        };
    }

    private function institutionFactsChanged(Institution $institution): void
    {
        $institution->unsetRelation('types')->searchable();

        $this->reindexInstitutionMeetings($institution, refreshTitles: true);
    }

    /** A deleted institution leaves the index, but its meetings keep the titles they had. */
    private function reindexInstitutionMeetings(Institution $institution, bool $refreshTitles = false): void
    {
        $meetings = Meeting::query()->withTrashed()
            ->whereHas('institutions', fn ($query) => $query->withoutGlobalScope(SoftDeletingScope::class)->whereKey($institution->getKey()));

        (clone $meetings)->withSearchableRelations()->chunkById(100, function ($chunk) use ($refreshTitles): void {
            if ($refreshTitles) {
                $chunk->each(fn (Meeting $meeting) => $meeting->refreshTitle());
            }

            $chunk->searchable();
            $chunk->each(fn (Meeting $meeting) => $meeting->syncPublicSearchIndex());
        });
        AgendaItem::query()
            ->whereIn('meeting_id', (clone $meetings)->select('meetings.id'))
            ->withSearchableRelations()
            ->chunkById(200, fn ($chunk) => $chunk->searchable());
    }

    private function meetingInstitutionsChanged(Meeting $meeting): void
    {
        $meeting->unsetRelation('institutions')->refreshTitle();
        $meeting->searchable();
        $meeting->agendaItems()->withSearchableRelations()->get()->searchable();
        $meeting->syncPublicSearchIndex();
    }
}
