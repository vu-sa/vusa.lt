<?php

namespace App\Policies;

use App\Models\User;

class StudyProgramPolicy extends ModelPolicy
{
    public function import(User $user): bool
    {
        return $this->authorizer->scope($user, 'studyPrograms.create.padalinys')->isAllScope
            && $this->authorizer->scope($user, 'studyPrograms.update.padalinys')->isAllScope
            && $this->authorizer->scope($user, 'studyPrograms.delete.padalinys')->isAllScope;
    }
}
