<?php

namespace App\Enums;

enum AcademicPosition: string
{
    case Professor = 'professor';
    case AssociateProfessor = 'associate_professor';
    case Assistant = 'assistant';
    case JuniorAssistant = 'junior_assistant';
    case SeniorLecturer = 'senior_lecturer';
    case Lecturer = 'lecturer';
    case ChiefResearcher = 'chief_researcher';
    case SeniorResearcher = 'senior_researcher';
    case Researcher = 'researcher';
    case JuniorResearcher = 'junior_researcher';

    public function label(?string $locale = null): string
    {
        return __("agenda_templates.academic_positions.{$this->value}", locale: $locale);
    }
}
