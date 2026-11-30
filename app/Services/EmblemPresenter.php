<?php

namespace App\Services;

use App\Models\Emblem;

class EmblemPresenter
{
    /** @return array{name: string, description: string, hung: string|null}|null */
    public static function forKind(string $kind): ?array
    {
        return self::forKinds([$kind])[$kind] ?? null;
    }

    /** @param list<string> $kinds
     * @return array<string, array{name: string, description: string, hung: string|null}>
     */
    public static function forKinds(array $kinds): array
    {
        $aliases = [];
        foreach ($kinds as $kind) {
            if (str_starts_with($kind, 'logo-')) {
                $aliases[] = substr($kind, 5);
            }
        }

        if ($aliases === []) {
            return [];
        }

        $emblems = [];
        $locale = app()->getLocale();

        foreach (Emblem::query()->whereIn('alias', array_unique($aliases))->orderBy('alias')->get(['alias', 'name', 'description', 'hung_line']) as $emblem) {
            $emblems['logo-'.$emblem->alias] = self::text($emblem, $locale);
        }

        return $emblems;
    }

    /** @return array<string, array{name: string, description: string, hung: string|null}> */
    public static function translationsForKind(string $kind): array
    {
        if (! str_starts_with($kind, 'logo-')) {
            return [];
        }

        $emblem = Emblem::query()->where('alias', substr($kind, 5))->first(['name', 'description', 'hung_line']);
        if ($emblem === null) {
            return [];
        }

        $translations = [];
        foreach (config('app.locales') as $locale) {
            $translations[$locale] = self::text($emblem, $locale);
        }

        return $translations;
    }

    /** @return array{name: string, description: string, hung: string|null} */
    private static function text(Emblem $emblem, string $locale): array
    {
        $hung = $emblem->getTranslation('hung_line', $locale);

        return [
            'name' => (string) $emblem->getTranslation('name', $locale),
            'description' => (string) $emblem->getTranslation('description', $locale),
            'hung' => is_string($hung) && $hung !== '' ? $hung : null,
        ];
    }
}
