<?php

namespace App\Http\Controllers\Admin;

use App\Actions\GetTenantsForUpserts;
use App\Enums\SurveyQuestionType;
use App\Http\Controllers\AdminController;
use App\Http\Requests\IndexSurveyQuestionTemplateRequest;
use App\Http\Requests\StoreSurveyQuestionTemplateRequest;
use App\Http\Requests\UpdateSurveyQuestionTemplateRequest;
use App\Http\Traits\HandlesSoftDeletes;
use App\Http\Traits\HasTanstackTables;
use App\Models\SurveyQuestionTemplate;
use App\Services\ModelAuthorizer;
use App\Services\Surveys\SurveyQuestionTemplatePresenter;
use App\Services\TanstackTableService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Inertia\Inertia;
use Inertia\Response;

class SurveyQuestionTemplateController extends AdminController
{
    use HandlesSoftDeletes, HasTanstackTables;

    public function __construct(private ModelAuthorizer $authorizer) {}

    #[Authorize('viewAny', SurveyQuestionTemplate::class)]
    public function index(IndexSurveyQuestionTemplateRequest $request, TanstackTableService $tables): Response
    {
        $user = $request->user();
        $query = $this->applyTanstackFilters(
            SurveyQuestionTemplate::query()->with('tenant'),
            $request,
            $tables,
            ['title', 'question'],
            [
                'tenantRelation' => 'tenant',
                'permission' => 'surveys.read.padalinys',
                'permissionOrInclude' => fn (Builder $query) => $query->orWhereNull('tenant_id'),
            ],
        );

        return Inertia::render('Admin/Surveys/IndexSurveyQuestionTemplate', [
            'templates' => SurveyQuestionTemplatePresenter::index($query->paginate($request->getPerPage())->withQueryString(), $user),
            'filters' => $request->getFilters(),
            'sorting' => $request->getSorting(),
            'showDeleted' => $request->getShowDeleted(),
            'deletedCount' => $this->getTrashedCount($query),
            'questionTypes' => SurveyQuestionType::options(),
            'canCreate' => $user->can('create', SurveyQuestionTemplate::class),
        ]);
    }

    #[Authorize('create', SurveyQuestionTemplate::class)]
    public function create(Request $request): Response
    {
        return Inertia::render('Admin/Surveys/CreateSurveyQuestionTemplate', [
            'assignableTenants' => GetTenantsForUpserts::execute($request->user(), 'surveys.create.padalinys', $this->authorizer),
            'questionTypes' => SurveyQuestionType::options(),
            'canShareGlobally' => $this->authorizer->allows($request->user(), 'surveys.create.*'),
        ]);
    }

    #[Authorize('create', SurveyQuestionTemplate::class)]
    public function store(StoreSurveyQuestionTemplateRequest $request): RedirectResponse
    {
        // Authorized in StoreSurveyQuestionTemplateRequest: sharing requires global create scope.
        SurveyQuestionTemplate::create($request->attributesForTemplate());

        return redirect()->route('surveyQuestionTemplates.index')
            ->with('success', $this->entityMessage('created', 'surveyQuestionTemplate'));
    }

    #[Authorize('update', 'surveyQuestionTemplate')]
    public function edit(Request $request, SurveyQuestionTemplate $surveyQuestionTemplate): Response
    {
        return Inertia::render('Admin/Surveys/EditSurveyQuestionTemplate', [
            'template' => SurveyQuestionTemplatePresenter::edit($surveyQuestionTemplate),
            'assignableTenants' => GetTenantsForUpserts::execute($request->user(), 'surveys.update.padalinys', $this->authorizer),
            'questionTypes' => SurveyQuestionType::options(),
            'canShareGlobally' => $this->authorizer->allows($request->user(), 'surveys.update.*'),
        ]);
    }

    #[Authorize('update', 'surveyQuestionTemplate')]
    public function update(UpdateSurveyQuestionTemplateRequest $request, SurveyQuestionTemplate $surveyQuestionTemplate): RedirectResponse
    {
        // Authorized in UpdateSurveyQuestionTemplateRequest: sharing requires global update scope.
        $surveyQuestionTemplate->update($request->attributesForTemplate());

        return redirect()->route('surveyQuestionTemplates.index')
            ->with('success', $this->entityMessage('updated', 'surveyQuestionTemplate'));
    }

    #[Authorize('delete', 'surveyQuestionTemplate')]
    public function destroy(SurveyQuestionTemplate $surveyQuestionTemplate): RedirectResponse
    {
        $surveyQuestionTemplate->delete();

        return redirect()->route('surveyQuestionTemplates.index')
            ->with('info', $this->entityMessage('deleted', 'surveyQuestionTemplate'));
    }

    #[Authorize('restore', 'surveyQuestionTemplate')]
    public function restore(SurveyQuestionTemplate $surveyQuestionTemplate): RedirectResponse
    {
        return $this->restoreModel($surveyQuestionTemplate);
    }

    #[Authorize('forceDelete', 'surveyQuestionTemplate')]
    public function forceDelete(SurveyQuestionTemplate $surveyQuestionTemplate): RedirectResponse
    {
        return $this->forceDeleteModel($surveyQuestionTemplate);
    }
}
