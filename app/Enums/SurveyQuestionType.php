<?php

namespace App\Enums;

/** @typescript */
enum SurveyQuestionType: string
{
    case ShortText = 'S';
    case LongText = 'T';
    case List = 'L';
    case MultipleChoice = 'M';
    case FivePoint = '5';

    public function label(?string $locale = null): string
    {
        return match ($this) {
            self::ShortText => trans('surveys.question_type.short_text', [], $locale),
            self::LongText => trans('surveys.question_type.long_text', [], $locale),
            self::List => trans('surveys.question_type.list', [], $locale),
            self::MultipleChoice => trans('surveys.question_type.multiple_choice', [], $locale),
            self::FivePoint => trans('surveys.question_type.five_point', [], $locale),
        };
    }

    public function hasOptions(): bool
    {
        return in_array($this, [self::List, self::MultipleChoice], true);
    }

    /** @return list<string> */
    public function visibilityOperators(): array
    {
        $operators = match ($this) {
            self::List => ['is', 'is_not', 'any_of'],
            self::MultipleChoice => ['includes', 'excludes'],
            self::FivePoint => ['is', 'is_not', 'gte', 'lte'],
            default => [],
        };

        return [...$operators, 'answered', 'not_answered'];
    }

    public function themeName(): string
    {
        return match ($this) {
            self::ShortText => 'shortfreetext',
            self::LongText => 'longfreetext',
            self::List => 'listradio',
            self::MultipleChoice => 'multiplechoice',
            self::FivePoint => 'fivepointchoice',
        };
    }

    /**
     * @return list<array{value: string, label: string, hasOptions: bool}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $case): array => [
                'value' => $case->value,
                'label' => $case->label(),
                'hasOptions' => $case->hasOptions(),
            ],
            self::cases(),
        );
    }
}
