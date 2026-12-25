<?php

namespace App\Services;

use App\Events\RecordUpdated;
use App\Models\User;
use App\Support\LiveRecords;
use Illuminate\Database\Connection;
use stdClass;

final class LiveRecordChanges
{
    private ?stdClass $scope = null;

    /** @var array<string, true> */
    private array $committedChannels = [];

    public function start(): void
    {
        $this->scope = new stdClass;
        $this->committedChannels = [];
    }

    public function isCollecting(): bool
    {
        return $this->scope !== null;
    }

    public function record(string $type, string $id, Connection $connection): void
    {
        $scope = $this->scope;

        if ($scope === null) {
            return;
        }

        $channel = LiveRecords::channel($type, $id);
        $connection->afterCommit(function () use ($scope, $channel): void {
            if ($this->scope === $scope) {
                $this->committedChannels[$channel] = true;
            }
        });
    }

    public function finish(?User $actor = null, bool $toOthers = false): void
    {
        $channels = array_keys($this->committedChannels);
        $this->scope = null;
        $this->committedChannels = [];

        foreach ($channels as $channel) {
            (new RecordUpdated($channel, $actor))->send($toOthers);
        }
    }
}
