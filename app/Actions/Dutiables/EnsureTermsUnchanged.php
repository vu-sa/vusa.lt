<?php

namespace App\Actions\Dutiables;

use App\Enums\StudyLanguage;
use App\Models\Duty;
use App\Models\Pivots\Dutiable;
use App\Models\User;
use App\Services\Duties\DutyAssignmentService;
use Illuminate\Validation\ValidationException;

/**
 * A handover in the duty wizard sends whole lists built from the terms the page loaded, so saving
 * over a term someone has edited since would drop their edit.
 */
class EnsureTermsUnchanged
{
    public function __construct(private readonly DutyAssignmentService $assignments) {}

    /**
     * Call under the duty lock.
     *
     * @param  array<int, array{id: string, user_id: string, study_program_ids?: list<string>|null, study_degrees?: list<string>|null, languages?: list<string>|null, study_program_note?: array{lt?: string|null, en?: string|null}|null}>  $expectedTerms
     */
    public function execute(Duty $duty, ?int $tenantId, array $expectedTerms): void
    {
        foreach ($expectedTerms as $index => $expected) {
            $term = $this->assignments->manualTerms($duty->id, $expected['user_id'], $tenantId)->notEnded()
                ->with('studyPrograms')->lockForUpdate()->find($expected['id']);

            if ($term === null || self::stored($term) !== self::loaded($expected)) {
                throw ValidationException::withMessages(["expected_terms.$index" => __('dutiables.assign.term_changed', [
                    'name' => User::withTrashed()->find($expected['user_id'])->name ?? '',
                ])]);
            }
        }
    }

    /** @return array<string, mixed> */
    private static function stored(Dutiable $term): array
    {
        return self::comparable(
            $term->studyPrograms->modelKeys(),
            $term->studyDegreeValues(),
            $term->languages?->map(fn (StudyLanguage $language): string => $language->value)->all() ?? [],
            $term->getTranslations('study_program_note'),
        );
    }

    /**
     * @param  array<string, mixed>  $expected
     * @return array<string, mixed>
     */
    private static function loaded(array $expected): array
    {
        return self::comparable(
            $expected['study_program_ids'] ?? [],
            $expected['study_degrees'] ?? [],
            $expected['languages'] ?? [],
            $expected['study_program_note'] ?? [],
        );
    }

    /**
     * @param  array<int, string>  $programIds
     * @param  array<int, string>  $degrees
     * @param  array<int, string>  $languages
     * @param  array<string, string|null>  $note
     * @return array<string, mixed>
     */
    private static function comparable(array $programIds, array $degrees, array $languages, array $note): array
    {
        $sorted = fn (array $values): array => collect($values)->sort()->values()->all();

        return [
            'programmes' => $sorted(array_map(strtolower(...), $programIds)),
            'degrees' => $sorted($degrees),
            'languages' => $sorted($languages),
            'note' => ['lt' => trim($note['lt'] ?? ''), 'en' => trim($note['en'] ?? '')],
        ];
    }
}
