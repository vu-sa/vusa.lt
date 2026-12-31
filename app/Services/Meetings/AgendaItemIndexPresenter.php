<?php

namespace App\Services\Meetings;

use App\Enums\AgendaItemTemplate;
use App\Models\Institution;
use App\Models\InstitutionType;
use App\Support\AgendaTemplates\AgendaTemplateDefinition;

/** @phpstan-import-type AgendaTemplateSchema from AgendaTemplateDefinition */
final class AgendaItemIndexPresenter
{
    /** @return list<AgendaTemplateSchema> */
    public static function templates(): array
    {
        return AgendaItemTemplate::schemas(AgendaItemTemplate::cases());
    }

    /** @return list<array{id: int, title: string, templates: list<string>}> */
    public static function institutionTypes(): array
    {
        $types = [];
        foreach (InstitutionType::query()->get() as $type) {
            $templates = [];
            foreach (Institution::agendaTemplatesForTypes([$type]) as $template) {
                $templates[] = $template->value;
            }

            $types[] = [
                'id' => $type->id,
                'title' => (string) $type->getTranslation('title', app()->getLocale()),
                'templates' => $templates,
            ];
        }

        return $types;
    }
}
