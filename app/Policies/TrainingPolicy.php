<?php

namespace App\Policies;

use App\Models\Training;
use App\Models\User;
use App\Services\ModelAuthorizer;

/** Trainings are part of the Wiki: everyone reads them, its editors (`knowledgeItems.*`) keep them. */
class TrainingPolicy
{
    public function __construct(private readonly ModelAuthorizer $authorizer) {}

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Training $training): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $this->authorizer->scope($user, 'knowledgeItems.create.padalinys')->granted;
    }

    public function update(User $user, Training $training): bool
    {
        return $this->target($user, $training->tenant_id, 'update');
    }

    public function delete(User $user, Training $training): bool
    {
        return $this->target($user, $training->tenant_id, 'delete');
    }

    /** Whether the user may keep a training in this unit (null = VU SA-wide). */
    public function target(User $user, ?int $tenantId, string $ability): bool
    {
        $scope = $this->authorizer->scope($user, "knowledgeItems.{$ability}.padalinys");

        return $scope->isAllScope || ($scope->granted && $tenantId !== null && $scope->tenantIds()->contains($tenantId));
    }
}
