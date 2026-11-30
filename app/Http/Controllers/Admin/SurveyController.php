<?php

namespace App\Http\Controllers\Admin;

use App\Actions\GetTenantsForUpserts;
use App\Actions\Surveys\DeleteSurvey;
use App\Actions\Surveys\RequestSurveyApproval;
use App\Actions\Surveys\SyncSurveyQuestions;
use App\Actions\Surveys\UpdateSurvey;
use App\Enums\SurveyQuestionType;
use App\Enums\SurveyStatus;
use App\Http\Controllers\AdminController;
use App\Http\Requests\IndexSurveyRequest;
use App\Http\Requests\StoreSurveyRequest;
use App\Http\Requests\SyncSurveyQuestionsRequest;
use App\Http\Requests\UpdateSurveyRequest;
use App\Http\Traits\HandlesSoftDeletes;
use App\Http\Traits\HasTanstackTables;
use App\Jobs\PublishSurveyToLimeSurveyJob;
use App\Jobs\SyncSurveyStatsJob;
use App\Models\Survey;
use App\Models\SurveyQuestionTemplate;
use App\Services\LimeSurvey\LimeSurveyClient;
use App\Services\ModelAuthorizer;
use App\Services\PostCreateRedirect;
use App\Services\Surveys\SurveyAccessService;
use App\Services\Surveys\SurveyPresenter;
use App\Services\Surveys\SurveyQuestionTemplatePresenter;
use App\Services\TanstackTableService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Inertia\Inertia;
use Inertia\Response;

class SurveyController extends AdminController
{
    use HandlesSoftDeletes, HasTanstackTables;

    public function __construct(private ModelAuthorizer $authorizer) {}

    #[Authorize('viewAny', Survey::class)]
    public function index(IndexSurveyRequest $request, TanstackTableService $tables, SurveyAccessService $access): Response
    {
        $user = $request->user();
        $query = $this->applyTanstackFilters(
            Survey::query()->with('tenant')->withCount('questions'),
            $request,
            $tables,
            ['name'],
            [
                'tenantRelation' => 'tenant',
                'permission' => 'surveys.read.padalinys',
                'permissionOrInclude' => fn (Builder $query) => $access->includePendingReviews($query, $user),
            ],
        );

        return Inertia::render('Admin/Surveys/IndexSurvey', [
            'surveys' => SurveyPresenter::index($query->paginate($request->getPerPage())->withQueryString(), $user),
            'filters' => $request->getFilters(),
            'sorting' => $request->getSorting(),
            'showDeleted' => $request->getShowDeleted(),
            'deletedCount' => $this->getTrashedCount($query),
            'statusOptions' => SurveyStatus::options(),
            'canCreate' => $user->can('create', Survey::class),
        ]);
    }

    #[Authorize('create', Survey::class)]
    public function create(Request $request): Response
    {
        return Inertia::render('Admin/Surveys/CreateSurvey', [
            'assignableTenants' => GetTenantsForUpserts::execute($request->user(), 'surveys.create.padalinys', $this->authorizer),
        ]);
    }

    #[Authorize('create', Survey::class)]
    public function store(StoreSurveyRequest $request, PostCreateRedirect $redirect): RedirectResponse
    {
        $survey = new Survey($request->validated());
        $survey->createdBy()->associate($request->user());
        $survey->save();

        return redirect($redirect->url($request->user(), $survey, 'surveys.show', 'view', 'surveys.index'))
            ->with('success', $this->entityMessage('created', 'survey'));
    }

    #[Authorize('view', 'survey')]
    public function show(Request $request, Survey $survey, LimeSurveyClient $client): Response
    {
        $survey->loadMissing(['tenant', 'questions', 'approvals.user']);
        $templates = $request->user()->can('update', $survey)
            ? SurveyQuestionTemplate::query()->availableTo($survey->tenant_id)->orderBy('order')->get()
            : collect();

        return Inertia::render('Admin/Surveys/ShowSurvey', [
            'survey' => SurveyPresenter::show($survey, $request->user()),
            'questionTypes' => SurveyQuestionType::options(),
            'questionTemplates' => SurveyQuestionTemplatePresenter::choices($templates),
            'limeSurveyConfigured' => $client->isConfigured(),
        ]);
    }

    #[Authorize('update', 'survey')]
    public function edit(Request $request, Survey $survey): Response
    {
        return Inertia::render('Admin/Surveys/EditSurvey', [
            'survey' => SurveyPresenter::edit($survey),
            'assignableTenants' => GetTenantsForUpserts::execute($request->user(), 'surveys.update.padalinys', $this->authorizer),
        ]);
    }

    #[Authorize('update', 'survey')]
    public function update(UpdateSurveyRequest $request, Survey $survey, UpdateSurvey $update, PostCreateRedirect $redirect): RedirectResponse
    {
        $update->execute($survey, $request->user(), $request->validated());
        $survey->refresh();

        return redirect($redirect->url($request->user(), $survey, 'surveys.show', 'view', 'surveys.index'))
            ->with('success', $this->entityMessage('updated', 'survey'));
    }

    #[Authorize('delete', 'survey')]
    public function destroy(Request $request, Survey $survey, DeleteSurvey $delete): RedirectResponse
    {
        $delete->execute($survey, $request->user());

        return redirect()->route('surveys.index')->with('info', $this->entityMessage('deleted', 'survey'));
    }

    #[Authorize('restore', 'survey')]
    public function restore(Survey $survey): RedirectResponse
    {
        return $this->restoreModel($survey);
    }

    #[Authorize('forceDelete', 'survey')]
    public function forceDelete(Request $request, Survey $survey, DeleteSurvey $delete): RedirectResponse
    {
        try {
            $delete->execute($survey, $request->user(), permanently: true);
        } catch (QueryException $exception) {
            report($exception);

            return back()->with('error', __('trash.blocked.has_related_records'));
        }

        return back()->with('success', __('trash.permanently_deleted'));
    }

    #[Authorize('update', 'survey')]
    public function syncQuestions(SyncSurveyQuestionsRequest $request, Survey $survey, SyncSurveyQuestions $sync): RedirectResponse
    {
        $sync->execute($survey, $request->user(), $request->validated('questions'));

        return back()->with('success', __('surveys.flash.questions_saved'));
    }

    #[Authorize('requestApproval', 'survey')]
    public function requestApproval(Request $request, Survey $survey, RequestSurveyApproval $submit): RedirectResponse
    {
        $error = $submit->execute($survey, $request->user());

        return $error === null
            ? back()->with('success', __('surveys.flash.approval_requested'))
            : back()->with('error', $error);
    }

    #[Authorize('resync', 'survey')]
    public function resync(Survey $survey): RedirectResponse
    {
        if ($survey->isPublished()) {
            SyncSurveyStatsJob::dispatch($survey);

            return back()->with('info', __('surveys.flash.stats_queued'));
        }

        PublishSurveyToLimeSurveyJob::dispatch($survey);

        return back()->with('info', __('surveys.flash.publish_queued'));
    }
}
