<?php

namespace App\Support\AgendaTemplates;

use App\Enums\AgendaItemTemplate;
use App\Enums\AgendaItemType;
use App\Enums\StudentRequestCategory;
use App\Enums\TemplateFieldKind;
use App\Rules\NoStudentNumber;

/** The item may be public, so no field asks for the student's name. */
class StudentRequestTemplate extends AgendaTemplateDefinition
{
    protected function template(): AgendaItemTemplate
    {
        return AgendaItemTemplate::StudentRequest;
    }

    public function fields(): array
    {
        return [
            new TemplateField('category', TemplateFieldKind::Select, StudentRequestCategory::class, required: true),
            new TemplateField('subject', TemplateFieldKind::Text, maxLength: 255),
        ];
    }

    #[\Override]
    public function alwaysPrivate(): bool
    {
        return false;
    }

    #[\Override]
    public function canBePassed(): bool
    {
        return false;
    }

    #[\Override]
    public function countsPlainItems(): bool
    {
        return false;
    }

    #[\Override]
    public function rules(string $prefix = 'template_data'): array
    {
        $rules = parent::rules($prefix);
        $rules["{$prefix}.subject"][] = new NoStudentNumber;

        return $rules;
    }

    public function title(array $data): ?string
    {
        $category = StudentRequestCategory::tryFrom($data['category'] ?? '');
        $subject = trim($data['subject'] ?? '');

        if ($category === null) {
            return $subject === '' ? null : $subject;
        }

        $title = $this->template()->label('lt');
        if ($category !== StudentRequestCategory::Other) {
            $title .= ' — '.$category->label('lt');
        }

        return $subject === '' ? $title : "{$title}: {$subject}";
    }

    public function replacesStandardFields(): array
    {
        return [];
    }

    #[\Override]
    public function publicTitle(string $locale): string
    {
        return $this->template()->label($locale);
    }

    #[\Override]
    public function defaultType(): AgendaItemType
    {
        return AgendaItemType::Voting;
    }
}
