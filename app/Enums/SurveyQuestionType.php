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

    public function label(): string
    {
        return match ($this) {
            self::ShortText => __('surveys.question_type.short_text'),
            self::LongText => __('surveys.question_type.long_text'),
            self::List => __('surveys.question_type.list'),
            self::MultipleChoice => __('surveys.question_type.multiple_choice'),
            self::FivePoint => __('surveys.question_type.five_point'),
        };
    }

    public function hasOptions(): bool
    {
        return in_array($this, [self::List, self::MultipleChoice], true);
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
