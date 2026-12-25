<?php

namespace App\Services;

use App\Models\Comment;
use App\Models\Pivots\AgendaItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Splits the people who should hear about a new comment into two groups:
 *
 *  - mentioned: users explicitly @mentioned in the body (personal, high signal).
 *  - audience:  for a root comment, the commentable's full audience (reps); for
 *               a reply, only the thread participants (so replies don't blast
 *               everyone). Both groups always exclude the comment's author, and
 *               the audience group excludes anyone already in `mentioned`.
 */
class CommentRecipientResolver
{
    public function __construct(protected CommentableMentionResolver $mentionResolver) {}

    /**
     * Users explicitly mentioned in the comment, minus the author.
     *
     * @return Collection<int, User>
     */
    public function mentioned(Comment $comment): Collection
    {
        $ids = collect($comment->mentioned_user_ids ?? [])
            ->reject(fn ($id) => (string) $id === (string) $comment->user_id)
            ->values();

        if ($ids->isEmpty()) {
            return collect();
        }

        return $this->visibleRecipients(User::query()->whereIn('id', $ids)->get(), $comment->commentable);
    }

    /**
     * The non-mention audience for the comment, minus the author and anyone
     * already covered by the mention group.
     *
     * @return Collection<int, User>
     */
    public function audience(Comment $comment): Collection
    {
        /** @var Model|null $commentable */
        $commentable = $comment->commentable;

        if ($commentable === null) {
            return collect();
        }

        $base = $comment->parent_id === null
            ? $this->audienceFor($commentable)
            : $this->threadParticipants($comment);

        $excludedIds = $this->mentioned($comment)
            ->pluck('id')
            ->push($comment->user_id)
            ->map(fn ($id) => (string) $id)
            ->all();

        return $this->visibleRecipients($base, $commentable)
            ->reject(fn (User $user) => in_array((string) $user->id, $excludedIds, true))
            ->unique('id')
            ->values();
    }

    /**
     * @param  Collection<int, User>  $users
     * @return Collection<int, User>
     */
    private function visibleRecipients(Collection $users, ?Model $commentable): Collection
    {
        return $commentable instanceof AgendaItem
            ? $users->filter(fn (User $user): bool => $user->can('view', $commentable))->values()
            : $users;
    }

    /**
     * The audience for a root comment: the curated mention pool where one exists, else the
     * commentable's own `users` relation (legacy reservation-resource comments, …).
     *
     * A curated pool that is empty stays empty: falling back there reached everyone who ever
     * held a seat in the institution or duty.
     *
     * @return Collection<int, User>
     */
    protected function audienceFor(Model $commentable): Collection
    {
        if ($this->mentionResolver->hasCuratedAudience($commentable)) {
            return $this->mentionResolver->audienceUsers($commentable);
        }

        if (method_exists($commentable, 'users')) {
            $users = $commentable->getAttribute('users');

            return $users instanceof Collection ? $users : collect($users)->filter()->values();
        }

        return collect();
    }

    /**
     * Everyone who has already posted in this comment's thread (root author and
     * every reply author), so replies notify the conversation, not the room.
     *
     * @return Collection<int, User>
     */
    protected function threadParticipants(Comment $comment): Collection
    {
        $rootId = $comment->thread_root_id ?? $comment->parent_id;

        $userIds = Comment::query()
            ->where(fn ($q) => $q->where('thread_root_id', $rootId)->orWhere('id', $rootId))
            ->pluck('user_id')
            ->filter()
            ->unique()
            ->values();

        if ($userIds->isEmpty()) {
            return collect();
        }

        return User::query()->whereIn('id', $userIds)->get();
    }
}
