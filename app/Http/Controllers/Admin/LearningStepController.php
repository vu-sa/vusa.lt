<?php

namespace App\Http\Controllers\Admin;

use App\Actions\GetUserCoordinators;
use App\Actions\ResolveLearningPath;
use App\Actions\SyncLearningAudiences;
use App\Enums\LearningAudienceType;
use App\Enums\LearningImportance;
use App\Enums\LearningStepKind;
use App\Http\Controllers\AdminController;
use App\Http\Requests\LearningStepRequest;
use App\Http\Requests\ReorderLearningStepsRequest;
use App\Models\LearningAudience;
use App\Models\LearningStep;
use App\Services\KnowledgeBasePresenter;
use App\Services\Learning\ResolvedLearningItem;
use App\Services\LearningAudienceOptions;
use App\Services\LearningPathPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class LearningStepController extends AdminController
{
    public function __construct(private readonly LearningAudienceOptions $audienceOptions) {}

    #[Authorize('manage', LearningStep::class)]
    public function index(Request $request): Response
    {
        return Inertia::render('Admin/Learning/IndexLearningStep', [
            'steps' => LearningPathPresenter::library(app()->getLocale(), $request->user()),
            'audienceTypes' => array_map(fn (LearningAudienceType $type): string => $type->value, LearningAudienceType::cases()),
            'canCreate' => $request->user()->can('create', LearningStep::class),
        ]);
    }

    #[Authorize('view', 'learningStep')]
    public function show(Request $request, LearningStep $learningStep): Response
    {
        $learningStep->load(['audiences' => fn ($query) => $query->with(LearningAudience::LABEL_RELATIONS)]);
        $path = ResolveLearningPath::execute($request->user());
        $item = $path->steps->concat($path->meetingPrep)->first(fn (ResolvedLearningItem $item): bool => $item->item->id === $learningStep->id) ?? new ResolvedLearningItem($learningStep, importance: $learningStep->audiences->first()->importance ?? LearningImportance::Recommended, stage: $learningStep->audiences->first()?->stage, audienceLabel: $learningStep->audiences->first()?->label(app()->getLocale()) ?? '');

        return Inertia::render('Admin/Learning/ShowLearningStep', [
            'step' => LearningPathPresenter::step($item, $request->user(), app()->getLocale()),
            'linkedPages' => KnowledgeBasePresenter::linkedPages($learningStep->getTranslation('description', app()->getLocale()), app()->getLocale()),
            'inPath' => $path->contains($learningStep),
            'coordinators' => GetUserCoordinators::execute($request->user()),
            'canUpdate' => $request->user()->can('update', $learningStep),
        ]);
    }

    #[Authorize('create', LearningStep::class)]
    public function create(Request $request): Response
    {
        return Inertia::render('Admin/Learning/CreateLearningStep', $this->audienceOptions->for($request->user(), 'create', app()->getLocale()));
    }

    #[Authorize('update', 'learningStep')]
    public function edit(Request $request, LearningStep $learningStep): Response
    {
        return Inertia::render('Admin/Learning/EditLearningStep', [
            'step' => LearningPathPresenter::edit($learningStep->load(['audiences' => fn ($query) => $query->with(LearningAudience::LABEL_RELATIONS)])),
            'canDelete' => $request->user()->can('delete', $learningStep),
            ...$this->audienceOptions->for($request->user(), 'update', app()->getLocale()),
        ]);
    }

    #[Authorize('create', LearningStep::class)]
    public function store(LearningStepRequest $request): RedirectResponse
    {
        $step = DB::transaction(function () use ($request): LearningStep {
            $step = LearningStep::create([
                ...$request->safe()->except(['sources', 'audiences']),
                'order' => (int) LearningStep::query()->max('order') + 1,
                'reviewed_at' => now(),
                'created_by' => $request->user()->id,
            ]);
            SyncLearningAudiences::execute($step, $request->validated('audiences'));

            return $step;
        });

        return to_route('learningSteps.show', $step)->with('success', $this->entityMessage('created', 'learningStep'));
    }

    #[Authorize('update', 'learningStep')]
    public function update(LearningStepRequest $request, LearningStep $learningStep): RedirectResponse
    {
        DB::transaction(function () use ($request, $learningStep): void {
            if (! $learningStep->is_system && $request->validated('kind') !== LearningStepKind::Action->value) {
                $learningStep->forgetTranslations('action_label', true)->forgetTranslations('action_url', true);
            }
            $learningStep->update([
                ...$request->safe()->except(['sources', 'audiences']),
                ...(! $learningStep->is_system ? ['reviewed_at' => now()] : []),
            ]);
            if (array_key_exists('audiences', $request->validated())) {
                SyncLearningAudiences::execute($learningStep, $request->validated('audiences'));
            }
        });

        return back()->with('success', $this->entityMessage('updated', 'learningStep'));
    }

    // Authorized in ReorderLearningStepsRequest: every step sent.
    public function reorder(ReorderLearningStepsRequest $request): RedirectResponse
    {
        $steps = $request->steps()->keyBy('id');
        DB::transaction(function () use ($request, $steps): void {
            foreach ($request->validated('steps') as $order => $id) {
                $steps->get($id)?->update(['order' => $order]);
            }
        });

        return back()->with('success', __('messages.order_updated'));
    }

    #[Authorize('delete', 'learningStep')]
    public function destroy(LearningStep $learningStep): RedirectResponse
    {
        $learningStep->delete();

        return to_route('learningSteps.index')->with('success', $this->entityMessage('deleted', 'learningStep'));
    }
}
