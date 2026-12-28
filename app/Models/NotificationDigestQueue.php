<?php

namespace App\Models;

use App\Enums\NotificationCategory;
use App\Notifications\KeyExpiringNotification;
use App\Notifications\SystemFailureNotification;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Queue item for email digest notifications.
 *
 * @property int $id
 * @property string $user_id
 * @property string|null $notification_id
 * @property string $notification_class
 * @property string $category
 * @property array<array-key, mixed> $data
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $user
 *
 * @method static Builder<static>|NotificationDigestQueue newModelQuery()
 * @method static Builder<static>|NotificationDigestQueue newQuery()
 * @method static Builder<static>|NotificationDigestQueue query()
 * @method static Builder<static>|NotificationDigestQueue visibleTo(\App\Models\User $viewer)
 *
 * @mixin \Eloquent
 */
#[Fillable([
    'user_id',
    'notification_id',
    'notification_class',
    'category',
    'data',
])]
#[Table(name: 'notification_digest_queue')]
class NotificationDigestQueue extends Model
{
    /** @param  Builder<NotificationDigestQueue>  $query */
    #[Scope]
    protected function visibleTo(Builder $query, User $viewer): void
    {
        if (! $viewer->isSuperAdmin()) {
            $query->whereNotIn('notification_class', [KeyExpiringNotification::class, SystemFailureNotification::class]);
        }
    }

    #[\Override]
    protected function casts(): array
    {
        return [
            'data' => 'array',
        ];
    }

    /**
     * Get the user this digest item belongs to.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the notification category enum.
     */
    public function getNotificationCategory(): NotificationCategory
    {
        return NotificationCategory::from($this->category);
    }
}
