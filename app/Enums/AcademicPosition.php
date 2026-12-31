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

    /** @return list<string> */
    public function aliases(): array
    {
        return match ($this) {
            self::Professor => ['profesoriaus', 'profesorė', 'profesorės'],
            self::AssociateProfessor => ['docento', 'docentė', 'docentės'],
            self::Assistant => ['asistento', 'asistentė', 'asistentės'],
            self::JuniorAssistant => ['jaunesniojo asistento', 'jaunesnioji asistentė', 'jaunesniosios asistentės'],
            self::SeniorLecturer => ['vyresniojo lektoriaus', 'vyresnioji lektorė', 'vyresniosios lektorės'],
            self::Lecturer => ['lektoriaus', 'lektorė', 'lektorės'],
            self::ChiefResearcher => ['vyriausiojo mokslo darbuotojo', 'vyriausioji mokslo darbuotoja', 'vyriausiosios mokslo darbuotojos'],
            self::SeniorResearcher => ['vyresniojo mokslo darbuotojo', 'vyresnioji mokslo darbuotoja', 'vyresniosios mokslo darbuotojos', 'vyr. mokslo darbuotojas', 'vyr. mokslo darbuotojo', 'vyr. mokslo darbuotoja', 'vyr. mokslo darbuotojos'],
            self::Researcher => ['mokslo darbuotojo', 'mokslo darbuotoja', 'mokslo darbuotojos'],
            self::JuniorResearcher => ['jaunesniojo mokslo darbuotojo', 'jaunesnioji mokslo darbuotoja', 'jaunesniosios mokslo darbuotojos', 'jaun. mokslo darbuotojas', 'jaun. mokslo darbuotojo', 'jaun. mokslo darbuotoja', 'jaun. mokslo darbuotojos'],
        };
    }
}
