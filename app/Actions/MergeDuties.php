<?php

namespace App\Actions;

use App\Actions\Dutiables\ReconcileExOfficioSeats;
use App\Enums\MailingListSourceType;
use App\Listeners\QueueMailingListSync;
use App\Models\Duty;
use App\Models\MailingListSource;
use App\Models\Pivots\Dutiable;
use App\Models\ResponsibilityExemption;
use App\Models\ResponsibilityGrant;
use App\Models\User;
use App\Services\Duties\DutyAssignmentService;
use App\Services\ResponsibilityResolver;
use App\Support\Archive\ArchiveLock;
use App\Support\Dutiables\DutiablePeriods;
use App\Support\Dutiables\DutyAssignmentActor;
use App\Support\MergeRepointer;
use App\Support\MorphMap;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Moves everything a duplicate duty carries onto the kept one, then deletes the duplicate permanently; DutyMergeCoverageTest keeps the maps complete. */
class MergeDuties
{
    public const string SEAT_FOLDED_EVENT = 'duty_merge_seat_folded';

    /** Columns repointed as they are. */
    public const array REPOINT = [
        ['duty_names', 'duty_id'],
        ['goals', 'responsible_duty_id'],
    ];

    /** duty_id columns repointed only where the kept duty has no row sharing these columns. */
    public const array REPOINT_DEDUPED = [
        'duty_duty_type' => ['duty_type_id'],
        'responsibility_exemptions' => ['role_id'],
    ];

    /** Polymorphic owners: table => [morph name, columns shared with an existing kept row]. */
    public const array REPOINT_MORPH = [
        'activity_log' => ['subject', null],
        'comments' => ['commentable', null],
        'fileable_files' => ['fileable', null],
        'model_has_permissions' => ['model', ['permission_id']],
        'model_has_roles' => ['model', ['role_id']],
        'notifications' => ['notifiable', null],
        'responsibility_grants' => ['grantee', ['role_id', 'scope_type', 'scope_id']],
        'tasks' => ['taskable', null],
    ];

    /** Moved by their own rules below: assignments collapse, quotas keep the looser limit, self-links drop. */
    public const array CUSTOM = ['duties', 'dutiables', 'duty_successions', 'duty_tenant', 'ex_officio_duties', 'learning_audiences', 'mailing_list_sources'];

