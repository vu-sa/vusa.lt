<?php

namespace App\Enums;

enum InstitutionPeriodState: string
{
    case Met = 'met';

    case DeclaredNone = 'declared_none';

    case NoInfo = 'no_info';

    public function label(): string
    {
        return __("visak.statistics.states.{$this->value}");
    }
}
