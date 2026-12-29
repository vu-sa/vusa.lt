<?php

namespace App\Policies;

use App\Models\Cadence;
use App\Models\User;

class CadencePolicy
{
    public function create(User $user): bool
    {
        return $user->can('manage-settings');
    }

    public function update(User $user, Cadence $cadence): bool
    {
        return $user->can('manage-settings');
    }

    public function delete(User $user, Cadence $cadence): bool
    {
        return $user->can('manage-settings');
    }
}
