<?php

namespace App\Services\Typesense;

use App\Support\Typesense\CollectionSchemaPlan;

class CollectionSchemaSync
{
    private const array FIELD_DEFAULTS = [
        'facet' => false,
        'optional' => false,
        'index' => true,
        'infix' => false,
        'stem' => false,
        'locale' => '',
    ];

    /**
     * @param  array<string, mixed>  $configured
     * @param  array<string, mixed>|null  $live
     */
    public function plan(array $configured, ?array $live, bool $fresh = false): CollectionSchemaPlan
    {
        if ($live === null) {
            return new CollectionSchemaPlan(create: true);
        }

        if ($fresh) {
            return new CollectionSchemaPlan(recreateReason: '--fresh was requested');
        }

        $defaultSort = $configured['default_sorting_field'] ?? '';
        if ($defaultSort !== ($live['default_sorting_field'] ?? '')) {
            return new CollectionSchemaPlan(recreateReason: 'default_sorting_field changed');
        }

        $expected = $this->fieldsByName($configured['fields']);
        $actual = $this->fieldsByName($live['fields']);
        $changed = [];
        foreach (array_intersect_key($expected, $actual) as $name => $field) {
            if ($field['type'] !== $actual[$name]['type']) {
                return new CollectionSchemaPlan(recreateReason: "field type changed for {$name}");
            }

            if ($this->attributesDiffer($field, $actual[$name])) {
                $changed[$name] = $field;
            }
        }

        $removed = $this->removedFields($expected, $actual);
        if (isset($changed[$defaultSort]) || isset($removed[$defaultSort])) {
            return new CollectionSchemaPlan(recreateReason: "default sorting field {$defaultSort} cannot be dropped");
        }

        return new CollectionSchemaPlan(
            changed: $changed,
            added: array_diff_key($expected, $actual),
            removed: $removed,
        );
    }

    /**
     * @param  list<array<string, mixed>>  $fields
     * @return array<string, array<string, mixed>>
     */
    private function fieldsByName(array $fields): array
    {
        $byName = array_column($fields, null, 'name');
        unset($byName['id']);

        return $byName;
    }

    /**
     * @param  array<string, mixed>  $expected
     * @param  array<string, mixed>  $actual
     */
    private function attributesDiffer(array $expected, array $actual): bool
    {
        $defaults = self::FIELD_DEFAULTS + [
            'sort' => in_array($expected['type'], ['int32', 'int64', 'float', 'bool', 'geopoint', 'geopoint[]', 'geopolygon'], true),
        ];

        $configured = $expected + $defaults;
        $live = $actual + $defaults;

        // A non-indexed field's implicit sort flag has no effect.
        if (! $configured['index'] && ! $live['index'] && ! array_key_exists('sort', $expected)) {
            unset($configured['sort']);
        }

        return $configured !== array_replace($configured, array_intersect_key($live, $configured));
    }

    /**
     * @param  array<string, array<string, mixed>>  $expected
     * @param  array<string, array<string, mixed>>  $actual
     * @return array<string, array<string, mixed>>
     */
    private function removedFields(array $expected, array $actual): array
    {
        $objectFields = array_filter($actual, static fn (array $field): bool => in_array($field['type'], ['object', 'object[]'], true));

        return array_filter(array_diff_key($actual, $expected), static function (array $field) use ($objectFields): bool {
            // Typesense discovers fields under object schemas from the imported documents.
            foreach (array_keys($objectFields) as $parent) {
                if (str_starts_with($field['name'], $parent.'.')) {
                    return false;
                }
            }

            return true;
        });
    }
}
