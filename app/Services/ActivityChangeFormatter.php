<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Meeting;
use App\Support\Activity\ActivityField;
use App\Support\Activity\ActivitySubject;
use App\Support\Activity\ActivityValue;
use App\Support\ActivityFields;
use App\Support\MeetingTitle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Turns an activity's raw attribute_changes into typed, labelled, display-ready
 * changes -- and resolves relation ids (e.g. responsible_user_id) to display
 * names, batched once across a whole page of activities rather than once per
 * field per activity.
 *
 * Label and format resolution deliberately live here (server-side), not in
 * Vue: the field *type* is derivable only from the model's own casts/
 * translatable declaration, and batching relation lookups across a page needs
 * a single request-scoped pass. This is also what fixed the original bug of
 * Problem's field labels being reused verbatim for every other model.
 */
class ActivityChangeFormatter
{
    /**
     * Above this many plain-text characters on either side, a 'diff' field
     * degrades to the flat 'rich' placeholder instead of diffing -- a
     * head-truncated diff would otherwise reproduce the original 120-char
     * bug one order of magnitude out (two identical truncations, no visible
     * change). Generous on purpose: this should essentially never trigger
     * for a real Problem description or content block.
     */
    private const int DIFF_CHAR_CAP = 20000;

    /**
     * Attaches `formatted_changes`, `formatted_subject_label`, and (for
     * relation_updated events) `formatted_relation_change` to every activity
     * in the collection -- see App\Http\Resources\ActivityResource.
     *
     * @param  Collection<int, Activity>  $activities
     */
    public function prepare(Collection $activities): void
    {
        $resolved = $this->resolveRelations($this->collectRelationLookups($activities));

        foreach ($activities as $activity) {
            $activity->setAttribute('formatted_changes', $this->formatChanges($activity, $resolved));
            $activity->setAttribute('formatted_subject_label', ActivitySubject::label($activity));
            $activity->setAttribute('formatted_relation_change', $this->relationChange($activity));
        }
    }

    /**
     * @return array{relation: string, label: string, attached: list<array{id: string, label: string}>, detached: list<array{id: string, label: string}>}|null
     */
    protected function relationChange(Activity $activity): ?array
    {
        if ($activity->event !== 'relation_updated' || $activity->subject_type === null) {
            return null;
        }

        $properties = $activity->properties;
        $relation = $properties?->get('relation');

        if (! is_string($relation)) {
            return null;
        }

        return [
            'relation' => $relation,
            'label' => ActivityField::label((string) $activity->subjectClass(), $relation),
            'attached' => ActivitySubject::relationItems($activity, $relation, $properties->get('attached', [])),
            'detached' => ActivitySubject::relationItems($activity, $relation, $properties->get('detached', [])),
        ];
    }

    /**
     * @param  Collection<int, Activity>  $activities
     * @return array<class-string, list<int|string>>
     */
    protected function collectRelationLookups(Collection $activities): array
    {
        $lookups = [];

        foreach ($activities as $activity) {
            if ($activity->event !== 'updated' || $activity->subject_type === null) {
                continue;
            }

            $attributes = $activity->attribute_changes?->get('attributes') ?? [];
            $old = $activity->attribute_changes?->get('old') ?? [];

            foreach (array_unique([...array_keys($attributes), ...array_keys($old)]) as $key) {
                $relation = ActivityField::relation((string) $activity->subjectClass(), $key);

                if ($relation === null) {
                    continue;
                }

                [$targetClass] = $relation;

                foreach ([$attributes[$key] ?? null, $old[$key] ?? null] as $value) {
                    if ($value !== null && $value !== '') {
                        $lookups[$targetClass][] = $value;
                    }
                }
            }
        }

        return array_map(fn (array $ids) => array_values(array_unique($ids)), $lookups);
    }

    /**
     * @param  array<class-string, list<int|string>>  $lookups
     * @return array<class-string, array<int|string, string>>
     */
    protected function resolveRelations(array $lookups): array
    {
        $resolved = [];

        foreach ($lookups as $targetClass => $ids) {
            if (! class_exists($targetClass) || ! is_a($targetClass, Model::class, true)) {
                continue;
            }

            // A meeting's own title does not say whose it is.
            if ($targetClass === Meeting::class) {
                $resolved[$targetClass] = Meeting::withTrashed()->with('institutions')->findMany($ids)
                    ->mapWithKeys(fn (Meeting $meeting) => [$meeting->id => MeetingTitle::withInstitutions($meeting, app()->getLocale())])
                    ->all();

                continue;
            }

            // Resolve display attribute once via first matching relation definition.
            $displayAttribute = $this->displayAttributeFor($targetClass);

            if ($displayAttribute === null) {
                continue;
            }

            $resolved[$targetClass] = $targetClass::query()
                ->whereIn((new $targetClass)->getKeyName(), $ids)
                ->get()
                ->mapWithKeys(fn (Model $model) => [$model->getKey() => (string) ($model->getAttribute($displayAttribute) ?? $model->getKey())])
                ->all();
        }

        return $resolved;
    }

    protected function displayAttributeFor(string $targetClass): ?string
    {
        foreach (ActivityFields::RELATIONS as $fields) {
            foreach ($fields as [$class, $attribute]) {
                if ($class === $targetClass) {
                    return $attribute;
                }
            }
        }

        foreach (ActivityFields::GENERIC_RELATIONS as [$class, $attribute]) {
            if ($class === $targetClass) {
                return $attribute;
            }
        }

        return null;
    }

