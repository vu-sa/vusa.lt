<?php

namespace App\Policies;

use App\Models\CadenceStart;
use App\Models\Institution;
use App\Models\User;

class CadenceStartPolicy
{
    public function createFor(User $user, Institution $institution): bool
    {
        return $user->can('update', $institution);
    }

    public function update(User $user, CadenceStart $start): bool
    {
        return $start->institution !== null && $user->can('update', $start->institution);
    }

    public function delete(User $user, CadenceStart $start): bool
    {
        return $this->update($user, $start);
    }
}
