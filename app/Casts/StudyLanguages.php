<?php

namespace App\Casts;

use App\Enums\StudyLanguage;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Database\Eloquent\SerializesCastableAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/** @implements CastsAttributes<Collection<int, StudyLanguage>, iterable<StudyLanguage|string>> */
class StudyLanguages implements CastsAttributes, SerializesCastableAttributes
{
    public bool $withoutObjectCaching = true;

    public function get(Model $model, string $key, mixed $value, array $attributes): ?Collection
    {
        return $this->ordered($value === null ? [] : json_decode($value, true, flags: JSON_THROW_ON_ERROR));
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        $languages = $this->ordered($value ?? []);

        return $languages === null ? null : json_encode($languages, JSON_THROW_ON_ERROR);
    }

    /** @return list<string> */
    public function serialize(Model $model, string $key, mixed $value, array $attributes): array
    {
        return $value->map(fn (StudyLanguage $language): string => $language->value)->all();
    }

    /**
     * @param  iterable<StudyLanguage|string>  $value
     * @return Collection<int, StudyLanguage>|null
     */
    private function ordered(iterable $value): ?Collection
    {
        $chosen = [];

        foreach ($value as $language) {
            $language = $language instanceof StudyLanguage ? $language : StudyLanguage::from($language);
            $chosen[$language->value] = $language;
        }

        if ($chosen === []) {
            return null;
        }

        /** @var list<StudyLanguage> $ordered */
        $ordered = array_values(array_filter(StudyLanguage::cases(), fn (StudyLanguage $language): bool => isset($chosen[$language->value])));

        return new Collection($ordered);
    }
}
