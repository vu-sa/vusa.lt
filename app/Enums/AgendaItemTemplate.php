<?php

namespace App\Enums;

use App\Support\AgendaTemplates\AgendaTemplateDefinition;
use App\Support\AgendaTemplates\StaffEvaluationTemplate;

/** @phpstan-import-type AgendaTemplateSchema from AgendaTemplateDefinition */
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
     * @return list<AgendaTemplateSchema>
     */
    public static function schemas(array $templates): array
    {
        return array_map(fn (self $template): array => $template->definition()->schema(), $templates);
    }
}
