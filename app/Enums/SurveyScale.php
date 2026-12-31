<?php

namespace App\Enums;

/** Starting points for a Likert question; the labels are copied onto the question, so editing them here changes no survey. */
enum SurveyScale: string
{
    case Agreement = 'agreement';
    case Satisfaction = 'satisfaction';
    case Frequency = 'frequency';
    case Quality = 'quality';

    private const int POINTS = 5;

    /** @return list<array{code: string, label: array{lt: string, en: string}}> */
    public function points(): array
    {
        return array_map(
            fn (int $point): array => ['code' => (string) $point, 'label' => self::text("{$this->value}.{$point}")],
            range(1, self::POINTS),
        );
    }

    /** @return array{scales: list<array{value: string, label: string, points: list<array{code: string, label: array{lt: string, en: string}}>}>, no_opinion: array{code: string, label: array{lt: string, en: string}}} */
    public static function options(): array
    {
        return [
            'scales' => array_map(fn (self $scale): array => [
                'value' => $scale->value,
                'label' => __("surveys.scales.{$scale->value}.name"),
                'points' => $scale->points(),
            ], self::cases()),
            'no_opinion' => ['code' => SurveyQuestionType::NO_OPINION, 'label' => self::text('no_opinion')],
        ];
    }

    /** @return array{lt: string, en: string} */
    private static function text(string $key): array
    {
        $fullKey = match ($key) {
            'agreement.4' => 'discussions.reactions.agree',
            'frequency.1' => 'users.last_action.never',
            default => "surveys.scales.{$key}",
        };

        return ['lt' => trans($fullKey, [], 'lt'), 'en' => trans($fullKey, [], 'en')];
    }
}
