<?php

namespace App\Support\Activity;

use App\Support\ActivityFields;
use App\Support\Auditables;
use Illuminate\Database\Eloquent\Casts\AsArrayObject;
use Illuminate\Database\Eloquent\Casts\AsCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;

/** How a logged attribute is shown: its type, its label and the model it points at. */
final class ActivityField
{
    /**
     * @return array{0: class-string, 1: string}|null
     */
    public static function relation(string $ownerClass, string $key): ?array
    {
        return ActivityFields::RELATIONS[$ownerClass][$key] ?? ActivityFields::GENERIC_RELATIONS[$key] ?? null;
    }

    public static function type(string $ownerClass, string $key): string
    {
        if (self::relation($ownerClass, $key) !== null) {
            return 'relation';
        }

        $override = ActivityFields::OVERRIDES[$ownerClass][$key] ?? null;

        if ($override !== null) {
            return $override;
        }

        if (! class_exists($ownerClass)) {
            return 'text';
        }

        $instance = new $ownerClass;

        return $instance instanceof Model
            ? self::typeFromModel($instance, $key)
            : self::typeFromName($key);
    }

    private static function typeFromModel(Model $instance, string $key): string
    {
        $cast = $instance->getCasts()[$key] ?? null;
        $type = $cast === null ? null : self::typeFromCast($cast);

        if ($type !== null) {
            return $type;
        }

        return in_array($key, $instance->translatable ?? [], true) ? 'translatable' : self::typeFromName($key);
    }

    private static function typeFromCast(string $cast): ?string
    {
        return match (true) {
            in_array($cast, ['datetime', 'immutable_datetime'], true) || str_starts_with($cast, 'datetime:') => 'datetime',
            in_array($cast, ['date', 'immutable_date'], true) || str_starts_with($cast, 'date:') => 'date',
            in_array($cast, ['boolean', 'bool'], true) => 'boolean',
            // Object-cast classes that represent array/json structures.
            in_array($cast, ['array', 'json', 'collection'], true)
                || str_starts_with($cast, AsArrayObject::class)
                || str_starts_with($cast, AsCollection::class) => 'json',
            enum_exists($cast) => 'enum',
            default => null,
        };
    }

    private static function typeFromName(string $key): string
    {
        return match (true) {
            str_starts_with($key, 'is_') || str_starts_with($key, 'has_') => 'boolean',
            str_ends_with($key, '_at') => 'datetime',
            default => 'text',
        };
    }

    public static function label(string $ownerClass, string $key): string
    {
        $alias = self::entityKey($ownerClass);
        $candidates = [$key];

        if (str_ends_with($key, '_id')) {
            $candidates[] = substr($key, 0, -3);
        }

        if ($alias !== null) {
            foreach ($candidates as $candidate) {
                if (Lang::has("entities.{$alias}.{$candidate}")) {
                    return Str::ucfirst(__("entities.{$alias}.{$candidate}"));
                }
            }
        }

        foreach ($candidates as $candidate) {
            if (Lang::has("entities.common.{$candidate}")) {
                return Str::ucfirst(__("entities.common.{$candidate}"));
            }
        }

        return Str::headline($candidates[0]);
    }

    /** entities.php keys are camelCase, while some aliases are snake_case. */
    public static function entityKey(string $ownerClass): ?string
    {
        $alias = Auditables::aliasFor($ownerClass);

        return $alias === null ? null : Str::camel($alias);
    }
}
