<?php

namespace App\Enums;

use App\Support\AgendaTemplates\AgendaTemplateDefinition;
use App\Support\AgendaTemplates\StaffEvaluationTemplate;
use App\Support\AgendaTemplates\StudentRequestTemplate;

/** @phpstan-import-type AgendaTemplateSchema from AgendaTemplateDefinition */
enum AgendaItemTemplate: string
{
    case StaffEvaluation = 'staff_evaluation';
    case StudentRequest = 'student_request';

    public function label(?string $locale = null): string
    {
        return __("agenda_templates.{$this->value}.label", locale: $locale);
    }

    public function definition(): AgendaTemplateDefinition
    {
        return match ($this) {
            self::StaffEvaluation => app(StaffEvaluationTemplate::class),
            self::StudentRequest => app(StudentRequestTemplate::class),
        };
    }

    /** @return list<self> */
    public static function passable(): array
    {
        return array_values(array_filter(self::cases(), fn (self $template): bool => $template->definition()->canBePassed()));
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
