<?php

namespace App\Http\Controllers\Api\Admin;

use App\Actions\BuildUserIndexQuery;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\IndexUserRequest;
use App\Http\Resources\UserRowResource;
use App\Http\Traits\HasTanstackTables;
use App\Models\Duty;
use App\Models\User;
use App\Services\ModelAuthorizer;
use App\Services\TanstackTableService;
use App\Support\CollectionFacetCounts;
use App\Support\InstitutionPriority;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Attributes\Controllers\Authorize;

class UserApiController extends ApiController
{
    use HasTanstackTables;

    public function __construct(private TanstackTableService $tableService, private ModelAuthorizer $authorizer) {}

    #[Authorize('view', 'user')]
    public function photo(User $user): JsonResponse
    {
        $currentDuties = $user->current_duties()
            ->with(['institution:id,name,short_name,alias,tenant_id', 'institution.tenant', 'institution.types'])
            ->orderByDesc('dutiables.start_date')
            ->get(['duties.id', 'duties.name', 'duties.institution_id']);
        // The sort is stable, so equally prominent institutions keep the newest duty first.
        $duty = $currentDuties
            ->sortByDesc(fn (Duty $duty): int => $duty->institution === null ? -1 : InstitutionPriority::of($duty->institution))
            ->first();

        $locale = app()->getLocale();
        $institutionName = null;
        if ($duty?->institution !== null) {
            $short = (string) $duty->institution->getTranslation('short_name', $locale);
            $resolved = $short !== '' ? $short : (string) $duty->institution->getTranslation('name', $locale);
            $institutionName = $resolved !== '' ? $resolved : null;
        }

        return $this->jsonSuccess([
            'image' => $user->imageData('profile_photo'),
            'current_duty' => $duty !== null ? [
                'name' => (string) $duty->getTranslation('name', $locale),
                'use_original_duty_name' => (bool) $duty->pivot->use_original_duty_name,
                'institution' => $institutionName,
                'pronouns' => $user->getTranslations('pronouns') ?: null,
            ] : null,
            'current_duties_count' => $currentDuties->count(),
        ]);
    }

    #[Authorize('viewAny', User::class)]
    public function index(IndexUserRequest $request): JsonResponse
    {
        $query = fn (IndexUserRequest $request) => $this->applyTanstackFilters(
            BuildUserIndexQuery::execute($request, $this->authorizer),
            $request,
            $this->tableService,
            ['name', 'email', 'phone'],
            [
                'applySortBeforePagination' => true,
                'tenantRelation' => 'tenants',
                'permission' => 'users.read.padalinys',
                'handledFilters' => ['future_duty', 'membership', 'duplicates'],
            ],
        );

        $users = $this->withForceDeleteBlockers($query($request), $request, ['authoredComments', 'institutionCheckIns', ...User::countsWithTrashed('createdProblems')])->paginate($request->getPerPage());
        $this->appendForceDeleteBlockedReason($users->getCollection(), $request);

        return $this->jsonSuccess([
            'items' => $users->getCollection()
                ->map(fn (User $user): array => UserRowResource::make($user)->resolve($request))
                ->values(),
            'total' => $users->total(),
            'per_page' => $users->perPage(),
            'current_page' => $users->currentPage(),
            'last_page' => $users->lastPage(),
            'facets' => CollectionFacetCounts::forRequest($request, ['future_duty', 'membership', 'duplicates'], $query),
        ]);
    }
}
