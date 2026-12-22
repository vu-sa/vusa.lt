<?php

namespace App\Http\Controllers\Admin;

use App\Actions\GetTenantsForUpserts;
use App\Enums\DegreeEnum;
use App\Http\Controllers\AdminController;
use App\Http\Requests\IndexStudyProgramRequest;
use App\Http\Requests\MergeStudyProgramsRequest;
use App\Http\Requests\StoreStudyProgramRequest;
use App\Http\Requests\UpdateStudyProgramRequest;
use App\Http\Traits\HandlesSoftDeletes;
use App\Http\Traits\HasTanstackTables;
use App\Models\Pivots\Dutiable;
use App\Models\StudyProgram;
use App\Services\ModelAuthorizer as Authorizer;
use App\Services\PostCreateRedirect;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class StudyProgramController extends AdminController
{
    use HandlesSoftDeletes, HasTanstackTables;

    public function __construct(public Authorizer $authorizer) {}

    /**
     * Display a listing of the resource.
     */
    #[Authorize('viewAny', StudyProgram::class)]
    public function index(IndexStudyProgramRequest $request)
    {
        // A short list sent whole: the collection searches, sorts and filters it in the browser.
        $query = StudyProgram::query()->with('tenant:id,shortname')->orderBy('name');
        $query = $this->withForceDeleteBlockers(
            $request->getShowDeleted() ? $query->onlyTrashed() : $query,
            $request,
            ['dutiables'],
        );

        return Inertia::render('Admin/People/IndexStudyProgram', [
            'studyPrograms' => $this->appendForceDeleteBlockedReason($query->get(), $request)->values(),
            'deletedCount' => StudyProgram::onlyTrashed()->count(),
            'degreeOptions' => DegreeEnum::getFormOptions(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    #[Authorize('create', StudyProgram::class)]
    public function create(Request $request)
    {
        return Inertia::render('Admin/People/CreateStudyProgram', [
            'tenants' => GetTenantsForUpserts::execute($request->user(), 'studyPrograms.create.padalinys', $this->authorizer),
            'degreeOptions' => DegreeEnum::getFormOptions(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    #[Authorize('create', StudyProgram::class)]
    public function store(StoreStudyProgramRequest $request, PostCreateRedirect $redirect)
    {
        $studyProgram = StudyProgram::create($request->validated());

        return redirect($redirect->url($request->user(), $studyProgram, 'studyPrograms.edit', 'update', 'studyPrograms.index'))
            ->with('success', $this->entityMessage('created', 'studyProgram'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    #[Authorize('update', 'studyProgram')]
    public function edit(Request $request, StudyProgram $studyProgram)
    {
        return Inertia::render('Admin/People/EditStudyProgram', [
            'studyProgram' => $studyProgram->load('tenant')->toFullArray(),
            'tenants' => GetTenantsForUpserts::execute($request->user(), 'studyPrograms.update.padalinys', $this->authorizer),
            'degreeOptions' => DegreeEnum::getFormOptions(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    #[Authorize('update', 'studyProgram')]
    public function update(UpdateStudyProgramRequest $request, StudyProgram $studyProgram)
    {
        $studyProgram->update($request->validated());

        return redirect()->route('studyPrograms.index')
            ->with('success', $this->entityMessage('updated', 'studyProgram'));
    }

    /**
     * Remove the specified resource from storage.
     */
    #[Authorize('delete', 'studyProgram')]
    public function destroy(StudyProgram $studyProgram)
    {
        // Check if the study program is being used by any dutiables
        $dutiablesCount = Dutiable::where('study_program_id', $studyProgram->id)->count();

        if ($dutiablesCount > 0) {
            return back()->with('error', __('messages.study_program.in_use', ['count' => $dutiablesCount]));
        }

        $studyProgram->delete();

        return redirect()->route('studyPrograms.index')
            ->with('success', $this->entityMessage('deleted', 'studyProgram'));
    }

    /**
     * Merge multiple study programs into one.
     */
    // Authorized in MergeStudyProgramsRequest: the target and source programmes in the body.
    public function mergeStudyPrograms(MergeStudyProgramsRequest $request)
    {
        $targetId = $request->validated()['target_study_program_id'];
        $sourceIds = $request->validated()['source_study_program_ids'];

        DB::transaction(function () use ($targetId, $sourceIds): void {
            $programmes = StudyProgram::whereKey([$targetId, ...$sourceIds])->orderBy('id')->lockForUpdate()->get();
            abort_unless($programmes->count() === count($sourceIds) + 1, 404);

            $targetStudyProgram = $programmes->find($targetId);
            $sourceStudyPrograms = $programmes->except($targetId);
            $targetLanguages = (new Dutiable)->setRelation('study_program', $targetStudyProgram)->effectiveLanguages();

            foreach ($sourceStudyPrograms as $sourceStudyProgram) {
                $terms = DB::table('dutiables')->where('study_program_id', $sourceStudyProgram->id);
                $sourceLanguages = (new Dutiable)->setRelation('study_program', $sourceStudyProgram)->effectiveLanguages();

                if ($sourceLanguages !== $targetLanguages) {
                    (clone $terms)->whereNull('languages')->update([
                        'languages' => json_encode($sourceLanguages, JSON_THROW_ON_ERROR),
                        'updated_at' => DB::raw('updated_at'),
                    ]);
                }

                $terms->update(['study_program_id' => $targetId, 'updated_at' => DB::raw('updated_at')]);

                // Delete the source study program
                $sourceStudyProgram->delete();
            }
        });

        return redirect()->route('studyPrograms.index')
            ->with('success', __('messages.study_program.merged'));
    }

    #[Authorize('restore', 'studyProgram')]
    public function restore(StudyProgram $studyProgram): RedirectResponse
    {
        return $this->restoreModel($studyProgram);
    }

    #[Authorize('forceDelete', 'studyProgram')]
    public function forceDelete(StudyProgram $studyProgram): RedirectResponse
    {
        return $this->forceDeleteModel($studyProgram);
    }
}
