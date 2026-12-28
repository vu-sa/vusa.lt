<?php

namespace App\Support\Activity;

use App\Enums\ModelEnum;
use App\Models\Activity;
use App\Models\ContentPart;
use App\Models\Pivots\AgendaItem;
use App\Models\Pivots\Dutiable;
use App\Models\Pivots\ReservationResource;
use App\Models\Role;
use App\Support\Auditables;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;

/** Names the record an activity is about, and the records it attached or detached. */
final class ActivitySubject
{
    /**
     * Prefers the loaded subject's own display name; falls back to what was logged about a
     * removed row, then to the model-type label (e.g. "Vote").
     */
    public static function label(Activity $activity): string
    {
        return self::fromSubject($activity->subject)
            ?? self::fromLoggedValues($activity->attribute_changes?->get('old') ?? [])
            ?? self::modelLabel($activity);
    }

    private static function fromSubject(?Model $subject): ?string
    {
        if ($subject instanceof Role) {
            return $subject->displayTitle();
        }

        if ($subject instanceof AgendaItem && $subject->template?->definition()->alwaysPrivate()) {
            return $subject->template->definition()->publicTitle(app()->getLocale());
        }

        if ($subject instanceof ContentPart) {
            return self::contentPartLabel($subject);
        }

        if ($subject instanceof Dutiable || $subject instanceof ReservationResource) {
            $name = ($subject instanceof Dutiable ? $subject->user : $subject->resource)?->name;

            return is_string($name) ? $name : null;
        }

        foreach (['title', 'name', 'label', 'lecturer', 'text'] as $attribute) {
            $value = $subject?->getAttribute($attribute);

            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return null;
    }

    /** @param  array<string, mixed>  $logged */
    private static function fromLoggedValues(array $logged): ?string
    {
        foreach (['title', 'name', 'label', 'lecturer'] as $attribute) {
            $value = $logged[$attribute] ?? null;
            $names = is_array($value) ? $value : ActivityValue::localeMap($value);
            $name = $names === null ? $value : (($names[app()->getLocale()] ?? null) ?: ($names['lt'] ?? null));

            if (is_string($name) && $name !== '') {
                return $name;
            }
        }

        return null;
    }

    private static function modelLabel(Activity $activity): string
    {
        $alias = Auditables::aliasFor($activity->subjectClass()) ?? 'record';
        $modelKey = 'entities.'.Str::camel($alias).'.model';

        return Lang::has($modelKey) ? Str::ucfirst(trans_choice($modelKey, 1)) : Str::headline($alias);
    }

    /**
     * ContentPart has neither `title` nor `name`, so it would otherwise
     * degrade to a bare "Content Part" for every block -- making a feed with
     * several edited blocks unreadable. Label by block type + 1-based
     * position instead, e.g. "Tekstas · #3".
     */
    private static function contentPartLabel(ContentPart $part): string
    {
        $blockLabel = Lang::has("activity.block.{$part->type}")
            ? __("activity.block.{$part->type}")
            : Str::headline($part->type);

        return __('activity.block_position', ['label' => $blockLabel, 'position' => $part->order + 1]);
    }

    /**
     * @param  list<array{id: string, label: mixed}>  $items
     * @return list<array{id: string, label: string}>
     */
    public static function relationItems(Activity $activity, string $relation, array $items): array
    {
        if ($activity->subjectClass() !== Role::class) {
            return $items;
        }

        return array_map(function (array $item) use ($relation): array {
            $label = $item['label'];

            if ($relation === 'permissions' && is_string($label)) {
                $label = self::permissionLabel($label);
            } elseif (is_string($label)) {
                $label = ActivityValue::localeMap($label) ?? $label;
            }

            if (is_array($label)) {
                $label = ($label[app()->getLocale()] ?? null) ?: ($label['lt'] ?? $item['id']);
            }

            return ['id' => $item['id'], 'label' => $label];
        }, $items);
    }

    private static function permissionLabel(string $name): string
    {
        $parts = explode('.', $name);

        if (count($parts) !== 3) {
            return $name;
        }

        [$resource, $ability, $scope] = $parts;
        $resourceKey = "responsibilities.matrix.resources.{$resource}";

        foreach (ModelEnum::cases() as $model) {
            if (Str::plural($model->label()) === $resource) {
                $resourceKey = "entities.{$model->label()}.model";
                break;
            }
        }

        $abilityKey = 'responsibilities.matrix.abilities.'.($ability === 'delete' && ! ModelEnum::isSoftDeletable($resource) ? 'delete_permanent' : $ability);
        $scopeKey = 'responsibilities.matrix.scopes.'.($scope === '*' ? 'all' : $scope);

        if (! Lang::has($resourceKey) || ! Lang::has($abilityKey) || ! Lang::has($scopeKey)) {
            return $name;
        }

        return trans_choice($resourceKey, 2).' · '.Str::lower(__($abilityKey)).' · '.Str::lower(__($scopeKey));
    }
}
