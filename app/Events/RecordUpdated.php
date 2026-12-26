<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Throwable;

final class RecordUpdated implements ShouldBroadcastNow
{
    use InteractsWithSockets;

    /** @var array{id: string, name: string, profile_photo_path: string|null}|null */
    private readonly ?array $actor;

    private readonly string $at;

    public function __construct(private readonly string $channel, ?User $actor = null, private readonly bool $deleted = false)
    {
        $this->actor = $actor === null ? null : [
            'id' => $actor->id,
            'name' => $actor->name,
            'profile_photo_path' => $actor->profile_photo_path,
        ];
        $this->at = now()->toIso8601String();
    }

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel($this->channel);
    }

    public function broadcastAs(): string
    {
        return 'record.updated';
    }

    /** @return array{actor: array{id: string, name: string, profile_photo_path: string|null}|null, at: string, deleted: bool} */
    public function broadcastWith(): array
    {
        return ['actor' => $this->actor, 'at' => $this->at, 'deleted' => $this->deleted];
    }

    public function send(bool $toOthers = false): void
    {
        try {
            if ($toOthers) {
                broadcast($this)->toOthers();
            } else {
                event($this);
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
