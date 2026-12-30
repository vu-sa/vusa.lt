<?php

namespace App\Actions\Dutiables;

use App\Actions\CollapseOverlappingDutiables;
use App\Models\Duty;
use App\Models\Pivots\Dutiable;
use App\Models\User;
use App\Services\Duties\DutyAssignmentService;
use App\Support\Dutiables\DutiablePeriods;
use App\Support\Dutiables\DutyAssignmentActor;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Applies selected review repairs atomically after checking freshness and permissions.
 *
 * @phpstan-import-type ReviewItem from PlanExOfficioReview
 */
class ApplyExOfficioReview
{
    public static function execute(Duty $duty, User $actor, array $data): void
    {
        DB::transaction(function () use ($duty, $actor, $data): void {
            Gate::forUser($actor)->authorize('managePeople', $duty);
            $targetIds = PlanExOfficioReview::targetIds($duty);
            $duties = Duty::query()
                ->whereKey($targetIds)
                ->orWhereHas('exOfficioTargetDuties', fn ($query) => $query->whereKey($targetIds))
                ->orderBy('id')
                ->get();
            $assignments = app(DutyAssignmentService::class);
            $assignments->lockDuties($duties);
            $rows = Dutiable::query()
                ->with(['duty.institution', 'user', 'studyPrograms'])
                ->whereIn('duty_id', $duties->modelKeys())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            $plan = PlanExOfficioReview::forDuty($duty, $actor);
            abort_unless(hash_equals($plan['fingerprint'], $data['fingerprint']), 409);
            $items = collect($plan['items'])->keyBy('id');
            self::validateSelection($items, $rows, $data);
            $assignments->batchMembershipAudits(function () use ($assignments, $duties, $rows, $items, $actor, $data): void {
                foreach ($data['item_ids'] as $id) {
                    $item = $items[$id];
                    $source = $rows[$item['source_id']];
                    $target = $duties->find($item['target_duty_id']);
                    $row = $item['row_id'] === null ? null : $rows[$item['row_id']];
                    self::authorizeItem($item, $source, $target, $row, $rows, $actor);
                    abort_unless($assignments->lockExOfficioContext($source, $target), 409);
                    $suppressed = DutyAssignmentActor::as($actor, fn () => self::applyItem(
                        $item, $source, $target, $row, $rows, $actor, $data['remainder_choices'][$id] ?? 'end'
                    ));
                    self::log($row ?? $source, $actor, $item, $suppressed);
                }
            });
        });
    }

    private static function validateSelection(Collection $items, Collection $rows, array $data): void
    {
        foreach ($data['item_ids'] as $id) {
            abort_unless($items->has($id), 422);
            abort_unless(array_diff($items[$id]['requires'], $data['item_ids']) === [], 422);
        }
        $selected = $items->only($data['item_ids']);
        self::validateDuplicateCoverage($selected, $rows);
        self::validateLinkCoverage($selected, $rows);
        foreach ($data['remainder_choices'] ?? [] as $id => $choice) {
            abort_unless(in_array($id, $data['item_ids'], true) && $items[$id]['orphan'], 422);
        }
    }

    private static function validateLinkCoverage(Collection $selected, Collection $rows): void
    {
        foreach ($selected->where('kind', 'link') as $link) {
            $candidate = $rows[$link['row_id']];
            $repairs = $selected->where('target_duty_id', $link['target_duty_id'])
                ->where('holder_id', $link['holder_id'])
                ->whereIn('kind', ['link', 'create', 'resync']);
            $coverage = $rows->where('duty_id', $link['target_duty_id'])
                ->where('dutiable_id', $candidate->dutiable_id)
                ->where('dutiable_type', $candidate->dutiable_type)
                ->whereNotNull('via_dutiable_id')
                ->where('ended_by_institution_deactivation', false)
                ->whereNotIn('via_dutiable_id', $repairs->where('kind', 'resync')->pluck('source_id'))
                ->values();
            $projected = $repairs->map(fn (array $repair): Dutiable => new Dutiable($repair['after']));
            // Planned remainders are accounted for even when the actor chooses to end an orphan.
            $remainders = collect($link['remainders'])->map(fn (array $period): Dutiable => new Dutiable($period));
            abort_unless(DutiablePeriods::remainders($candidate, $coverage->concat($projected)->concat($remainders)) === [], 422);
        }
    }

    private static function validateDuplicateCoverage(Collection $selected, Collection $rows): void
    {
        foreach ($selected->where('kind', 'remove_duplicate') as $duplicate) {
            $candidate = $rows[$duplicate['row_id']];
            $coverage = collect($duplicate['survivor_ids'])->map(function (string $seatId) use ($rows, $selected): Dutiable {
                $seat = clone $rows[$seatId];
                if ($selected->where('kind', 'resync')->contains('row_id', $seatId)) {
                    $repair = $selected->where('kind', 'resync')->firstWhere('row_id', $seatId);
                    $seat->fill($repair['after']);
                }

                return $seat;
            });
            abort_unless(DutiablePeriods::remainders($candidate, $coverage) === [], 422);
        }
    }