    /**
     * @param  Collection<int, Duty>  $sources
     * @return array{moved_assignments: int, collapsed_assignments: int, moved_types: int, moved_roles: int, moved_ex_officio: int, moved_tenant_quotas: int, moved_former_names: int, moved_successions: int}
     */
    public static function execute(Duty $kept, Collection $sources, ?User $actor = null): array
    {
        $merge = fn () => DB::transaction(function () use ($kept, $sources, $actor): array {
            $summary = ReconcileExOfficioSeats::paused(function () use ($kept, $sources, $actor): array {
                $sourceIds = $sources->pluck('id')->all();
                $incoming = Duty::query()->whereHas('exOfficioTargetDuties', fn ($query) => $query->whereKey([...$sourceIds, $kept->id]))->get();
                app(DutyAssignmentService::class)->lockDuties($sources->concat($incoming)->push($kept));

                if ($actor !== null) {
                    // One may have been archived while the merge waited for the locks.
                    Duty::query()->with('institution')->whereKey([...$sourceIds, $kept->id])->get()->each(ArchiveLock::authorize(...));
                }

                if (self::hasDifferentBases([$kept->id, ...$sourceIds], forUpdate: true)) {
                    throw ValidationException::withMessages([
                        'source_duty_ids' => __('dutiables.nesting.merge_base_conflict', ['field' => __('dutiables.nesting.chosen_from')]),
                    ]);
                }

                if (self::bypassesExemptions([$kept->id, ...$sourceIds])) {
                    throw ValidationException::withMessages([
                        'source_duty_ids' => __('responsibilities.validation.merge_exemption_conflict'),
                    ]);
                }

                $movedAssignments = Dutiable::query()->whereIn('duty_id', $sourceIds)->count();
                // Model saves retain assignment events while reconciliation is paused. The callers authorize
                // the merge as a whole, so a moved term is not checked again as a new assignment.
                DutyAssignmentActor::system(fn () => Dutiable::query()->whereIn('duty_id', $sourceIds)
                    ->each(fn (Dutiable $term) => $term->update(['duty_id' => $kept->id])));

                // Resolve self-seats before overlap collapse can delete or combine their sources.
                $collapsedSeats = DutyAssignmentActor::system(fn () => self::foldSelfSeats($kept));
                $summary = [
                    'moved_assignments' => $movedAssignments,
                    'collapsed_assignments' => $collapsedSeats + CollapseOverlappingDutiables::execute($kept),
                    'moved_types' => 0,
                    'moved_roles' => 0,
                    'moved_ex_officio' => self::mergeExOfficioLinks($kept, $sourceIds),
                    'moved_tenant_quotas' => self::mergeDutyTenantQuotas($kept, $sourceIds),
                    'moved_former_names' => 0,
                    'moved_successions' => self::mergeSuccessions($kept, $sourceIds),
                ];
                self::mergeBaseDuties($kept, $sourceIds);
                $merged = [];

                $affectedMailingListIds = self::mergeMailingListSources($kept, $sourceIds);

                foreach ($sources as $source) {
                    $moved = self::moveRows($kept, $source);
                    $summary['moved_types'] += $moved['duty_duty_type'];
                    $summary['moved_roles'] += $moved['responsibility_grants'];
                    $summary['moved_former_names'] += $moved['duty_names'];

                    $merged[] = ['id' => $source->id, 'name' => $source->getTranslations('name')];
                    $source->forceDelete();
                }

                app(ResponsibilityResolver::class)->flush();
                ProjectDutyResponsibilities::forDuties([$kept->id]);

                activity()
                    ->performedOn($kept)
                    ->causedBy($actor)
                    ->event('duties_merged')
                    ->withProperties(['merged' => $merged, 'summary' => $summary])
                    ->log('duties_merged');

                // Holders already on the kept duty gain the moved roles without any dutiable event.
                $holderIds = $kept->dutiables()->where('dutiable_type', MorphMap::alias(User::class))->pluck('dutiable_id')->unique();

                DB::afterCommit(function () use ($kept, $holderIds, $affectedMailingListIds): void {
                    ForgetUserAccess::execute($holderIds);
                    $kept->fresh()?->searchable();

                    if ($affectedMailingListIds !== []) {
                        QueueMailingListSync::queueSync();
                    }
                });

                return $summary;
            });
            ReconcileExOfficioSeats::forDuty($kept);

            return $summary;
        });

        return $actor === null ? DutyAssignmentActor::system($merge) : DutyAssignmentActor::as($actor, $merge);
    }

    /** @param list<string> $dutyIds */
    public static function hasDifferentBases(array $dutyIds, bool $forUpdate = false): bool
    {
        return Duty::withTrashed()->whereKey($dutyIds)->whereNotNull('base_duty_id')
            ->orderBy('id')->lock($forUpdate ?: null)->pluck('base_duty_id')->unique()->count() > 1;
    }

    /** @param list<string> $dutyIds */
    public static function bypassesExemptions(array $dutyIds, bool $forUpdate = true): bool
    {
        $exemptions = ResponsibilityExemption::query()->whereIn('duty_id', $dutyIds)
            ->lock($forUpdate ?: null)->get(['role_id', 'duty_id']);

        if ($exemptions->isEmpty()) {
            return false;
        }

        $direct = ResponsibilityGrant::query()
            ->where('grantee_type', MorphMap::alias(Duty::class))
            ->whereIn('grantee_id', $dutyIds)
            ->whereIn('role_id', $exemptions->pluck('role_id')->unique())
            ->lock($forUpdate ?: null)->get(['role_id', 'grantee_id', 'scope_type', 'scope_id'])
            ->groupBy('role_id');

        return $exemptions->contains(function (ResponsibilityExemption $exemption) use ($direct): bool {
            $grants = $direct->get($exemption->role_id, collect());
            $held = $grants->where('grantee_id', $exemption->duty_id);

            return $grants->contains(fn (ResponsibilityGrant $grant): bool => ! $held
                ->contains(fn (ResponsibilityGrant $existing): bool => $existing->scope_type === $grant->scope_type
                    && $existing->scope_id === $grant->scope_id));
        });
    }

