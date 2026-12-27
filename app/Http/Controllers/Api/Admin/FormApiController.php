<?php

namespace App\Http\Controllers\Api\Admin;

use App\Actions\BuildFormIndexQuery;
use App\Actions\CreateForm;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\IndexFormRequest;
use App\Http\Requests\StoreFormRequest;
use App\Http\Traits\HasTanstackTables;
use App\Models\Form;
use App\Services\FormAccessService;
use App\Services\FormRegistrationVisibilityService;
use App\Services\Forms\FormPresenter;
use App\Services\TanstackTableService;
use App\Support\CollectionFacetCounts;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Attributes\Controllers\Authorize;

class FormApiController extends ApiController
{
    use HasTanstackTables;

    public function __construct(
        private TanstackTableService $tableService,
        private FormAccessService $formAccess,
        private FormRegistrationVisibilityService $registrationVisibility,
    ) {}

    #[Authorize('viewAny', Form::class)]
    public function index(IndexFormRequest $request): JsonResponse
    {
        $user = $request->user();

        $query = fn (IndexFormRequest $request) => $this->applyTanstackFilters(
            BuildFormIndexQuery::execute($request, $user, $this->formAccess, $this->tableService),
            $request,
            $this->tableService,
            ['name', 'path'],
        );
        $forms = $query($request)->paginate($request->getPerPage());

        return $this->jsonSuccess([
            'items' => FormPresenter::tableRows($forms->getCollection(), $user, $this->registrationVisibility),
            'total' => $forms->total(),
            'per_page' => $forms->perPage(),
            'current_page' => $forms->currentPage(),
            'last_page' => $forms->lastPage(),
            'facets' => CollectionFacetCounts::forRequest($request, ['tenant.id'], $query),
        ]);
    }

    #[Authorize('create', Form::class)]
    public function store(StoreFormRequest $request): JsonResponse
    {
        $form = CreateForm::execute($request->validated())
            ->refresh()->load('tenant')->loadCount('registrations');

        $rows = FormPresenter::tableRows(collect([$form]), $request->user(), $this->registrationVisibility);

        return $this->jsonSuccess($rows[0], status: 201);
    }
}
