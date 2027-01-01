<?php

namespace App\Enums;

/** @typescript */
enum SurveyTemplateKind: string
{
    case Question = 'question';
    case Section = 'section';
    case Survey = 'survey';

    public function label(): string
    {
        return match ($this) {
            self::Question => __('rich-content.form_question'),
            self::Section => __('activity.block.section'),
            self::Survey => __('surveys.singular'),
        };
    }

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $kind): array => [
            'value' => $kind->value,
            'label' => $kind->label(),
        ], self::cases());
    }
}
