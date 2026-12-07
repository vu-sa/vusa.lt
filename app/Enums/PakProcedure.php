<?php

namespace App\Enums;

enum PakProcedure: string
{
    case Attestation = 'attestation';
    case Competition = 'competition';

    public function label(?string $locale = null): string
    {
        return __("agenda_templates.pak.procedures.{$this->value}", locale: $locale);
    }
}
