<?php

namespace App\Services\Notifications;

use App\Models\AgendaItemHandoff;
use App\Models\Comment;
use App\Models\Duty;
use App\Models\Form;
use App\Models\Institution;
use App\Models\KnowledgeItem;
use App\Models\Meeting;
use App\Models\NotificationDigestQueue;
use App\Models\Pivots\AgendaItem;
use App\Models\Pivots\ReservationResource;
use App\Models\Problem;
use App\Models\Reservation;
use App\Models\SupportRequest;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/** Whether a stored notification may still be shown, judged by the record it is about. */
class NotificationRecordAccess
{
    /** @var array<string, class-string<Model>> */
    private const array RECORDS = [
        'AgendaItem' => AgendaItem::class,
        'AgendaItemHandoff' => AgendaItemHandoff::class,
        'Duty' => Duty::class,
        'Form' => Form::class,
        'Institution' => Institution::class,
        'KnowledgeItem' => KnowledgeItem::class,
        'Meeting' => Meeting::class,
        'Problem' => Problem::class,
        'Reservation' => Reservation::class,
        'ReservationResource' => ReservationResource::class,
        'SupportRequest' => SupportRequest::class,
        'Task' => Task::class,
    ];

    public function commentIsDeliverable(?Comment $comment, ?User $recipient): bool
    {
        $record = $comment?->erased_at === null ? $comment?->commentable : null;

        return $record !== null && ($recipient === null || $recipient->can('view', $record));
    }

    /**
     * Drops lines quoting a comment that is gone or that the recipient may no longer read.
     *
     * @param  Collection<int, NotificationDigestQueue>  $items
     * @return Collection<int, NotificationDigestQueue>
     */
    public function withoutWithdrawnComments(Collection $items, User $recipient): Collection
    {
        $commentIds = $items->map(fn (NotificationDigestQueue $item) => $item->data['comment_id'] ?? null)->filter()->unique();

        if ($commentIds->isEmpty()) {
            return $items;
        }

        $comments = Comment::query()->whereKey($commentIds)->with('commentable')->get()->keyBy('id');
        [$kept, $withdrawn] = $items->partition(fn (NotificationDigestQueue $item): bool => ! isset($item->data['comment_id'])
            || $this->commentIsDeliverable($comments->get($item->data['comment_id']), $recipient));

        if ($withdrawn->isNotEmpty()) {
            NotificationDigestQueue::query()->whereKey($withdrawn->pluck('id'))->delete();
        }

        return $kept;
    }

    /**
     * Drops lines about a meeting that was deleted, or that the recipient can no longer open, after they were queued.
     *
     * @param  Collection<int, NotificationDigestQueue>  $items
     * @return Collection<int, NotificationDigestQueue>
     */
    public function withoutWithdrawnMeetings(Collection $items, User $recipient): Collection
    {
        $meetingId = fn (NotificationDigestQueue $item): ?string => ($item->data['object']['modelClass'] ?? null) === 'Meeting'
            ? ($item->data['object']['id'] ?? null)
            : null;
        $meetingIds = $items->map($meetingId)->filter()->unique();

        if ($meetingIds->isEmpty()) {
            return $items;
        }

        $readable = Meeting::query()->whereKey($meetingIds)->get()
            ->filter(fn (Meeting $meeting): bool => $recipient->can('viewSummary', $meeting))
            ->keyBy('id');

        return $items->filter(fn (NotificationDigestQueue $item): bool => $meetingId($item) === null || $readable->has($meetingId($item)));
    }

    /**
     * A digest line as someone other than its recipient may read it: no signed links, and only the
     * kind of message when they may not open the record.
     *
     * @return array<array-key, mixed>
     */
    public function dataFor(User $viewer, NotificationDigestQueue $item): array
    {
        $data = $item->data;

        if ($viewer->id !== $item->user_id && ! $this->canView($viewer, $data)) {
            $type = $data['type'] ?? null;
            $label = $type === null ? class_basename($item->notification_class) : __("notifications.types.{$type}.label");

            return ['type' => $type, 'title' => $label, 'body' => '', 'digestLine' => $label, 'digestGroupTitle' => $label, 'url' => '#'];
        }

        array_walk_recursive($data, function (mixed &$value): void {
            if (is_string($value) && str_contains($value, 'signature=')) {
                $value = '#';
            }
        });

        return $data;
    }

    /** @param array<array-key, mixed> $data */
    private function canView(User $viewer, array $data): bool
    {
        if ($viewer->isSuperAdmin()) {
            return true;
        }

        $class = self::RECORDS[$data['object']['modelClass'] ?? ''] ?? null;
        $id = $data['object']['id'] ?? null;
        $record = $class === null || $id === null ? null : $class::query()->find($id);

        return $record !== null && $viewer->can('view', $record);
    }
}
