<?php

namespace App\Http\Controllers\Admin;

use App\Actions\GetTenantsForUpserts;
use App\Actions\Surveys\DeleteSurveyTemplate;
use App\Actions\Surveys\PublishSurveyTemplate;
use App\Actions\Surveys\SaveSurveyTemplateDraft;
use App\Enums\SurveyQuestionType;
use App\Enums\SurveyScale;
use App\Enums\SurveyTemplateKind;
use App\Http\Controllers\AdminController;
use App\Http\Requests\IndexSurveyTemplateRequest;
use App\Http\Requests\PublishSurveyTemplateRequest;
use App\Http\Requests\SaveSurveyTemplateDraftRequest;
use App\Http\Requests\StoreSurveyTemplateRequest;
use App\Http\Requests\UpdateSurveyTemplateRequest;
use App\Http\Traits\HandlesSoftDeletes;
use App\Http\Traits\ListsSurveys;
use App\Models\SurveyTemplate;
use App\Services\ModelAuthorizer;
use App\Services\PostCreateRedirect;
use App\Services\Surveys\SurveyTemplatePresenter;
use App\Services\Surveys\SurveyTemplateUsage;
use App\Support\Surveys\SurveyTree;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SurveyTemplateController extends AdminController
{
    use HandlesSoftDeletes, ListsSurveys;

    public function __construct(private ModelAuthorizer $authorizer) {}

    #[Authorize('viewAny', SurveyTemplate::class)]
    public function index(IndexSurveyTemplateRequest $request): Response
    {
        $query = $this->templateIndexQuery($request);

        return Inertia::render('Admin/Surveys/IndexSurveyTemplate', [
            'templates' => SurveyTemplatePresenter::index($query->paginate($request->getPerPage())->withQueryString(), $request->user()),
            'filters' => $request->getFilters(),
            'sorting' => $request->getSorting(),
            'showDeleted' => $request->getShowDeleted(),
            'deletedCount' => $this->getTrashedCount($query),
            'kinds' => SurveyTemplateKind::options(),
            'canCreate' => $request->user()->can('create', SurveyTemplate::class),
        ]);
    }

    #[Authorize('create', SurveyTemplate::class)]
    public function create(Request $request): Response
    {
        return Inertia::render('Admin/Surveys/CreateSurveyTemplate', [
            'assignableTenants' => GetTenantsForUpserts::execute($request->user(), 'surveys.create.padalinys', $this->authorizer),
            'kinds' => SurveyTemplateKind::options(),
            'canShareGlobally' => $this->authorizer->allows($request->user(), 'surveys.create.*'),
        ]);
    }

    #[Authorize('create', SurveyTemplate::class)]
    public function store(StoreSurveyTemplateRequest $request, PostCreateRedirect $redirect): RedirectResponse
    {
        // Authorized in StoreSurveyTemplateRequest: sharing requires global create scope.
        $template = new SurveyTemplate($request->validated());
        $template->createdBy()->associate($request->user());
        $template->save();

        return redirect($redirect->url($request->user(), $template, 'surveyTemplates.show', 'view', 'surveyTemplates.index'))
            ->with('success', $this->entityMessage('created', 'surveyTemplate'));
    }

    #[Authorize('view', 'surveyTemplate')]
    public function show(Request $request, SurveyTemplate $surveyTemplate, SurveyTemplateUsage $usage): Response
    {
        $user = $request->user();
        $surveyTemplate->loadMissing(['tenant', 'createdBy:id,name', 'latestVersion.createdBy:id,name']);
        $latest = $surveyTemplate->latestVersion;
        $can = SurveyTemplatePresenter::permissions($surveyTemplate, $user);

        return Inertia::render('Admin/Surveys/ShowSurveyTemplate', [
            'template' => SurveyTemplatePresenter::meta($surveyTemplate),
            'kind' => $surveyTemplate->kind,
            'draft' => SurveyTemplatePresenter::draft($can['update'] ? SurveyTree::fromArray($surveyTemplate->draft) : SurveyTree::fromArray(['sections' => []])),
            'revision' => $surveyTemplate->revision,
            'latestVersion' => $latest === null ? null : SurveyTemplatePresenter::versionSummary($latest),
            'versions' => SurveyTemplatePresenter::versions($surveyTemplate),
            'is_dirty' => SurveyTemplatePresenter::isDirty($surveyTemplate),
            'can' => $can,
            'questionTypes' => SurveyQuestionType::options(),
            'scales' => SurveyScale::options(),
            'assignableTenants' => $can['update'] ? GetTenantsForUpserts::execute($user, 'surveys.update.padalinys', $this->authorizer) : [],
            'canShareGlobally' => $can['update'] && $this->authorizer->allows($user, 'surveys.update.*'),
            'usage' => $usage->forViewer($surveyTemplate, $user),
        ]);
    }

    #[Authorize('update', 'surveyTemplate')]
    public function update(UpdateSurveyTemplateRequest $request, SurveyTemplate $surveyTemplate): RedirectResponse
    {
        // Authorized in UpdateSurveyTemplateRequest: sharing requires global update scope.
        DB::transaction(function () use ($request, $surveyTemplate): void {
            $locked = SurveyTemplate::query()->lockForUpdate()->findOrFail($surveyTemplate->id);
            Gate::forUser($request->user())->authorize('update', $locked);
            $locked->update($request->validated());
        });

        return back()->with('success', $this->entityMessage('updated', 'surveyTemplate'));
    }

    #[Authorize('update', 'surveyTemplate')]
    public function content(SaveSurveyTemplateDraftRequest $request, SurveyTemplate $surveyTemplate, SaveSurveyTemplateDraft $save): RedirectResponse
    {
        $save->execute($surveyTemplate, $request->user(), $request->validated());

        return back()->with('success', __('surveys.flash.template_saved'));
    }

    #[Authorize('update', 'surveyTemplate')]
    public function publish(PublishSurveyTemplateRequest $request, SurveyTemplate $surveyTemplate, PublishSurveyTemplate $publish): RedirectResponse
    {
        $version = $publish->execute($surveyTemplate, $request->user(), $request->integer('revision'));

        return back()->with('success', __('surveys.flash.template_published', ['number' => $version->number]));
    }

    #[Authorize('delete', 'surveyTemplate')]
    public function destroy(Request $request, SurveyTemplate $surveyTemplate, DeleteSurveyTemplate $delete): RedirectResponse
    {
        $delete->execute($surveyTemplate, $request->user());

        return redirect()->route('surveyTemplates.index')->with('info', $this->entityMessage('deleted', 'surveyTemplate'));
    }

    #[Authorize('restore', 'surveyTemplate')]
    public function restore(SurveyTemplate $surveyTemplate): RedirectResponse
    {
        return $this->restoreModel($surveyTemplate);
    }

    #[Authorize('forceDelete', 'surveyTemplate')]
    public function forceDelete(Request $request, SurveyTemplate $surveyTemplate, DeleteSurveyTemplate $delete): RedirectResponse
    {
        try {
            $deleted = $delete->execute($surveyTemplate, $request->user(), permanently: true);
        } catch (QueryException $exception) {
            report($exception);
            $deleted = false;
        }

        return $deleted
            ? back()->with('success', __('trash.permanently_deleted'))
            : back()->with('error', __('surveys.flash.template_in_use'));
    }
}
