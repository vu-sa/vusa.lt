<?php

namespace App\Enums;

use App\Support\AgendaTemplates\AgendaTemplateDefinition;
use App\Support\AgendaTemplates\PakAgendaTemplate;

enum AgendaItemTemplate: string
{
    case Pak = 'pak';

    public function label(?string $locale = null): string
    {
        return __("agenda_templates.{$this->value}.label", locale: $locale);
    }

    public function definition(): AgendaTemplateDefinition
    {
        return match ($this) {
            self::Pak => new PakAgendaTemplate,
        };
    }
}