    /** @param ReviewItem $item */
    private static function authorizeItem(
        array $item,
        Dutiable $source,
        Duty $target,
        ?Dutiable $row,
        Collection $rows,
        User $actor,
    ): void {
        $touchedRows = collect($item['source_ids'])
            ->map(fn (string $sourceId) => $rows[$sourceId])
            ->push($row)
            ->filter()
            ->merge(collect($item['survivor_ids'])->map(fn (string $seatId) => $rows[$seatId]))
            ->unique('id');
        foreach ($touchedRows as $touched) {
            Gate::forUser($actor)->authorize('manageDutiable', $touched);
        }
        Gate::forUser($actor)->authorize('managePeople', [$target, $source->user]);
    }

    /** @param ReviewItem $item */
    private static function applyItem(
        array $item,
        Dutiable $source,
        Duty $target,
        ?Dutiable $row,
        Collection $rows,
        User $actor,
        string $choice,
    ): array {
        switch ($item['kind']) {
            case 'remove_duplicate':
                self::removeDuplicate($item, $row, $rows);
                break;
            case 'create':
                self::create($item, $source, $target, $actor);
                break;
            case 'link':
                return self::link($item, $row, $source, $actor, $choice);
            default:
                ReconcileExOfficioSeats::forSource($source, targetId: $target->id);
        }

        return [];
    }

    /** @param ReviewItem $item */
    private static function removeDuplicate(array $item, Dutiable $row, Collection $rows): void
    {
        $survivors = collect($item['survivor_ids'])
            ->map(fn (string $seatId): Dutiable => $rows[$seatId])
            ->values();

        foreach ($survivors as $survivor) {
            CollapseOverlappingDutiables::copyDetails($survivor, $row);
        }
        CollapseOverlappingDutiables::repointComments($row, $survivors);
        $row->delete();
    }

    /** @param ReviewItem $item */
    private static function create(array $item, Dutiable $source, Duty $target, User $actor): void
    {
        ReconcileExOfficioSeats::forSource($source, includeHistory: true, targetId: $target->id);
        $created = Dutiable::query()
            ->where('via_dutiable_id', $source->id)
            ->where('duty_id', $target->id)
            ->whereDate('start_date', $item['after']['start_date'])
            ->firstOrFail();
        Gate::forUser($actor)->authorize('manageDutiable', $created);
        self::log($created, $actor, $item, $item['after']['end_date'] !== null && $item['after']['end_date'] < today()->toDateString() ? [
            'started' => $item['after']['start_date'], 'ended' => Carbon::parse($item['after']['end_date'])->addDay()->toDateString(),
        ] : []);
    }

    /** @param ReviewItem $item */
    private static function link(array $item, Dutiable $row, Dutiable $source, User $actor, string $choice): array
    {
        $source = clone $source;
        $source->fill($item['after']);
        $suppressed = [];
        $details = $row->only([
            'duty_id', 'dutiable_id', 'dutiable_type', 'tenant_id', 'study_degrees', 'languages',
            'additional_email', 'additional_photo', 'additional_photo_focal_point', 'use_original_duty_name',
        ]);
        $details['study_program_ids'] = $row->studyPrograms->modelKeys();
        foreach (['description', 'study_program_note'] as $field) {
            $details[$field] = $row->getTranslations($field);
        }
        foreach ($item['remainders'] as $period) {
            if ($item['orphan'] && $choice === 'end'
                && $period['start_date'] > $source->end_date->toDateString()
                && ($period['end_date'] === null || $period['end_date'] >= today()->toDateString())) {
                continue;
            }
            $remainder = new Dutiable([...$details, ...$period, 'assignment_origin' => 'manual']);
            Gate::forUser($actor)->authorize('manageDutiable', $remainder);
            $remainder->forceFill($row->only(['photo_media_id', 'curator_lead_photo_media_id']))->save();
            // The linked part ending where a kept remainder begins is not a change in access.
            if ($source->end_date !== null && $period['start_date'] > $source->end_date->toDateString()) {
                $suppressed['ended'] = $period['start_date'];
            } else {
                $suppressed['started'] = $source->start_date->toDateString();
            }
            self::log($remainder, $actor, $item, [
                'started' => $period['start_date'] === $item['before']['start_date'] ? null : $period['start_date'],
                'ended' => $period['end_date'] === null || $period['end_date'] === $item['before']['end_date']
                    ? null
                    : Carbon::parse($period['end_date'])->addDay()->toDateString(),
            ]);
        }
        LinkDutiableToExOfficioSource::execute($row, $source, $item['after']);

        return $suppressed;
    }

    private static function log(Dutiable $row, User $actor, array $item, array $suppressed = []): void
    {
        activity()->performedOn($row)
            ->causedBy($actor)
            ->event('ex_officio_reviewed')
            ->withProperties(['item' => $item['id'], 'suppressed_access_changes' => $suppressed])
            ->log('ex_officio_reviewed');
    }
}
