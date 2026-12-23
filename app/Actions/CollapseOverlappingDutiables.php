<?php

namespace App\Actions;

use App\Actions\Dutiables\ReconcileExOfficioSeats;
use App\Enums\DegreeEnum;
use App\Models\Duty;
use App\Models\Pivots\Dutiable;
use App\Models\User;
use App\Support\Dutiables\DutyAssignmentActor;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Shared by duty and user merges to widen overlapping terms and fill blank details.
 * Separate stints and different tenant scopes stay apart.
 */
class CollapseOverlappingDutiables
{
    /**
     * Collapse every set of overlapping rows on the given duty.
     *
     * @return int The number of redundant rows removed.
     */
    public static function execute(Duty $kept, ?User $actor = null): int
    {
        $collapse = fn () => self::collapse($kept);

        return $actor === null ? DutyAssignmentActor::system($collapse) : DutyAssignmentActor::as($actor, $collapse);
    }

    private static function collapse(Duty $kept): int
    {
        $collapsed = 0;

        $rows = Dutiable::query()->with('studyPrograms')
            ->where('duty_id', $kept->id)
            ->orderBy('dutiable_type')
            ->orderBy('dutiable_id')
            ->orderBy('tenant_id')
            ->orderBy('start_date')->orderBy('id')
            ->get();

        foreach ($rows->groupBy(fn (Dutiable $row) => $row->dutiable_type.'|'.$row->dutiable_id.'|'.$row->tenant_id) as $group) {
            foreach (self::overlappingGroups($group) as $overlap) {
                $survivor = $overlap->first();
                foreach ($overlap->skip(1) as $row) {
                    self::foldInto($survivor, $row);
                    $row->delete();
                    $collapsed++;
                }
            }
        }

        return $collapsed;
    }

    /**
     * Ex-officio rows stay alone: they mirror their source row, which the collapse folds instead.
     *
     * @param  Collection<int, Dutiable>  $rows
     * @return Collection<int, Collection<int, Dutiable>>
     */
    public static function overlappingGroups(Collection $rows): Collection
    {
        [$derived, $manual] = $rows->partition(fn (Dutiable $row) => $row->via_dutiable_id !== null);
        $groups = $derived->map(fn (Dutiable $row) => collect([$row]))->values();
        $running = null;
        $group = collect();

        foreach ($manual->sortBy('start_date') as $row) {
            if ($running === null || ! self::overlapsRunningInterval($running, $row)) {
                $group = collect();
                $groups->push($group);
                $running = clone $row;
            } elseif ($running->end_date !== null && ($row->end_date === null || $row->end_date->gt($running->end_date))) {
                $running->end_date = $row->end_date;
            }

            $group->push($row);
        }

        return $groups;
    }

    /**
     * $rows arrive start_date-sorted, so $next's start is never before
     * $survivor's — it overlaps unless $survivor already ended before it began.
     */
    private static function overlapsRunningInterval(Dutiable $survivor, Dutiable $next): bool
    {
        if ($survivor->ended_by_institution_deactivation || $next->ended_by_institution_deactivation) {
            return false;
        }

        return $survivor->end_date === null || $next->start_date->lte($survivor->end_date);
    }

    /**
     * Shared by automatic overlap collapse and the timeline's explicit merge.
     * Repoints linked seats before the losing source is deleted, preserving their provenance.
     */
    public static function foldInto(Dutiable $survivor, Dutiable $loser): void
    {
        ReconcileExOfficioSeats::paused(function () use ($survivor, $loser): void {
            if ($survivor->ended_by_institution_deactivation || $loser->ended_by_institution_deactivation) {
                throw ValidationException::withMessages([
                    'rows' => __('forms.helpers.institution_assignment_closed'),
                ]);
            }

            if ($survivor->end_date !== null) {
                $survivor->end_date = $loser->end_date === null || $loser->end_date->gt($survivor->end_date)
                    ? $loser->end_date
                    : $survivor->end_date;
            }

            self::copyDetails($survivor, $loser);
            self::repointComments($loser, $survivor);

            $derivedSeats = $loser->derivedDutiables()->with('studyPrograms')->get();
            if ($derivedSeats->isEmpty()) {
                return;
            }

            $keptSeats = $survivor->derivedDutiables()->with('studyPrograms')
                ->where('ended_by_institution_deactivation', false)->orderBy('id')->get();
            foreach ($derivedSeats as $derived) {
                $oldSourceId = $derived->via_dutiable_id;
                $keptSeat = $derived->ended_by_institution_deactivation ? null : $keptSeats->firstWhere('duty_id', $derived->duty_id);
                if ($keptSeat !== null) {
                    self::copyDetails($keptSeat, $derived);
                    self::repointComments($derived, $keptSeat);
                    activity()->performedOn($keptSeat)->event('source_repointed')
                        ->withProperties(['old' => ['via_dutiable_id' => $oldSourceId], 'via_dutiable_id' => $survivor->id,
                            'removed_seat_id' => $derived->id])
                        ->log('ex_officio_source_repointed');
                    $derived->delete();

                    continue;
                }
                $derived->update(['via_dutiable_id' => $survivor->id]);
                if (! $derived->ended_by_institution_deactivation) {
                    $keptSeats->push($derived);
                }
                activity()->performedOn($derived)->event('source_repointed')
                    ->withProperties(['old' => ['via_dutiable_id' => $oldSourceId], 'via_dutiable_id' => $survivor->id])
                    ->log('ex_officio_source_repointed');
            }
        });
        ReconcileExOfficioSeats::forSource($survivor);
    }

