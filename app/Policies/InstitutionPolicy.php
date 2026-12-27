<?php

namespace App\Policies;

use App\Models\Institution;
use App\Models\User;
use App\Services\InstitutionAccessService;
use App\Services\ModelAuthorizer;
use Illuminate\Database\Eloquent\Model;

class InstitutionPolicy extends ModelPolicy
{
    public function __construct(ModelAuthorizer $authorizer, private readonly InstitutionAccessService $institutions)
    {
        parent::__construct($authorizer);
    }

    public function merge(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function archive(User $user, Institution $institution): bool
    {
        return $this->update($user, $institution);
    }

    public function unarchive(User $user, Institution $institution): bool
    {
        return $this->update($user, $institution);
    }

    public function viewArchiveStatus(User $user, Institution $institution): bool
    {
        return $this->update($user, $institution);
    }

    /**
     * Every admin may open the collection: active institutions are public, and the scoped search
     * key adds the user's padalinys and own/related institutions when their permissions allow.
     */
    #[\Override]
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * The read-only record: an active institution is public (vusa.lt contacts), so anyone may
     * read its overview, members and public meetings; the rest stays behind `view()`.
     *
     * @param  Institution  $institution
     */
    public function viewSummary(User $user, Model $institution): bool
    {
        return $institution->isPubliclyVisible() || $this->view($user, $institution);
    }

    /**
     * Following means hearing about the institution's meetings, so a reader of the public face
     * may follow only where those meetings are public (followers get only what they may read).
     *
     * @param  Institution  $institution
     */
    public function follow(User $user, Model $institution): bool
    {
        return ($institution->isPubliclyVisible() && $institution->has_public_meetings) || $this->view($user, $institution);
    }

    /**
     * Determine whether the user can view the model.
     */
    #[\Override]
    public function view(User $user, Model $institution): bool
    {
        // Baseline: a member reads their own, related and secretaried institutions in full, role
        // or not — from election on, matching the non-ended duties ModelAuthorizer grants through.
        return $this->institutions->canAccessInstitution($user, $institution)
            || parent::view($user, $institution);
    }
}
