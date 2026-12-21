<?php

namespace App\Actions;

use App\Enums\ResponsibilityPurpose;
use App\Enums\SystemDutyType;
use App\Models\Duty;
use App\Models\User;
use App\Services\SystemDutyTypes;
use Illuminate\Database\Eloquent\Builder;

/** Who gets the Christmas greeting: everyone holding a student representative's or any coordinator's duty today. */
class ResolveSeasonGreetingAudience
{
    /** @return Builder<User> */
    public static function execute(): Builder
    {
        return self::holding(fn (Builder $duties) => $duties
            ->where(fn (Builder $duty) => self::represents($duty))
            ->orWhere(fn (Builder $duty) => self::coordinates($duty)));
    }

    /** @return Builder<User> */
    public static function representatives(): Builder
    {
        return self::holding(self::represents(...));
    }

    /** @return Builder<User> */
    public static function coordinators(): Builder
    {
        return self::holding(self::coordinates(...));
    }

    /**
     * @param  callable(Builder<Duty>): mixed  $matching
     * @return Builder<User>
     */
    private static function holding(callable $matching): Builder
    {
        return User::query()->whereHas('current_duties', fn (Builder $duties) => $duties
            ->where($duties->qualifyColumn('is_active'), true)
            ->where(fn (Builder $duty) => $matching($duty)));
    }

    /** @param Builder<Duty> $duty */
    private static function represents(Builder $duty): void
    {
        $duty->whereHas('roles', fn (Builder $roles) => $roles->where('purpose', ResponsibilityPurpose::StudentRepresentation));
    }

    /** @param Builder<Duty> $duty */
    private static function coordinates(Builder $duty): void
    {
        $typeIds = app(SystemDutyTypes::class)->idsWithDescendants(SystemDutyType::Coordinator);

        $duty->whereHas('types', fn (Builder $types) => $types->whereKey($typeIds))
            ->orWhereHas('roles', fn (Builder $roles) => $roles->where('purpose', ResponsibilityPurpose::StudentRepCoordination));
    }
}