    public static function copyDetails(Dutiable $survivor, Dutiable $loser, bool $copyPhoto = true): void
    {
        $programmes = $survivor->studyPrograms->concat($loser->studyPrograms)->unique('id')->values();
        $survivor->study_program_ids = $programmes->modelKeys();
        $degrees = array_values(array_unique([...$survivor->studyDegreeValues(), ...$loser->studyDegreeValues()]));
        if ($degrees !== []) {
            $survivor->study_degrees = collect($degrees)->map(fn (string $degree): DegreeEnum => DegreeEnum::from($degree));
        }

        foreach (['study_program_note', 'languages', 'additional_email', 'description'] as $field) {
            if (in_array($field, $loser->getTranslatableAttributes(), true)) {
                foreach ($loser->getTranslations($field) as $locale => $value) {
                    if (blank($survivor->getTranslation($field, $locale, false))) {
                        $survivor->setTranslation($field, $locale, $value);
                    }
                }
            } elseif (blank($survivor->{$field}) && filled($loser->{$field})) {
                $survivor->{$field} = $loser->{$field};
            }
        }

        if ($copyPhoto && blank($survivor->additional_photo) && filled($loser->additional_photo)) {
            $survivor->additional_photo = $loser->additional_photo;
            $survivor->additional_photo_focal_point = $loser->additional_photo_focal_point;
        }

        $survivor->save();
        $survivor->setRelation('studyPrograms', $programmes);
        if ($copyPhoto) {
            self::mergePhotoMedia($survivor, $loser);
        }
    }

    private static function mergePhotoMedia(Dutiable $survivor, Dutiable $loser): void
    {
        // The loser is deleted next, and its media with it.
        $loserPhoto = $loser->getFirstMedia('photo');

        if ($loserPhoto !== null && $survivor->getFirstMedia('photo') === null) {
            $loserPhoto->model()->associate($survivor);
            $loserPhoto->save();
            $loser->unsetRelation('media');
            $survivor->unsetRelation('media');
        }

        if ($survivor->getFirstMedia('photo') !== null) {
            $survivor->refreshImageCache('photo');
            DB::afterCommit(fn () => $survivor->fresh()?->afterImageMediaChanged('photo'));
        }
    }

    /**
     * Moves comment attributions off a term before it is deleted. When several survivors share its
     * span, each comment moves to the one covering its posting date, else the nearest by date.
     *
     * @param  Dutiable|Collection<int, Dutiable>  $survivors
     */
    public static function repointComments(Dutiable $loser, Dutiable|Collection $survivors): void
    {
        $targets = ($survivors instanceof Collection ? $survivors : collect([$survivors]))
            ->reject(fn (Dutiable $target): bool => $target->id === $loser->id)
            ->values();

        if ($targets->isEmpty()) {
            return;
        }

        if ($targets->count() === 1) {
            DB::table('comments')
                ->where('author_dutiable_id', $loser->id)
                ->update([
                    'author_dutiable_id' => $targets->first()->id,
                    'updated_at' => DB::raw('updated_at'),
                ]);

            return;
        }

        $comments = DB::table('comments')
            ->where('author_dutiable_id', $loser->id)
            ->get(['id', 'created_at']);

        foreach ($comments as $comment) {
            $postedAt = $comment->created_at !== null ? Carbon::parse($comment->created_at) : null;
            $chosen = self::pickCommentSurvivor($targets, $postedAt);

            DB::table('comments')
                ->where('id', $comment->id)
                ->update([
                    'author_dutiable_id' => $chosen->id,
                    'updated_at' => DB::raw('updated_at'),
                ]);
        }
    }

    /** @param Collection<int, Dutiable> $targets */
    private static function pickCommentSurvivor(Collection $targets, ?Carbon $postedAt): Dutiable
    {
        $day = $postedAt?->copy()->startOfDay();

        /** @var Dutiable $chosen */
        $chosen = $targets->sort(function (Dutiable $a, Dutiable $b) use ($day): int {
            $rank = static function (Dutiable $target) use ($day): array {
                if ($day === null) {
                    return [0, $target->start_date->toDateString(), $target->id];
                }

                $start = $target->start_date->copy()->startOfDay();
                $end = $target->end_date?->copy()->startOfDay();

                if ($day->lt($start)) {
                    $distance = (int) $day->diffInDays($start);
                } elseif ($end !== null && $day->gt($end)) {
                    $distance = (int) $end->diffInDays($day);
                } else {
                    $distance = 0;
                }

                return [$distance, $target->start_date->toDateString(), $target->id];
            };

            return $rank($a) <=> $rank($b);
        })->first();

        return $chosen;
    }
}
