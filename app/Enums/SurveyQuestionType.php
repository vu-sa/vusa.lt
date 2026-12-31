<?php

namespace App\Enums;

/** @typescript */
enum SurveyQuestionType: string
{
    /** LimeSurvey's own answer for the "Kita" choice of a single choice or dropdown question. */
    public const string OTHER_ANSWER = '-oth-';

    /** Our rule value for the "Kita" box of a multiple choice question; also its column suffix. */
    public const string OTHER_BOX = 'other';

    public const string NO_OPINION = 'NA';

    case ShortText = 'short_text';
    case LongText = 'long_text';
    case SingleChoice = 'single_choice';
    case Dropdown = 'dropdown';
    case MultipleChoice = 'multiple_choice';
    case YesNo = 'yes_no';
    case FivePoint = 'five_point';
    case Likert = 'likert';
    case LikertMatrix = 'likert_matrix';
    case Number = 'number';
    case Date = 'date';

    public function label(?string $locale = null): string
    {
        $key = match ($this) {
            self::YesNo => 'entities.formField.type_options.boolean',
            self::Number => 'entities.formField.type_options.number',
            self::Date => 'forms.fields.date',
            default => "surveys.question_type.{$this->value}",
        };

        return trans($key, [], $locale);
    }

    public function limeSurveyType(): string
    {
        return match ($this) {
            self::ShortText => 'S',
            self::LongText => 'T',
            self::SingleChoice, self::Likert => 'L',
            self::Dropdown => '!',
            self::MultipleChoice => 'M',
            self::YesNo => 'Y',
            self::FivePoint => '5',
            self::LikertMatrix => 'F',
            self::Number => 'N',
            self::Date => 'D',
        };
    }

    public function themeName(): string
    {
        return match ($this) {
            self::ShortText => 'shortfreetext',
            self::LongText => 'longfreetext',
            self::SingleChoice, self::Likert => 'listradio',
            self::Dropdown => 'list_dropdown',
            self::MultipleChoice => 'multiplechoice',
            self::YesNo => 'yesno',
            self::FivePoint => '5pointchoice',
            self::LikertMatrix => 'arrays/array',
            self::Number => 'numerical',
            self::Date => 'date',
        };
    }

    public function hasOptions(): bool
    {
        return in_array($this, [self::SingleChoice, self::Dropdown, self::MultipleChoice, self::Likert, self::LikertMatrix], true);
    }

    public function hasRows(): bool
    {
        return $this === self::LikertMatrix;
    }

    public function hasScale(): bool
    {
        return in_array($this, [self::Likert, self::LikertMatrix], true);
    }

    public function allowsOther(): bool
    {
        return in_array($this, [self::SingleChoice, self::Dropdown, self::MultipleChoice], true);
    }

    /** Options LimeSurvey stores as answers, whose codes it cuts after five characters. */
    public function hasAnswerOptions(): bool
    {
        return $this->hasOptions() && $this !== self::MultipleChoice;
    }

    public function canDecide(): bool
    {
        return in_array($this, [self::SingleChoice, self::Dropdown, self::YesNo, self::Likert], true);
    }

    public function isNumeric(): bool
    {
        return in_array($this, [self::FivePoint, self::Number], true);
    }

    /** @return list<string> */
    public function visibilityOperators(): array
    {
        $operators = match ($this) {
            self::SingleChoice, self::Dropdown => ['is', 'is_not', 'any_of'],
            self::YesNo => ['is', 'is_not'],
            self::MultipleChoice => ['includes', 'excludes'],
            self::Likert, self::LikertMatrix => ['is', 'is_not', 'any_of', 'gte', 'lte'],
            self::FivePoint, self::Number => ['is', 'is_not', 'gte', 'lte'],
            default => [],
        };

        return [...$operators, 'answered', 'not_answered'];
    }

    /**
     * Every answer a rule or a branch may name.
     *
     * @param  list<array{code: string, ...}>  $options
     * @return list<string>
     */
    public function answerCodes(array $options, bool $hasOther = false): array
    {
        $codes = match (true) {
            $this === self::YesNo => ['Y', 'N'],
            $this === self::FivePoint => ['1', '2', '3', '4', '5'],
            $this->hasOptions() => array_map(fn (array $option): string => (string) $option['code'], $options),
            default => [],
        };

        if ($hasOther && $this->allowsOther()) {
            $codes[] = $this === self::MultipleChoice ? self::OTHER_BOX : self::OTHER_ANSWER;
        }

        return $codes;
    }

    /**
     * What a question of this type keeps from the submitted fields.
     *
     * @param  array<string, mixed>  $input
     * @return array{options: list<array<string, mixed>>|null, rows: list<array<string, mixed>>|null, has_other: bool, number_min: int|float|null, number_max: int|float|null, is_integer: bool}
     */
    public function fields(array $input): array
    {
        $isNumber = $this === self::Number;

        return [
            'options' => $this->hasOptions() ? ($input['options'] ?? null) : null,
            'rows' => $this->hasRows() ? ($input['rows'] ?? null) : null,
            'has_other' => $this->allowsOther() && ($input['has_other'] ?? false),
            'number_min' => $isNumber ? ($input['number_min'] ?? null) : null,
            'number_max' => $isNumber ? ($input['number_max'] ?? null) : null,
            'is_integer' => $isNumber && ($input['is_integer'] ?? false),
        ];
    }

    /**
     * @return list<array{value: string, label: string, hasOptions: bool, hasRows: bool, hasScale: bool, allowsOther: bool, canDecide: bool, isNumber: bool, operators: list<string>}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $case): array => [
                'value' => $case->value,
                'label' => $case->label(),
                'hasOptions' => $case->hasOptions(),
                'hasRows' => $case->hasRows(),
                'hasScale' => $case->hasScale(),
                'allowsOther' => $case->allowsOther(),
                'canDecide' => $case->canDecide(),
                'isNumber' => $case === self::Number,
                'operators' => $case->visibilityOperators(),
            ],
            self::cases(),
        );
    }
}