    /** @param list<string> $sourceIds */
    private static function mergeBaseDuties(Duty $kept, array $sourceIds): void
    {
        $kept->refreshForUpdate();
        $mergedIds = [...$sourceIds, $kept->id];
        $children = Duty::withTrashed()->whereIn('base_duty_id', $mergedIds)
            ->whereKeyNot($mergedIds)->orderBy('id')->lockForUpdate()->get();
        $exOfficioIds = $kept->exOfficioSourceDuties()->withTrashed()->pluck('duties.id')
            ->merge($kept->exOfficioTargetDuties()->withTrashed()->pluck('duties.id'));

        $kept->base_duty_id = $children->isEmpty() && ! in_array($kept->base_duty_id, $mergedIds, true)
            && ! $exOfficioIds->contains($kept->base_duty_id) ? $kept->base_duty_id : null;
        if ($kept->base_duty_id === null && $children->isEmpty()) {
            $bases = Duty::withTrashed()->whereKey($sourceIds)->pluck('base_duty_id')->filter()
                ->diff($mergedIds)->diff($exOfficioIds)->unique();
            if ($bases->count() === 1) {
                $kept->base_duty_id = Duty::withTrashed()->whereKey($bases->first())
                    ->where('institution_id', $kept->institution_id)->whereNull('base_duty_id')->value('id');
            }
        }
        $kept->save();

        foreach ($children as $child) {
            $child->update([
                'base_duty_id' => $child->institution_id === $kept->institution_id && ! $exOfficioIds->contains($child->id)
                    ? $kept->id : null,
            ]);
        }
    }

    /** @return array<string, int> rows moved per table */
    private static function moveRows(Duty $kept, Duty $source): array
    {
        $moved = [];

        foreach (self::REPOINT as [$table, $column]) {
            $moved[$table] = MergeRepointer::plain($table, $column, $kept->id, $source->id);
        }

        foreach (self::REPOINT_DEDUPED as $table => $sharedColumns) {
            $moved[$table] = MergeRepointer::deduped($table, 'duty_id', $sharedColumns, $kept->id, $source->id);
        }

        foreach (self::REPOINT_MORPH as $table => [$morph, $sharedColumns]) {
            $moved[$table] = MergeRepointer::morph($table, $morph, $sharedColumns, MorphMap::alias(Duty::class), $kept->id, $source->id);
        }

        DB::table('learning_audiences')->where('type', 'duty')->where('source_id', $source->id)
            ->update(['source_id' => $kept->id]);

        // Grouped entries (e.g. a term edited under its duty) point at their record through the root as well.
        MergeRepointer::morph('activity_log', 'root_subject', null, MorphMap::alias(Duty::class), $kept->id, $source->id);

        return $moved;
    }

    /**
     * Repoints predecessor links onto the kept duty; a link between two merged duties
     * would become a self-link and is dropped, as is any pair the kept duty already has.
     *
     * @param  list<string>  $sourceIds
     */
    private static function mergeSuccessions(Duty $kept, array $sourceIds): int
    {
        $rows = DB::table('duty_successions')
            ->whereIn('predecessor_id', $sourceIds)
            ->orWhereIn('successor_id', $sourceIds)
            ->get();

        $repoint = fn (string $id) => in_array($id, $sourceIds, true) ? $kept->id : $id;
        $moved = 0;

        foreach ($rows as $row) {
            $predecessorId = $repoint($row->predecessor_id);
            $successorId = $repoint($row->successor_id);

            if ($predecessorId !== $successorId) {
                $moved += DB::table('duty_successions')->insertOrIgnore([
                    'predecessor_id' => $predecessorId,
                    'successor_id' => $successorId,
                    'effective_on' => $row->effective_on,
                    'created_at' => $row->created_at,
                    'updated_at' => now(),
                ]);
            }
        }

        DB::table('duty_successions')->whereIn('id', $rows->pluck('id'))->delete();

        return $moved;
    }

