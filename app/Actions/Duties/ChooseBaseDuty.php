<?php

namespace App\Actions\Duties;

use App\Models\Duty;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ChooseBaseDuty
{
    /** @return Builder<Duty> */
    public static function candidates(?Duty $duty = null, bool $lock = false): Builder
    {
        $query = Duty::query()->whereNull('base_duty_id')
            ->where(fn (Builder $query) => $query->notArchived()->when(
                $duty?->base_duty_id,
                fn (Builder $query, string $held) => $query->orWhereKey($held),
            ));

        if ($duty !== null) {
            $linked = DB::table('ex_officio_duties');
            $outgoing = (clone $linked)->where('source_duty_id', $duty->id);
            $incoming = $linked->where('target_duty_id', $duty->id);
            $query->whereKeyNot($duty->id)
                ->whereNotIn('id', $lock ? $outgoing->lockForUpdate()->pluck('target_duty_id') : $outgoing->select('target_duty_id'))
                ->whereNotIn('id', $lock ? $incoming->lockForUpdate()->pluck('source_duty_id') : $incoming->select('source_duty_id'));

            if (self::hasChildren($duty, $lock)) {
                $query->whereIn('id', []);
            }
        }

        return $query->when($lock, fn (Builder $query) => $query->lockForUpdate());
    }

    public static function valid(string $baseId, string $institutionId, ?Duty $duty, array $targetIds, bool $lock = false): bool
    {
        return ! in_array(strtolower($baseId), array_map(strtolower(...), $targetIds), true)
            && self::candidates($duty, $lock)->where('institution_id', $institutionId)->whereKey($baseId)->first(['id']) !== null;
    }

    public static function apply(Duty $duty, array $data): void
    {
        $baseId = array_key_exists('base_duty_id', $data) ? $data['base_duty_id'] : $duty->base_duty_id;

        if ($duty->exists && $duty->isDirty('institution_id')) {
            if (self::hasChildren($duty, lock: true)) {
                throw ValidationException::withMessages(['institution_id' => __('dutiables.nesting.move_base')]);
            }

            if ($baseId === $duty->getOriginal('base_duty_id')) {
                $baseId = null;
            }
        }

        if ($baseId !== null && array_key_exists('base_duty_id', $data)
            && ! self::valid($baseId, $duty->institution_id, $duty->exists ? $duty : null, $data['ex_officio_target_duty_ids'] ?? [], lock: true)) {
            throw ValidationException::withMessages(['base_duty_id' => __('dutiables.nesting.invalid_base')]);
        }

        $duty->base_duty_id = $baseId;
    }

    private static function hasChildren(Duty $duty, bool $lock): bool
    {
        return $duty->nestedDuties()->withTrashed()->when($lock, fn (Builder $query) => $query->lockForUpdate())
            ->first(['id']) !== null;
    }
}
