<?php

namespace App\Http\Controllers\Admin;

use App\Actions\GetTenantsForUpserts;
use App\Actions\StudyPrograms\MergeStudyPrograms;
use App\Actions\StudyPrograms\SyncProgramCommittees;
use App\Enums\DegreeEnum;
use App\Http\Controllers\AdminController;
use App\Http\Requests\IndexStudyProgramRequest;
use App\Http\Requests\MergeStudyProgramsRequest;
use App\Http\Requests\StoreStudyProgramRequest;
use App\Http\Requests\UpdateStudyProgramRequest;
use App\Http\Traits\ArchivesRecords;
use App\Http\Traits\HandlesSoftDeletes;
use App\Http\Traits\HasTanstackTables;
use App\Models\StudyProgram;
use App\Services\ModelAuthorizer as Authorizer;
use App\Services\PostCreateRedirect;
use App\Services\StudyPrograms\ProgramCommitteePresenter;
use App\Services\StudyPrograms\StudyProgramUsagePresenter;
use App\Settings\AtstovavimasSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class StudyProgramController extends AdminController
{
    use ArchivesRecords, HandlesSoftDeletes, HasTanstackTables;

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

        $studyPrograms = $query->get();

        return Inertia::render('Admin/People/IndexStudyProgram', [
            'studyPrograms' => $this->appendForceDeleteBlockedReason($studyPrograms, $request)->values(),
            'links' => ProgramCommitteePresenter::forIndex($studyPrograms),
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
            ...$this->committeeScope($request),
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
        $studyProgram = DB::transaction(function () use ($request): StudyProgram {
            $studyProgram = StudyProgram::create($request->safe()->except('committee_ids'));
            SyncProgramCommittees::forProgram($studyProgram, $request->validated('committee_ids', []));

            return $studyProgram;
        });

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
            'committees' => ProgramCommitteePresenter::committees($studyProgram),
            ...$this->committeeScope($request),
            'usage' => StudyProgramUsagePresenter::forEdit($studyProgram, $request->user()),
            'tenants' => GetTenantsForUpserts::execute($request->user(), 'studyPrograms.update.padalinys', $this->authorizer),
            'degreeOptions' => DegreeEnum::getFormOptions(),
        ]);
    }

    /**
     * What the committee picker may offer: committee types, and units besides the programme's own.
     *
     * @return array{committeeTypeIds: list<int>, committeeTenantIds: list<int>}
     */
    private function committeeScope(Request $request): array
    {
        return [
            'committeeTypeIds' => app(AtstovavimasSettings::class)->studyProgramCommitteeTypeIds(),
            'committeeTenantIds' => $this->authorizer->tenants($request->user(), 'institutions.update.padalinys')->modelKeys(),
        ];
    }

    /**
     * Update the specified resource in storage.
     */
    #[Authorize('update', 'studyProgram')]
    public function update(UpdateStudyProgramRequest $request, StudyProgram $studyProgram)
    {
        $studyProgram->fill($request->safe()->except('committee_ids'));
        DB::transaction(function () use ($request, $studyProgram): void {
            $studyProgram->save();
            if ($request->safe()->has('committee_ids')) {
                SyncProgramCommittees::forProgram($studyProgram, $request->validated('committee_ids'));
            }
        });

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
        $dutiablesCount = $studyProgram->dutiables()->count();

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

            MergeStudyPrograms::execute($programmes->findOrFail($targetId), $programmes->except($targetId));
        });

        return redirect()->route('studyPrograms.index')
            ->with('success', __('messages.merged'));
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

    #[Authorize('archive', 'studyProgram')]
    public function archive(StudyProgram $studyProgram): RedirectResponse
    {
        return $this->archiveModel($studyProgram, 'studyProgram', route('studyPrograms.edit', $studyProgram), route('studyPrograms.index'));
    }

    #[Authorize('unarchive', 'studyProgram')]
    public function unarchive(StudyProgram $studyProgram): RedirectResponse
    {
        return $this->unarchiveModel($studyProgram, 'studyProgram');
    }
}