    /**
     * duty_tenant is unique on (duty_id, tenant_id); a tenant assignable on both
     * the kept duty and a source keeps the more permissive quota — null means
     * unlimited, so null beats any finite number.
     */
    private static function mergeDutyTenantQuotas(Duty $kept, array $sourceIds): int
    {
        $moved = 0;

        foreach (DB::table('duty_tenant')->whereIn('duty_id', $sourceIds)->get() as $row) {
            $existing = DB::table('duty_tenant')->where('duty_id', $kept->id)->where('tenant_id', $row->tenant_id)->first();

            if ($existing) {
                DB::table('duty_tenant')->where('id', $existing->id)->update([
                    'quota' => ($existing->quota === null || $row->quota === null) ? null : max($existing->quota, $row->quota),
                ]);
            } else {
                DB::table('duty_tenant')->insert([
                    'duty_id' => $kept->id,
                    'tenant_id' => $row->tenant_id,
                    'quota' => $row->quota,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $moved++;
        }

        DB::table('duty_tenant')->whereIn('duty_id', $sourceIds)->delete();

        return $moved;
    }

    private static function foldSelfSeats(Duty $kept): int
    {
        $seats = $kept->dutiables()
            ->where('ended_by_institution_deactivation', false)
            ->whereHas('viaDutiable', fn ($query) => $query->where('duty_id', $kept->id))
            ->with(['studyPrograms', 'viaDutiable.studyPrograms'])
            ->orderBy('id')->lockForUpdate()->get();
        $collapsed = 0;
        foreach ($seats as $seat) {
            $collapsed += (int) self::foldSelfSeat($seat);
        }

        return $collapsed;
    }

    private static function foldSelfSeat(Dutiable $seat): bool
    {
        $source = $seat->viaDutiable;
        $overlapsSource = self::overlapsSource($seat, $source);
        $covered = $overlapsSource && $source->tenant_id === $seat->tenant_id;
        $survivors = $covered ? collect([$source]) : collect();
        $original = DutiablePeriods::dates($seat);
        $past = clone $seat;
        $yesterday = today()->subDay();
        $past->end_date = min($seat->end_date ?? $yesterday, $yesterday);
        $history = $past->start_date->lte($past->end_date)
            ? DutiablePeriods::remainders($past, $survivors)
            : [];
        $manual = ['via_dutiable_id' => null, 'assignment_origin' => 'manual'];

        if (! $covered && $history !== []) {
            $seat->update([...$history[0], ...$manual]);
            self::suppressFoldBoundaries($seat, $source, $original);

            return false;
        }

        $hasPhotoMedia = $history !== [] && $seat->getFirstMedia('photo') !== null;
        if ($overlapsSource) {
            CollapseOverlappingDutiables::copyDetails($source, $seat, copyPhoto: blank($source->additional_photo));
        }
        if ($hasPhotoMedia) {
            // Only the row receiving the Media should rebuild its photo cache.
            $seat->fill(['additional_photo' => null, 'additional_photo_focal_point' => null]);
        }
        foreach ($history as $period) {
            $remainder = $seat->replicate()->unsetRelations();
            $remainder->fill([...$period, ...$manual]);
            CollapseOverlappingDutiables::copyDetails($remainder, $seat);
            self::suppressFoldBoundaries($remainder, $source, $original);
            $survivors->push($remainder);
        }
        if ($survivors->isEmpty() && $source !== null) {
            $survivors->push($source);
        }
        CollapseOverlappingDutiables::repointComments($seat, $survivors);
        $seat->delete();

        return true;
    }

    private static function overlapsSource(Dutiable $seat, ?Dutiable $source): bool
    {
        return $source !== null && ! $source->ended_by_institution_deactivation
            && $source->dutiable_id === $seat->dutiable_id && $source->dutiable_type === $seat->dutiable_type
            && DutiablePeriods::overlapDays($seat, $source) > 0;
    }

    /** @param array{start_date: string, end_date: string|null} $original */
    private static function suppressFoldBoundaries(Dutiable $term, ?Dutiable $source, array $original): void
    {
        if ($source === null || $source->dutiable_id !== $term->dutiable_id || $source->dutiable_type !== $term->dutiable_type) {
            return;
        }

        $dates = DutiablePeriods::dates($term);
        $previousDay = $term->start_date->copy()->subDay();
        $nextDay = $term->end_date?->copy()->addDay();
        $suppressed = [];
        if ($dates['start_date'] !== $original['start_date'] && self::sourceCoversDay($source, $previousDay)) {
            $suppressed['started'] = $dates['start_date'];
        }
        if ($dates['end_date'] !== $original['end_date'] && $nextDay !== null && self::sourceCoversDay($source, $nextDay)) {
            $suppressed['ended'] = $nextDay->toDateString();
        }
        if ($suppressed !== []) {
            activity()->performedOn($term)->event(self::SEAT_FOLDED_EVENT)
                ->withProperties(['suppressed_access_changes' => $suppressed])
                ->log(self::SEAT_FOLDED_EVENT);
        }
    }

    private static function sourceCoversDay(Dutiable $source, Carbon $day): bool
    {
        return $source->start_date->lte($day) && ($source->end_date === null || $source->end_date->gte($day));
    }

    private static function mergeExOfficioLinks(Duty $kept, array $sourceIds): int
    {
        $moved = 0;

        foreach (DB::table('ex_officio_duties')->whereIn('source_duty_id', $sourceIds)->get() as $row) {
            if ($row->target_duty_id === $kept->id) {
                continue;
            }

            $exists = DB::table('ex_officio_duties')->where('source_duty_id', $kept->id)->where('target_duty_id', $row->target_duty_id)->exists();

            if (! $exists) {
                DB::table('ex_officio_duties')->where('id', $row->id)->update(['source_duty_id' => $kept->id]);
                $moved++;
            }
        }

        DB::table('ex_officio_duties')->whereIn('source_duty_id', $sourceIds)->delete();

        foreach (DB::table('ex_officio_duties')->whereIn('target_duty_id', $sourceIds)->get() as $row) {
            if ($row->source_duty_id === $kept->id) {
                continue;
            }

            $exists = DB::table('ex_officio_duties')->where('source_duty_id', $row->source_duty_id)->where('target_duty_id', $kept->id)->exists();

            if (! $exists) {
                DB::table('ex_officio_duties')->where('id', $row->id)->update(['target_duty_id' => $kept->id]);
                $moved++;
            }
        }

        DB::table('ex_officio_duties')->whereIn('target_duty_id', $sourceIds)->delete();

        return $moved;
    }

    /**
     * Rows on one list that differ in address, filters or expiry all stay; exact twins drop.
     *
     * @param  list<string>  $sourceIds
     * @return list<string> the lists whose members may have changed
     */
    private static function mergeMailingListSources(Duty $kept, array $sourceIds): array
    {
        $sources = MailingListSource::query()
            ->where('type', MailingListSourceType::Duty)
            ->whereIn('source_id', $sourceIds)
            ->orderBy('id')
            ->get();

        if ($sources->isEmpty()) {
            return [];
        }

        $affectedListIds = $sources->pluck('mailing_list_id')->unique()->values()->all();

        $signature = fn (MailingListSource $row): string => json_encode([
            $row->mailing_list_id,
            $row->address_mode->value,
            Arr::sortRecursive($row->filters ?? []),
            $row->expires_on?->toDateString(),
        ], JSON_THROW_ON_ERROR);

        $seen = MailingListSource::query()
            ->where('type', MailingListSourceType::Duty)
            ->whereIn('mailing_list_id', $affectedListIds)
            ->where('source_id', $kept->id)
            ->get()
            ->mapWithKeys(fn (MailingListSource $row): array => [$signature($row) => true])
            ->all();

        foreach ($sources as $row) {
            $key = $signature($row);

            if (isset($seen[$key])) {
                $row->delete();

                continue;
            }

            $row->update(['source_id' => $kept->id]);
            $seen[$key] = true;
        }

        return $affectedListIds;
    }
}
