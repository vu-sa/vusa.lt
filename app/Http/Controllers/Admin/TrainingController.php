<?php

namespace App\Http\Controllers\Admin;

use App\Actions\GetTenantsForUpserts;
use App\Http\Controllers\AdminController;
use App\Http\Requests\TrainingRequest;
use App\Models\Training;
use App\Models\User;
use App\Services\KnowledgeBasePresenter;
use App\Services\ModelAuthorizer;
use App\Services\Trainings\TrainingPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Inertia\Inertia;
use Inertia\Response;

class TrainingController extends AdminController
{
    public function __construct(private readonly ModelAuthorizer $authorizer) {}

    #[Authorize('viewAny', Training::class)]
    public function index(Request $request): Response
    {
        return Inertia::render('Admin/Trainings/IndexTraining', [
            'trainings' => TrainingPresenter::index(app()->getLocale()),
            'creating' => $request->user()->can('create', Training::class) ? $this->scope($request->user(), 'create') : null,
        ]);
    }

    #[Authorize('view', 'training')]
    public function show(Request $request, Training $training): Response
    {
        $locale = app()->getLocale();

        return Inertia::render('Admin/Trainings/ShowTraining', [
            'training' => TrainingPresenter::page($training, $locale),
            'linkedPages' => KnowledgeBasePresenter::linkedPages($training->getTranslation('description', $locale), $locale),
            'editing' => $request->user()->can('update', $training)
                ? ['training' => TrainingPresenter::edit($training), ...$this->scope($request->user(), 'update')]
                : null,
            'canDelete' => $request->user()->can('delete', $training),
        ]);
    }

    #[Authorize('create', Training::class)]
    public function store(TrainingRequest $request): RedirectResponse
    {
        $training = Training::create([...$request->validated(), 'created_by' => $request->user()->id]);

        return to_route('trainings.show', $training)->with('success', __('trainings.saved'));
    }

    #[Authorize('update', 'training')]
    public function update(TrainingRequest $request, Training $training): RedirectResponse
    {
        $training->update($request->validated());

        return back()->with('success', __('trainings.saved'));
    }

    #[Authorize('delete', 'training')]
    public function destroy(Training $training): RedirectResponse
    {
        // The files live in SharePoint and would be left there with nothing pointing at them.
        if ($training->availableFiles()->exists()) {
            return back()->with('error', __('trainings.delete_files_first'));
        }

        $training->delete();

        return to_route('trainings.index')->with('success', __('trainings.deleted'));
    }

    /** @return array{canTargetEverywhere: bool, tenants: array<int, mixed>} */
    private function scope(User $user, string $ability): array
    {
        $permission = "knowledgeItems.{$ability}.padalinys";

        return [
            'canTargetEverywhere' => $this->authorizer->scope($user, $permission)->isAllScope,
            'tenants' => GetTenantsForUpserts::execute($user, $permission, $this->authorizer)->all(),
        ];
    }
}
