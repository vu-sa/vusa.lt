<?php

namespace App\Support\Dutiables;

use App\Models\Pivots\Dutiable;

/**
 * Normalised identity of a term's study scope and group note.
 * Used to tell distinct concurrent assignments on a study-programme-grouped duty apart from accidental duplicates.
 */
final class StudyScopeKey
{
    public static function forTerm(Dutiable $term): string
    {
        $term->loadMissing('studyPrograms');
        $note = $term->getTranslations('study_program_note');

        return self::encode(
            $term->studyPrograms->modelKeys(),
            $term->studyDegreeValues(),
            $note,
        );
    }

    /** @param array<string, mixed> $attributes */
    public static function forAttributes(array $attributes, ?Dutiable $fallback = null): string
    {
        if ($fallback !== null) {
            $fallback->loadMissing('studyPrograms');
        }

        $programIds = array_key_exists('study_program_ids', $attributes)
            ? (array) ($attributes['study_program_ids'] ?? [])
            : ($fallback?->studyPrograms->modelKeys() ?? []);

        $degrees = array_key_exists('study_degrees', $attributes)
            ? (array) ($attributes['study_degrees'] ?? [])
            : ($fallback?->studyDegreeValues() ?? []);

        if (array_key_exists('study_program_note', $attributes)) {
            $rawNote = $attributes['study_program_note'];
            $note = is_array($rawNote) ? $rawNote : ['lt' => (string) ($rawNote ?? ''), 'en' => ''];
        } else {
            $note = $fallback?->getTranslations('study_program_note') ?? [];
        }

        return self::encode($programIds, $degrees, $note);
    }

    /**
     * @param  array<int, mixed>  $programIds
     * @param  array<int, mixed>  $degrees
     * @param  array<string, mixed>  $note
     */
    private static function encode(array $programIds, array $degrees, array $note): string
    {
        $normalizedPrograms = array_values(array_unique(array_map(
            static fn (mixed $id): string => strtolower((string) $id),
            $programIds,
        )));
        sort($normalizedPrograms);

        $normalizedDegrees = array_values(array_unique(array_map(
            static fn (mixed $degree): string => (string) $degree,
            $degrees,
        )));
        sort($normalizedDegrees);

        return json_encode([
            'programs' => $normalizedPrograms,
            'degrees' => $normalizedDegrees,
            'note' => [
                'lt' => trim((string) ($note['lt'] ?? '')),
                'en' => trim((string) ($note['en'] ?? '')),
            ],
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }
}
