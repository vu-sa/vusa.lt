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

    /** @var array<string, array{string, string}> */
    private array $committedRecords = [];

    public function start(): void
    {
        $this->scope = new stdClass;
        $this->committedRecords = [];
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
        $connection->afterCommit(function () use ($scope, $channel, $type, $id): void {
            if ($this->scope === $scope) {
                $this->committedRecords[$channel] = [$type, $id];
            }
        });
    }

    public function finish(?User $actor = null, bool $toOthers = false): void
    {
        $records = $this->committedRecords;
        $this->scope = null;
        $this->committedRecords = [];

        foreach ($records as $channel => [$type, $id]) {
            (new RecordUpdated($channel, $actor, deleted: LiveRecords::resolve($type, $id) === null))->send($toOthers);
        }
    }
}