    /**
     * @param  array<class-string, array<int|string, string>>  $resolved
     * @return list<array{key: string, label: string, type: string, old: mixed, new: mixed, old_display: string|null, new_display: string|null}>
     */
    protected function formatChanges(Activity $activity, array $resolved): array
    {
        if ($activity->event !== 'updated' || $activity->subject_type === null) {
            return [];
        }

        // The column stores a morph alias; everything below reflects on the model class.
        $ownerClass = (string) $activity->subjectClass();
        $attributes = $activity->attribute_changes?->get('attributes') ?? [];
        $old = $activity->attribute_changes?->get('old') ?? [];

        $changes = [];

        foreach (array_unique([...array_keys($attributes), ...array_keys($old)]) as $key) {
            if (in_array($key, ActivityFields::HIDDEN_KEYS, true)) {
                continue;
            }

            $oldRaw = $old[$key] ?? null;
            $newRaw = $attributes[$key] ?? null;

            // Split translatable raw values into rows for only the locales that changed.
            $localeChanges = $this->localeMapChanges($ownerClass, $key, $oldRaw, $newRaw);

            if ($localeChanges !== null) {
                foreach ($localeChanges as $locale => [$localeOld, $localeNew]) {
                    $changes[] = $this->buildChange($ownerClass, $resolved, "{$key}.{$locale}", $key, $localeOld, $localeNew, $locale);
                }

                continue;
            }

            $changes[] = $this->buildChange($ownerClass, $resolved, $key, $key, $oldRaw, $newRaw);
        }

        return $changes;
    }

    /**
     * Detects a translatable field logged as a raw locale-map JSON string
     * and returns [locale => [old, new]] for every locale whose value
     * actually differs. Returns null for a legacy single-locale string (rows
     * logged before Problem::getActivitylogOptions() started using
     * useAttributeRawValues(), or a translatable field that never opted in),
     * which keeps today's single-row behaviour.
     *
     * @return array<string, array{0: ?string, 1: ?string}>|null
     */
    protected function localeMapChanges(string $ownerClass, string $key, mixed $oldRaw, mixed $newRaw): ?array
    {
        if (! class_exists($ownerClass) || ! is_a($ownerClass, Model::class, true)) {
            return null;
        }

        $instance = new $ownerClass;
        $translatable = $instance->translatable ?? [];

        if (! in_array($key, $translatable, true)) {
            return null;
        }

        $oldMap = ActivityValue::localeMap($oldRaw);
        $newMap = ActivityValue::localeMap($newRaw);

        if ($oldMap === null && $newMap === null) {
            return null;
        }

        $changes = [];

        foreach (array_unique([...array_keys($oldMap ?? []), ...array_keys($newMap ?? [])]) as $locale) {
            $localeOld = $oldMap[$locale] ?? null;
            $localeNew = $newMap[$locale] ?? null;

            if ($localeOld === $localeNew) {
                continue;
            }

            $changes[$locale] = [$localeOld, $localeNew];
        }

        return $changes;
    }

    /**
     * Builds one formatted change row. $typeKey is the base attribute name
     * (used to resolve type/label/HTML-source config), which differs from
     * $emitKey for a locale-expanded row (e.g. typeKey "description",
     * emitKey "description.lt").
     *
     * @param  array<class-string, array<int|string, string>>  $resolved
     * @return array{key: string, label: string, type: string, old: mixed, new: mixed, old_display: string|null, new_display: string|null}
     */
    protected function buildChange(string $ownerClass, array $resolved, string $emitKey, string $typeKey, mixed $oldRaw, mixed $newRaw, ?string $locale = null): array
    {
        $type = ActivityField::type($ownerClass, $typeKey);
        $label = ActivityField::label($ownerClass, $typeKey);

        if ($locale !== null) {
            $label = __('activity.field_locale', ['field' => $label, 'locale' => Str::upper($locale)]);
        }

        if ($type === 'diff') {
            $oldPlain = ActivityValue::diffPlainText($ownerClass, $typeKey, $oldRaw);
            $newPlain = ActivityValue::diffPlainText($ownerClass, $typeKey, $newRaw);
            $tooLong = mb_strlen($oldPlain ?? '') > self::DIFF_CHAR_CAP || mb_strlen($newPlain ?? '') > self::DIFF_CHAR_CAP;

            // Avoid diffs where HTML changed but plain text did not.
            if ($tooLong || $oldPlain === $newPlain) {
                $type = 'rich';
            }
        }

        // Omit raw old/new HTML for rich/diff types to avoid payload bloat.
        $skipRaw = in_array($type, ['rich', 'diff'], true);

        return [
            'key' => $emitKey,
            'label' => $label,
            'type' => $type,
            'old' => $skipRaw ? null : $this->rawValue($oldRaw),
            'new' => $skipRaw ? null : $this->rawValue($newRaw),
            'old_display' => ActivityValue::display($ownerClass, $typeKey, $type, $oldRaw, $resolved),
            'new_display' => ActivityValue::display($ownerClass, $typeKey, $type, $newRaw, $resolved),
        ];
    }

    protected function rawValue(mixed $value): mixed
    {
        if (is_array($value) || is_scalar($value) || $value === null) {
            return $value;
        }

        return (string) $value;
    }
}
