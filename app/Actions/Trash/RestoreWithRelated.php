<?php

namespace App\Actions\Trash;

use App\Models\Calendar;
use App\Models\Duty;
use App\Models\DutyType;
use App\Models\Institution;
use App\Models\InstitutionType;
use App\Models\Meeting;
use App\Models\News;
use App\Models\Page;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

final class RestoreWithRelated
{
    /** A record comes back after what it takes its padalinys and access from. */
    private const array ORDER = [DutyType::class, InstitutionType::class, Institution::class, Duty::class, User::class, Meeting::class, Calendar::class];

    /**
     * Each record stands alone: one refusal neither stops nor undoes the others.
     *
     * @param  Collection<int, Model>  $roots  authorized by the caller
     * @param  Collection<int, Model>  $related  chosen from {@see ResolveRelatedTrash}
     * @return array{restored: list<Model>, refusals: list<string>}
     */
    public static function execute(Collection $roots, Collection $related, User $actor): array
    {
        $queue = [
            ...$roots->map(fn (Model $record): array => ['record' => $record, 'authorized' => true])->all(),
            ...$related->map(fn (Model $record): array => ['record' => $record, 'authorized' => false])->all(),
        ];
        usort($queue, fn (array $a, array $b): int => self::rank($a['record']) <=> self::rank($b['record']));

        $restored = [];
        $refusals = [];

        foreach ($queue as ['record' => $record, 'authorized' => $authorized]) {
            $current = $record->fresh();

            // Back already, or gone, with a selected parent (navigation subtrees).
            if ($current === null || ! RestoreRecord::isTrashed($current)) {
                continue;
            }

            $reason = match (true) {
                self::parentStillTrashed($current) => __('trash.restore_parent_first'),
                ! $authorized && $actor->cannot('restore', $current) => __('trash.restore_forbidden'),
                default => RestoreRecord::execute($current),
            };

            if ($reason === null) {
                $restored[] = $current;
            } else {
                $refusals[] = $reason;
            }
        }

        return ['restored' => $restored, 'refusals' => $refusals];
    }

    private static function rank(Model $record): int
    {
        if ($record instanceof News || $record instanceof Page) {
            // The version that remembers the pair goes last: PairTranslatedRecord::repair() needs the other one live.
            return $record->other_lang_id === null ? 0 : 1;
        }

        return (int) array_search($record::class, self::ORDER, true);
    }

    private static function parentStillTrashed(Model $record): bool
    {
        return match (true) {
            $record instanceof Duty => $record->institution()->onlyTrashed()->exists(),
            $record instanceof Meeting => $record->institutions()->doesntExist() && $record->institutions()->withTrashed()->exists(),
            default => false,
        };
    }
}
