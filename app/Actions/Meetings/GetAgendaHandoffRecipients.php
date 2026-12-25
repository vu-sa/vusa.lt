<?php

namespace App\Actions\Meetings;

use App\Actions\GetInstitutionRepresentatives;
use App\Actions\GetInstitutionSecretaries;
use App\Models\Institution;
use App\Models\User;
use Illuminate\Support\Collection;

final class GetAgendaHandoffRecipients
{
    /** @return Collection<int, User> */
    public static function execute(Institution $receiver): Collection
    {
        $secretaries = GetInstitutionSecretaries::execute($receiver);

        return $secretaries->isNotEmpty() ? $secretaries : GetInstitutionRepresentatives::execute($receiver);
    }
}
