<?php

namespace App\Enums;

use App\Support\AgendaTemplates\AgendaTemplateDefinition;
use App\Support\AgendaTemplates\StaffEvaluationTemplate;

enum AgendaItemTemplate: string
{
    case StaffEvaluation = 'staff_evaluation';

    public function label(?string $locale = null): string
    {
        return __("agenda_templates.{$this->value}.label", locale: $locale);
    }

    public function definition(): AgendaTemplateDefinition
    {
        return match ($this) {
            self::StaffEvaluation => app(StaffEvaluationTemplate::class),
        };
    }

    /**
     * @param  list<self>  $templates
     * @return list<array{key: string, label: string, always_private: bool, title_hint: string, title_example: string, fields: list<array{key: string, kind: string, required: bool, group: string|null, max_length: int|null, label: string, help: string|null, options: list<array{value: string, label: string}>}>, replaces: list<string>}>
     */
    public static function schemas(array $templates): array
    {
        return array_map(fn (self $template): array => $template->definition()->schema(), $templates);
    }
}
