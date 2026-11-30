<?php

namespace App\Enums;

/** @typescript */
enum SurveyTemplateKind: string
{
    case Question = 'question';
    case Section = 'section';
    case Survey = 'survey';

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $kind): array => [
            'value' => $kind->value,
            'label' => __("surveys.template.kind.{$kind->value}"),
        ], self::cases());
    }
}
