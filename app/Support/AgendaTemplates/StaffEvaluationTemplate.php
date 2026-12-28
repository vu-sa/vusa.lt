<?php

namespace App\Support\AgendaTemplates;

use App\Enums\AcademicPosition;
use App\Enums\AgendaItemTemplate;
use App\Enums\AgendaItemType;
use App\Enums\StaffEvaluationProcedure;
use App\Enums\TemplateFieldKind;
use App\Rules\FullPersonName;

class StaffEvaluationTemplate extends AgendaTemplateDefinition
{
    protected function template(): AgendaItemTemplate
    {
        return AgendaItemTemplate::StaffEvaluation;
    }

    #[\Override]
    public function requiresConfirmation(): bool
    {
        return true;
    }

    public function fields(): array
    {
        return [
            new TemplateField('full_name', TemplateFieldKind::Text, required: true, maxLength: 255),
            new TemplateField('position', TemplateFieldKind::Select, AcademicPosition::class, required: true),
            new TemplateField('procedure', TemplateFieldKind::Select, StaffEvaluationProcedure::class, required: true),
            new TemplateField('student_opinion', TemplateFieldKind::Textarea, group: 'student_position', maxLength: 5000),
            new TemplateField('student_grounds', TemplateFieldKind::Textarea, group: 'student_position', maxLength: 5000),
            new TemplateField('evaluation_form_notes', TemplateFieldKind::Textarea, group: 'student_position', maxLength: 5000),
            new TemplateField('other_members_arguments', TemplateFieldKind::Textarea, group: 'student_position', maxLength: 5000),
        ];
    }

    public function passFilterField(): string
    {
        return 'position';
    }

    public function carriedFields(): array
    {
        return ['full_name', 'position', 'procedure'];
    }

    /** Notes on the form and other members' arguments stay with the body that wrote them. */
    #[\Override]
    public function sharedPositionFields(): array
    {
        return ['student_opinion', 'student_grounds'];
    }

    public function rules(string $prefix = 'template_data'): array
    {
        $rules = parent::rules($prefix);
        $rules["{$prefix}.full_name"][] = new FullPersonName;

        return $rules;
    }

    public function title(array $data): ?string
    {
        $name = trim($data['full_name'] ?? '');
        $position = AcademicPosition::tryFrom($data['position'] ?? '')?->label('lt');
        $procedure = StaffEvaluationProcedure::tryFrom($data['procedure'] ?? '')?->label('lt');
        $title = implode(' — ', array_filter([$name, $position]));

        if ($title === '') {
            return null;
        }

        return $procedure === null ? $title : "{$title} ({$procedure})";
    }

    public function replacesStandardFields(): array
    {
        return ['description', 'student_position'];
    }

    public function defaultType(): AgendaItemType
    {
        return AgendaItemType::Voting;
    }

    public function fixedValues(): array
    {
        return ['brought_by_students' => false];
    }
}
