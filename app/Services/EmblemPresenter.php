<?php

namespace App\Services;

use App\Models\Emblem;

class EmblemPresenter
{
    /** @return array<string, array{name: string, description: string, hung: string|null}> */
    public static function forKinds(): array
    {
        $emblems = [];
        $locale = app()->getLocale();

        foreach (Emblem::query()->get(['alias', 'name', 'description', 'hung_line']) as $emblem) {
            $hung = $emblem->getTranslation('hung_line', $locale);

            $emblems['logo-'.$emblem->alias] = [
                'name' => (string) $emblem->getTranslation('name', $locale),
                'description' => (string) $emblem->getTranslation('description', $locale),
                'hung' => is_string($hung) && $hung !== '' ? $hung : null,
            ];
        }

        return $emblems;
    }
}
