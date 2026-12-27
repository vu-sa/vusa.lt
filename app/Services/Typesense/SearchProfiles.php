<?php

namespace App\Services\Typesense;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class SearchProfiles
{
    public const VERSION = 2;

    /** Scoped keys that hide more fields repeat these: an embedded exclude_fields replaces the client's. */
    public const EXCLUDED_FIELDS = 'body,search_text_lt,search_text_en';

    public static function cacheKey(string $collection): string
    {
        return 'typesense:search-profile:'.config('scout.prefix').$collection;
    }

    /** @return array<string, array<string, mixed>> */
    public static function all(bool $admin = false): array
    {
        $profiles = [];
        $collections = array_unique([...TypesenseCollectionConfig::getPublicCollectionBaseNames(), ...TypesenseCollectionConfig::getAdminCollectionBaseNames()]);
        $versions = Cache::many(array_map(self::cacheKey(...), $collections));
        foreach ($collections as $collection) {
            $model = TypesenseCollectionConfig::getModelForCollection($collection);
            $settings = config('scout.typesense.model-settings.'.$model);
            if (! $settings) {
                continue;
            }
            $ready = config('scout.typesense.search-profile-version', self::VERSION) >= self::VERSION
                && (int) ($versions[self::cacheKey($collection)] ?? 0) === self::VERSION;
            $profiles[$collection] = self::profile($collection, $settings, $ready, $admin);
        }

        return $profiles;
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    private static function profile(string $collection, array $settings, bool $ready, bool $admin): array
    {
        $schema = collect($settings['collection-schema']['fields'])->keyBy('name');
        $params = $settings['search-parameters'];
        [$fields, $weights] = self::weightedFields($collection, $params, $schema, $ready);
        $params['query_by'] = implode(',', $fields);
        $params['query_by_weights'] = implode(',', $weights);
        $params['infix'] = implode(',', array_map(fn ($field) => ($schema[$field]['infix'] ?? false) ? 'fallback' : 'off', $fields));
        $params['num_typos'] = implode(',', array_map(fn (string $field): int => self::allowedTypos($collection, $field), $fields));
        if ($admin) {
            $params['text_match_type'] = 'max_weight';
            $params['drop_tokens_threshold'] = 0;
        }
        $params['prefix'] = true;
        $params['exclude_fields'] = self::EXCLUDED_FIELDS;
        $params['highlight_fields'] = implode(',', $fields);
        $params['highlight_start_tag'] = '⟦';
        $params['highlight_end_tag'] = '⟧';
        $params['snippet_threshold'] = 24;

        return [
            'version' => $ready ? self::VERSION : 1,
            'parameters' => $params,
            'defaultSort' => $settings['collection-schema']['default_sorting_field'].':desc',
            'facetFields' => $schema->filter(fn ($field) => $field['facet'] ?? false)->keys()->all(),
            'sortFields' => $schema->filter(fn ($field) => ($field['index'] ?? true) && ($field['sort'] ?? in_array($field['type'], ['int32', 'int64', 'float', 'bool'], true)))->keys()->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $params
     * @param  Collection<string, array<string, mixed>>  $schema
     * @return array{list<string>, list<int|string>} searched fields and their weights, in query order
     */
    private static function weightedFields(string $collection, array $params, Collection $schema, bool $ready): array
    {
        $fields = explode(',', $params['query_by']);
        $weights = isset($params['query_by_weights']) ? explode(',', $params['query_by_weights']) : array_fill(0, count($fields), 1);
        if ($ready) {
            foreach (['body' => 2, 'search_text_lt' => 1, 'search_text_en' => 1] as $field => $weight) {
                if ($schema->has($field)) {
                    $fields[] = $field;
                    $weights[] = $weight;
                }
            }
        }
        foreach ($fields as $field) {
            if (! $schema->has($field) || ! str_starts_with($schema[$field]['type'], 'string')) {
                throw new \LogicException("Invalid search field {$collection}.{$field}");
            }
        }

        return [$fields, $weights];
    }

    private static function allowedTypos(string $collection, string $field): int
    {
        $exact = in_array($field, ['email', 'phone', 'alias', 'location', 'document_year', 'document_date_formatted'], true)
            || str_starts_with($field, 'search_text_')
            || ($collection === 'documents' && $field === 'body');

        return $exact ? 0 : 2;
    }
}
