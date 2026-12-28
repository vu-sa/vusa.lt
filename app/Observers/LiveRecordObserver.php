<?php

namespace App\Observers;

use App\Models\Calendar;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\Pivots\InstitutionMeeting;
use App\Models\Pivots\ReservationResource;
use App\Models\Pivots\ReservationUser;
use App\Models\Reservation;
use App\Models\Task;
use App\Models\Vote;
use App\Services\LiveRecordChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;

final readonly class LiveRecordObserver
{
    public function __construct(private LiveRecordChanges $changes) {}

    public function created(Model $model): void
    {
        $this->record($model);
    }

    public function updated(Model $model): void
    {
        if ($model instanceof Task) {
            if (! $model->wasChanged(['completed_at', 'taskable_type', 'taskable_id'])) {
                return;
            }

            if ($model->getOriginal('completed_at') === null) {
                $this->recordMeetingTask($model, $model->getOriginal('taskable_type'), $model->getOriginal('taskable_id'));
            }
        }

        if ($model instanceof Calendar && $model->wasChanged('meeting_id') && $model->getOriginal('meeting_id') !== null) {
            $this->changes->record('meeting', $model->getOriginal('meeting_id'), $model->getConnection());
        }

        if (array_diff(array_keys($model->getChanges()), [$model->getUpdatedAtColumn()]) !== []) {
            $this->record($model);
        }
    }

    public function deleted(Model $model): void
    {
        $this->record($model);
    }

    private function record(Model $model): void
    {
        if (! $this->changes->isCollecting()) {
            return;
        }

        $this->recordAgendaItem($model);

        if ($model instanceof Task) {
            if ($model->completed_at === null) {
                $this->recordMeetingTask($model, $model->taskable_type, $model->taskable_id);
            }

            return;
        }

        [$type, $id] = match (true) {
            $model instanceof Meeting => ['meeting', $model->id],
            $model instanceof AgendaItem, $model instanceof InstitutionMeeting, $model instanceof Calendar => ['meeting', $model->meeting_id],
            $model instanceof Vote => ['meeting', AgendaItem::query()->whereKey($model->agenda_item_id)->value('meeting_id')],
            $model instanceof Reservation => ['reservation', $model->id],
            $model instanceof ReservationResource, $model instanceof ReservationUser => ['reservation', $model->reservation_id],
            default => [null, null],
        };

        if ($type !== null && $id !== null) {
            $this->changes->record($type, $id, $model->getConnection());
        }
    }

    /** Whoever has the item open; a new item has no readers yet. */
    private function recordAgendaItem(Model $model): void
    {
        $id = match (true) {
            $model instanceof AgendaItem => $model->wasRecentlyCreated ? null : $model->id,
            $model instanceof Vote => $model->agenda_item_id,
            default => null,
        };

        if ($id !== null) {
            $this->changes->record('agendaItem', $id, $model->getConnection());
        }
    }

    private function recordMeetingTask(Task $task, ?string $type, ?string $id): void
    {
        if ($id !== null && (Relation::getMorphedModel($type ?? '') ?? $type) === Meeting::class) {
            $this->changes->record('meeting', $id, $task->getConnection());
        }
    }
}
