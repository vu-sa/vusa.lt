<?php

namespace App\Actions;

use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\Task;
use App\Models\User;
use App\Services\AgendaItemPresenter;
use Illuminate\Support\Collection;

/** Who hears that a meeting's whole agenda is filled in; the item page shows the same people beforehand. */
class ResolveAgendaCompletionAudience
{
    /**
     * `carriers` hear it through the task itself, the others through the meeting notice.
     *
     * @return array{carriers: Collection<int, User>, overseers: Collection<int, User>, followers: Collection<int, User>}
     */
    public static function execute(Meeting $meeting, Task $task, ?User $completedBy = null): array
    {
        $meeting->loadMissing('institutions.tenant');
        ['overseers' => $overseers, 'followers' => $followers] = ResolveMeetingNotificationAudience::split($meeting);

        $carriers = $task->notifiableUsers();
        $privateItems = $meeting->agendaItems->where('is_private', true);
        $privateItems->each(fn (AgendaItem $item) => $item->setRelation('meeting', $meeting));
        $shouldHear = fn (User $user): bool => ! $user->is($completedBy)
            && ! $carriers->contains('id', $user->id)
            && $privateItems->every(fn (AgendaItem $item): bool => AgendaItemPresenter::canRead($item, $user));

        return [
            'carriers' => $carriers->reject(fn (User $user): bool => $user->is($completedBy))->values(),
            'overseers' => $overseers->filter($shouldHear)->values(),
            'followers' => $followers->filter($shouldHear)->values(),
        ];
    }
}
