<?php

namespace App\Actions\Dutiables;

use App\Actions\Responsibilities\AuthorizeDutyAssignment;
use App\Models\Duty;
use App\Models\Pivots\Dutiable;
use App\Models\User;
use App\Policies\DutyPolicy;
use App\Services\Duties\DutyAssignmentService;
use App\Support\Dutiables\BaseTermCoverage;
use App\Support\Dutiables\DutiablePeriods;
use App\Support\MorphMap;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

final class AssignBaseTerm
{
    /** @return array{base_term_missing: array{duty_id: string, name: string}|null, can_add_base_term: bool} */
    public static function preview(Duty $duty, ?User $member, User $actor, string $start, ?string $end): array
    {
        $base = $duty->base_duty_id === null ? null : $duty->baseDuty()->first();
        if ($base === null || ! $actor->can('view', $base)) {
            return ['base_term_missing' => null, 'can_add_base_term' => false];
        }

        $terms = self::overlappingTerms($base, $member?->id, $start, $end);
        if (self::covers($terms, $start, $end)) {
            return ['base_term_missing' => null, 'can_add_base_term' => false];
        }

        return [
            'base_term_missing' => ['duty_id' => $base->id, 'name' => (string) $base->name],
            'can_add_base_term' => $terms->isEmpty() && self::mayAssign($duty, $base, $actor, $member)
                && AuthorizeDutyAssignment::allows($actor, $base, $member?->id),
        ];
    }

    /** @param array{start_date: string, end_date?: string|null} $dates */
    public static function execute(Duty $duty, User $member, User $actor, array $dates, bool $newMember): void
    {
        $base = $duty->baseDuty()->withTrashed()->lockForUpdate()->first();
        abort_if($base !== null && ! $actor->can('view', $base), 403);

        $start = $dates['start_date'];
        $end = $dates['end_date'] ?? null;
        $terms = self::overlappingTerms($base, $member->id, $start, $end, lock: true);

        if (self::covers($terms, $start, $end)) {
            return;
        }

        $eligibleMember = $newMember ? null : $member;
        abort_unless($base === null || $base->trashed() || $base->isArchived()
            || self::mayAssign($duty, $base, $actor, $eligibleMember), 403);

        if ($base === null || $base->trashed() || $base->isArchived() || $terms->isNotEmpty()) {
            throw ValidationException::withMessages(['add_base_term' => __('dutiables.nesting.base_term_unavailable')]);
        }

        $assignments = app(DutyAssignmentService::class);
        $tenantId = app(DutyPolicy::class)->delegatedTenantId($actor, $base, $eligibleMember);
        abort_if($tenantId === null && ! $actor->can('update', $base), 403);

        $term = $assignments->startTerm($base, $member->id, $tenantId, $dates, actor: $actor);
        if ($term->end_date === null || $term->end_date->gte(today())) {
            $assignments->enforceTenantQuota($base, $tenantId, $actor, 'add_base_term', [DutiablePeriods::dates($term)]);
        }
    }

    private static function mayAssign(Duty $nested, Duty $base, User $actor, ?User $member): bool
    {
        return ! $base->trashed() && ! $base->isArchived()
            && $nested->institution_id === $base->institution_id
            && app(DutyPolicy::class)->managePeople($actor, $base, $member);
    }

    public static function requireCoverageForMove(Dutiable $term, Duty $duty, string $start, ?string $end): void
    {
        if ($duty->base_duty_id === null) {
            return;
        }

        $memberId = $term->dutiable_type === MorphMap::alias(User::class) ? $term->dutiable_id : null;
        $terms = self::overlappingTerms($duty->baseDuty()->first(), $memberId, $start, $end, lock: true)
            ->where('id', '!=', $term->id)->where('via_dutiable_id', '!=', $term->id);

        if (! self::covers($terms, $start, $end)) {
            throw ValidationException::withMessages(['duty_id' => __('dutiables.nesting.base_term_required')]);
        }
    }

    /** Whoever was chosen from this duty needs its term for as long as they hold the nested one. */
    public static function requireNestedCoverageWithout(Dutiable $term): void
    {
        $nested = Dutiable::query()->notEnded()
            ->whereIn('duty_id', Duty::query()->where('base_duty_id', $term->duty_id)->select('id'))
            ->where('dutiable_type', MorphMap::alias(User::class))->where('dutiable_id', $term->dutiable_id)
            ->overlapping($term->start_date->toDateString(), $term->end_date?->toDateString())
            ->with('duty')->lockForUpdate()->get();

        foreach ($nested as $row) {
            [$start, $end] = [$row->start_date->toDateString(), $row->end_date?->toDateString()];
            $terms = self::overlappingTerms($term->duty, $term->dutiable_id, $start, $end, lock: true);

            if (self::covers($terms, $start, $end) && ! self::covers($terms->where('id', '!=', $term->id), $start, $end)) {
                throw ValidationException::withMessages(['duty_id' => __('dutiables.nesting.move_leaves_nested', ['duty' => (string) $row->duty->name])]);
            }
        }
    }

    /** @return Collection<int, Dutiable> */
    private static function overlappingTerms(?Duty $base, ?string $memberId, string $start, ?string $end, bool $lock = false): Collection
    {
        if ($base === null || $memberId === null) {
            return collect();
        }

        return $base->dutiables()->where('dutiable_type', MorphMap::alias(User::class))
            ->where('dutiable_id', $memberId)->overlapping($start, $end)
            ->orderBy('id')->when($lock, fn ($query) => $query->lockForUpdate())
            ->get(['id', 'start_date', 'end_date', 'via_dutiable_id']);
    }

    /** @param Collection<int, Dutiable> $terms */
    private static function covers(Collection $terms, string $start, ?string $end): bool
    {
        return BaseTermCoverage::covers($terms->map(fn (Dutiable $row) => [
            'start' => $row->start_date->toDateString(),
            'end' => $row->end_date?->toDateString(),
        ]), $start, $end);
    }
}
