<?php

namespace App\Services\Institutions;

use App\Enums\AgendaItemTemplate;

final class InstitutionPassTemplatesPresenter
{
    /** @return list<array{key: string, label: string, filter: array{key: string, label: string, options: list<array{value: string, label: string}>}|null}> */
    public static function options(bool $allowed): array
    {
        $templates = [];

        foreach ($allowed ? AgendaItemTemplate::passable() : [] as $template) {
            $definition = $template->definition();
            $schema = $definition->schema();
            $filter = null;

            foreach ($schema['fields'] as $field) {
                if ($field['key'] === $definition->passFilterField() && $field['options'] !== []) {
                    $filter = [
                        'key' => $field['key'],
                        'label' => $field['label'],
                        'options' => array_map(fn (array $option): array => ['value' => $option['value'], 'label' => $option['label']], $field['options']),
                    ];
                    break;
                }
            }

            $templates[] = ['key' => $schema['key'], 'label' => $schema['label'], 'filter' => $filter];
        }

        return $templates;
    }
}
