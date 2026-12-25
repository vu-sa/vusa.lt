<?php

namespace App\Enums;

enum StaffEvaluationProcedure: string
{
    case Attestation = 'attestation';
    case Competition = 'competition';

    public function label(?string $locale = null): string
    {
        return __("agenda_templates.staff_evaluation.procedures.{$this->value}", locale: $locale);
    }

    /** @return list<string> */
    public function aliases(): array
    {
        return $this === self::Competition ? ['konkursas'] : [];
    }
}
