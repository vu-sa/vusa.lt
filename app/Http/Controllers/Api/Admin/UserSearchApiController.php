<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\UserSearchPurpose;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\Admin\SimilarUsersRequest;
use App\Http\Requests\Api\Admin\UserSearchRequest;
use App\Models\User;
use App\Services\Authorization\PermissionScope;
use App\Services\ModelAuthorizer as Authorizer;
use App\Services\UserSimilarityFinder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

/**
 * Admin people pickers use purpose-based search. Duplicate detection checks every tenant
 * so a new account can be matched to an existing person.
 */
class UserSearchApiController extends ApiController
{
    public function __construct(
        private readonly Authorizer $authorizer
    ) {}

    /**
     * Problems can pick from authorized tenants and unclaimed users.
     * Duty assignment can search across tenants. Emails outside the actor's tenants are masked.
     * Involvement can search across tenants without returning email addresses.
     */
    public function search(UserSearchRequest $request): JsonResponse
    {
        $search = $request->validated('search');
        $purpose = UserSearchPurpose::from($request->validated('purpose'));
        $user = $this->requireAuth($request);

        $permissions = $purpose->permissions();
        $grantedScopes = collect($permissions)
            ->map(fn (string $permission) => $this->authorizer->scope($user, $permission))
            ->filter(fn (PermissionScope $scope) => $scope->granted);

        if ($permissions !== [] && $grantedScopes->isEmpty()) {
            return $this->jsonForbidden();
        }

        $isAllScope = $grantedScopes->contains(fn (PermissionScope $scope) => $scope->isAllScope);
        $actorTenantIds = $grantedScopes->flatMap(fn (PermissionScope $scope) => $scope->tenantIds())->unique()->values();

        $query = User::query()
            ->select(['id', 'name', 'email', 'profile_photo_path'])
            ->withCount('duties')
            // Former members far outnumber current ones; rank the people in office first.
            ->withExists(['duties as is_current' => fn (Builder $q) => $q
                ->whereDate('dutiables.start_date', '<=', today())
                ->where(fn (Builder $dates) => $dates->whereNull('dutiables.end_date')
                    ->orWhereDate('dutiables.end_date', '>=', today())), 'current_or_upcoming_duties as has_unended_term'])
            ->withMax('duties as last_term_end', 'dutiables.end_date')
            // Qualify columns because the tenant relation joins several tables with an id.
            ->with('tenants:tenants.id,tenants.shortname')
            ->where(function (Builder $q) use ($search, $purpose, $isAllScope, $actorTenantIds): void {
                $q->whereLike('name', "%{$search}%", false)
                    ->when($purpose->usesEmail(), fn (Builder $email) => $email->orWhere(
                        // A partial address only matches people whose address the actor may read; anyone
                        // else needs the whole address, so the search cannot spell out a stranger's email.
                        fn (Builder $match) => $isAllScope
                            ? $match->whereLike('email', "%{$search}%", false)
                            : $match->where(fn (Builder $scoped) => $scoped
                                ->whereLike('email', "%{$search}%", false)
                                ->whereHas('duties.institution', fn (Builder $institution) => $institution->whereIn('tenant_id', $actorTenantIds)))
                                ->orWhere('email', $search)
                    ));
            })
            ->orderByDesc('is_current')
            ->orderBy('name');

        if (! $isAllScope && ! $purpose->searchesAllTenants()) {
            $query->where(function (Builder $outer) use ($actorTenantIds): void {
                $outer->whereHas('duties.institution', fn (Builder $q) => $q->whereIn('tenant_id', $actorTenantIds))
                    // Unclaimed users would otherwise be unreachable from any tenant.
                    ->orWhere(fn (Builder $unclaimed) => $unclaimed
                        ->whereDoesntHave('duties')
                        ->whereDoesntHave('roles'));
            });
        }

        // Counted from the scoped query, so it never hints at people the actor could not find.
        $former = (clone $query)->former();
        $formerCount = (clone $former)->count();

        $people = $query->notFormer()->limit(20)->get();

        if ($request->safe()->boolean('include_former')) {
            $people = $people->concat($former->limit(20)->get());
        }

        $users = $people->map(function (User $found) use ($purpose, $actorTenantIds, $isAllScope): array {
            $tenants = $found->tenants;
            $isFormer = $found->duties_count > 0 && ! $found->getAttribute('has_unended_term');

            $result = [
                'id' => $found->id,
                'name' => $found->name,
                'profile_photo_path' => $found->profile_photo_path,
                'duties_count' => $found->duties_count,
                'is_current' => (bool) $found->getAttribute('is_current'),
                'is_former' => $isFormer,
                'last_term_year' => $isFormer && $found->getAttribute('last_term_end')
                    ? (int) substr((string) $found->getAttribute('last_term_end'), 0, 4)
                    : null,
                'tenants' => $tenants->pluck('shortname')->unique()->values(),
            ];

            if ($purpose->usesEmail()) {
                // Includes people with no duty yet: they belong to no tenant the actor administers.
                $maskEmail = ! $isAllScope && $tenants->pluck('id')->intersect($actorTenantIds)->isEmpty();

                $result['email'] = $maskEmail ? UserSimilarityFinder::maskEmail($found->email) : $found->email;
            }

            return $result;
        });

        return $this->jsonSuccess($users, meta: ['former_count' => $formerCount]);
    }

    /**
     * Find possible duplicate accounts across tenants, masking email addresses.
     */
    public function similar(SimilarUsersRequest $request, UserSimilarityFinder $finder): JsonResponse
    {
        $actor = $this->requireAuth($request);

        if (! $actor->can('create', User::class)) {
            return $this->jsonForbidden();
        }

        $matches = $finder->find(
            $request->string('name')->toString(),
            $request->string('email')->toString(),
        );

        return $this->jsonSuccess($matches->map(fn (array $match) => [
            'id' => $match['user']->id,
            'name' => $match['user']->name,
            'reason' => $match['reason'],
            'tenants' => $match['user']->tenants->pluck('shortname')->unique()->values(),
            'duties_count' => $match['user']->duties_count,
            'email_masked' => UserSimilarityFinder::maskEmail($match['user']->email),
            'can_manage' => $actor->can('update', $match['user']),
        ])->values());
    }
}
