<?php

namespace App\Services\Learning;

use App\Enums\LearningProgressStatus;
use App\Models\LearningProgress;
use App\Models\LearningStep;
use App\Models\Meeting;
use App\Models\User;
use App\Services\Learning\SystemSteps\SystemStepRegistry;
use App\Support\MorphMap;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Persists monotonic detector completions into `learning_progress` so pruning
 * `activity_log` never reopens steps a member already completed.
 */
class PersistDetectedLearningProgress
{
    /**
     * Persist detected completions for every user found in the underlying source tables.
     */
    public function execute(): int
    {
        $step = LearningStep::query()
            ->active()
            ->where('is_system', true)
            ->where('key', 'record_first_meeting')
            ->first();

        if ($step === null) {
            return 0;
        }

        $firstRecordedByUser = $this->firstRecordedMeetingTimestamps();

        if ($firstRecordedByUser->isEmpty()) {
            return 0;
        }

        $validUserIds = User::query()
            ->whereIn('id', $firstRecordedByUser->keys()->all())
            ->pluck('id');

        return $this->persistForStep($step, $validUserIds, $firstRecordedByUser);
    }

    /**
     * Persist already-detected users for one persistent system step.
     *
     * @param  Collection<int, string>  $userIds
     * @param  Collection<string, string>|null  $completedAtByUser
     */
    public function persistForStep(LearningStep $step, Collection $userIds, ?Collection $completedAtByUser = null): int
    {
        if ($userIds->isEmpty() || ! $step->is_active || ! SystemStepRegistry::persistsDetection($step)) {
            return 0;
        }

        $uniqueUserIds = $userIds->unique()->values();
        $morphClass = $step->getMorphClass();

        $existing = LearningProgress::query()
            ->where('progressable_type', $morphClass)
            ->where('progressable_id', $step->id)
            ->whereIn('user_id', $uniqueUserIds->all())
            ->get(['user_id', 'status'])
            ->keyBy('user_id');

        $pendingUserIds = $uniqueUserIds
            ->reject(fn (string $userId): bool => $existing->get($userId)?->status === LearningProgressStatus::Done)
            ->values();

        if ($pendingUserIds->isEmpty()) {
            return 0;
        }

        $timestamps = $completedAtByUser ?? $this->firstRecordedMeetingTimestamps($pendingUserIds);
        $now = now()->format('Y-m-d H:i:s');

        $toInsert = [];
        $toPromote = [];

        foreach ($pendingUserIds as $userId) {
            $timestamp = $timestamps->get($userId);
            $completedAt = $timestamp !== null ? Carbon::parse($timestamp)->format('Y-m-d H:i:s') : $now;

            if ($existing->has($userId)) {
                $toPromote[$userId] = $completedAt;
            } else {
                $toInsert[] = [
                    'progressable_type' => $morphClass,
                    'progressable_id' => $step->id,
                    'user_id' => $userId,
                    'status' => LearningProgressStatus::Done->value,
                    'completed_at' => $completedAt,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        $persisted = 0;

        if ($toInsert !== []) {
            $persisted += LearningProgress::query()->insertOrIgnore($toInsert);
        }

        if ($toPromote !== []) {
            $persisted += $this->promoteNonDoneRows($morphClass, $step->id, $toPromote, $now);
        }

        return $persisted;
    }

    /**
     * @param  Collection<int, string>|null  $userIds
     * @return Collection<string, string>
     */
    private function firstRecordedMeetingTimestamps(?Collection $userIds = null): Collection
    {
        return DB::table('activity_log')
            ->where('causer_type', MorphMap::alias(User::class))
            ->where('subject_type', MorphMap::alias(Meeting::class))
            ->where('event', 'created')
            ->whereNotNull('causer_id')
            ->when($userIds !== null, fn ($query) => $query->whereIn('causer_id', $userIds->all()))
            ->groupBy('causer_id')
            ->selectRaw('causer_id, MIN(created_at) as first_recorded_at')
            ->pluck('first_recorded_at', 'causer_id');
    }

    /**
     * Promote existing non-done rows (e.g. skipped) to done in a single query without ever
     * overwriting a row another writer has already marked done.
     *
     * @param  array<string, string>  $completedAtByUser
     */
    private function promoteNonDoneRows(string $morphClass, string $stepId, array $completedAtByUser, string $now): int
    {
        $cases = [];
        $bindings = [LearningProgressStatus::Done->value];

        foreach ($completedAtByUser as $userId => $completedAt) {
            $cases[] = 'WHEN ? THEN ?';
            $bindings[] = $userId;
            $bindings[] = $completedAt;
        }

        $userIds = array_keys($completedAtByUser);
        $placeholders = implode(', ', array_fill(0, count($userIds), '?'));

        array_push(
            $bindings,
            $now,
            $morphClass,
            $stepId,
            LearningProgressStatus::Done->value,
            ...$userIds,
        );

        return DB::update(
            'UPDATE learning_progress SET status = ?, completed_at = CASE user_id '.implode(' ', $cases).' END, updated_at = ?'
            .' WHERE progressable_type = ? AND progressable_id = ? AND status != ? AND user_id IN ('.$placeholders.')',
            $bindings,
        );
    }
}
