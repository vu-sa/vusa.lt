<?php

namespace App\Support\Surveys;

use App\Models\SurveySection;
use App\Models\SurveyTemplateVersion;
use Illuminate\Support\Collection;

final class SurveyOutline
{
    /** @param Collection<int, SurveySection> $sections */
    public static function render(Collection $sections): string
    {
        $titles = $sections->mapWithKeys(fn (SurveySection $section): array => [
            $section->id => ($section->order + 1).'. '.implode(' / ', array_filter($section->getTranslations('title'), filled(...))),
        ])->all();
        $codes = $sections->flatMap(fn (SurveySection $section) => $section->questions)->pluck('title', 'id')->all();
        $lines = [];

        foreach ($sections as $section) {
            $lines[] = 'Skiltis '.$titles[$section->id].self::template($section->templateVersion);
            $intro = implode(' / ', array_filter($section->getTranslations('intro'), filled(...)));
            if ($intro !== '') {
                $lines[] = $intro;
            }

            foreach ($section->questions as $question) {
                $lines[] = $question->outline().self::template($question->templateVersion);
                if ($question->visible_if !== null) {
                    $join = $question->visible_if['match'] === 'all' ? ' ir ' : ' arba ';
                    $rules = array_map(fn (array $rule): string => self::rule($rule, $codes), $question->visible_if['rules']);
                    $lines[] = '  Rodomas, kai '.implode($join, $rules);
                }
            }

            $lines[] = '  Toliau – '.self::destination($section->next_section_id, $section->ends_survey, $titles);
            if ($section->decides_by_question_id !== null) {
                $code = $codes[$section->decides_by_question_id];
                $lines[] = "  Šakojama pagal {$code}";
                foreach ($section->branches ?? [] as $branch) {
                    $lines[] = "  {$code} = {$branch['code']} → ".self::destination($branch['section_id'], $branch['ends'], $titles);
                }
            }
        }

        return implode("\n", $lines);
    }

    private static function template(?SurveyTemplateVersion $version): string
    {
        return $version === null ? '' : ' ('.trans('surveys.template.outline', [
            'name' => $version->template->getTranslation('name', 'lt'),
            'number' => $version->number,
        ], 'lt').')';
    }

    private static function destination(?string $id, bool $ends, array $titles): string
    {
        return $ends ? 'apklausos pabaiga' : ($titles[$id] ?? 'kita skiltis');
    }

    private static function rule(array $rule, array $codes): string
    {
        $label = match ($rule['operator']) {
            'is' => 'lygu',
            'is_not' => 'nelygu',
            'any_of' => 'vienas iš',
            'includes' => 'pažymėta',
            'excludes' => 'nepažymėta',
            'gte' => 'ne mažiau kaip',
            'lte' => 'ne daugiau kaip',
            'answered' => 'atsakyta',
            'not_answered' => 'neatsakyta',
            default => (string) $rule['operator'],
        };

        return implode(' ', array_filter([
            $codes[$rule['question_id']],
            $rule['row'] ?? '',
            $label,
            is_array($rule['value']) ? implode(', ', $rule['value']) : (string) $rule['value'],
        ], fn (string $part): bool => $part !== ''));
    }
}
