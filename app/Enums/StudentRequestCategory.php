<?php

namespace App\Enums;

enum StudentRequestCategory: string
{
    case CourseCredit = 'course_credit';
    case PracticeCredit = 'practice_credit';
    case PracticeArrangement = 'practice_arrangement';
    case IndividualPlan = 'individual_plan';
    case ThesisChange = 'thesis_change';
    case Other = 'other';

    public function label(?string $locale = null): string
    {
        return __("agenda_templates.student_request.categories.{$this->value}", locale: $locale);
    }

    /**
     * Phrases of Lithuanian agenda titles that mean this kind of request; the longest match wins.
     *
     * @return list<string>
     */
    public function aliases(): array
    {
        return match ($this) {
            self::CourseCredit => [
                'dalyko įskaitymo', 'dalykų įskaitymas', 'dalykų įskaitymo', 'dalyko užskaitymas', 'dalyko užskaitymo',
                'dalykų užskaitymas', 'dalykų užskaitymo', 'įskaityti dalyką', 'įskaityti dalykus', 'užskaityti dalyką',
                'užskaityti dalykus', 'įskaityti išklausytus dalykus', 'užskaityti išklausytus dalykus', 'įskaityti modulį',
                'įskaityti modulius', 'užskaityti modulį', 'užskaityti modulius', 'kreditų įskaitymas', 'kreditų įskaitymo',
                'kreditų užskaitymas', 'kreditų užskaitymo', 'kompetencijų įskaitymas', 'kompetencijų įskaitymo',
                'kompetencijų pripažinimas', 'kompetencijų pripažinimo', 'įskaityti kompetencijas', 'rezultatų įskaitymas',
                'rezultatų įskaitymo', 'pasiekimų įskaitymas', 'pasiekimų įskaitymo',
            ],
            self::PracticeCredit => [
                'praktikos įskaitymo', 'praktikų įskaitymas', 'praktikų įskaitymo', 'praktikos užskaitymas',
                'praktikos užskaitymo', 'praktikų užskaitymas', 'praktikų užskaitymo', 'praktikos pripažinimas',
                'praktikos pripažinimo', 'išankstinės praktikos įskaitymas', 'išankstinės praktikos įskaitymo',
                'įskaityti praktiką', 'užskaityti praktiką', 'įskaityti profesinę praktiką', 'užskaityti profesinę praktiką',
                'įskaityti savanorystę', 'užskaityti savanorystę',
            ],
            self::PracticeArrangement => [
                'praktikos vieta', 'praktikos vietos', 'praktikos vietą', 'praktikos atlikimas', 'praktikos atlikimo',
                'prašymas atlikti praktiką', 'prašymo atlikti praktiką', 'tikslinė praktika', 'tikslinės praktikos',
                'tikslinę praktiką', 'išankstinė praktika', 'išankstinės praktikos', 'išankstinę praktiką',
            ],
            self::IndividualPlan => [
                'individualaus studijų plano', 'individualų studijų planą', 'individualųjį studijų planą',
                'individualūs studijų planai', 'individualių studijų planų', 'individualių studijų planai',
                'individualus planas', 'individualaus plano', 'individualų planą',
            ],
            self::ThesisChange => [
                'temos keitimas', 'temos keitimo', 'temos pakeitimas', 'temos pakeitimo', 'temų keitimo', 'temų pakeitimo',
                'pakeisti darbo temą', 'darbo vadovo keitimas', 'darbo vadovo keitimo', 'darbo vadovo pakeitimas',
                'darbo vadovo pakeitimo', 'pakeisti darbo vadovą',
            ],
            self::Other => ['studijuoti nuotoliu', 'mokytis nuotoliu'],
        };
    }
}
