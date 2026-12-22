<?php

namespace App\Http\Controllers\Admin;

use App\Actions\StudyPrograms\ApplyStudyProgramChanges;
use App\Http\Controllers\AdminController;
use App\Http\Requests\ApplyStudyProgramImportRequest;
use App\Http\Requests\PreviewStudyProgramImportRequest;
use App\Models\StudyProgram;
use App\Services\StudyPrograms\StudyProgramImportPresenter;
use App\Support\StudyPrograms\AdmissionDocuments;
use App\Support\StudyPrograms\RegistryCsv;
use App\Support\StudyPrograms\StudyProgramImportException;
use App\Support\StudyPrograms\StudyProgramSource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class StudyProgramImportController extends AdminController
{
    #[Authorize('import', StudyProgram::class)]
    public function show(Request $request): Response
    {
        $sources = Cache::get($this->cacheKey($request));

        return Inertia::render('Admin/People/ImportStudyPrograms', StudyProgramImportPresenter::forShow(
            StudyProgramSource::fromArray($sources['registry'] ?? null),
            StudyProgramSource::fromArray($sources['admission'] ?? null),
        ));
    }

    #[Authorize('import', StudyProgram::class)]
    public function preview(PreviewStudyProgramImportRequest $request): RedirectResponse
    {
        $file = $request->validated('registry');
        $text = $request->validated('admission_text');
        $registry = $file instanceof UploadedFile ? $this->parseRegistry($file) : null;

        try {
            $admission = $text === null ? null : AdmissionDocuments::parse($text, $registry);
        } catch (StudyProgramImportException $exception) {
            throw ValidationException::withMessages(['admission_text' => $exception->getMessage()]);
        }

        Cache::put($this->cacheKey($request), ['registry' => $registry?->toArray(), 'admission' => $admission?->toArray()], now()->addDay());

        return to_route('studyPrograms.import.show');
    }

    #[Authorize('import', StudyProgram::class)]
    public function apply(ApplyStudyProgramImportRequest $request): RedirectResponse
    {
        $key = $this->cacheKey($request);
        $sources = Cache::get($key);
        if ($sources === null) {
            return back()->with('error', __('study_program_import.expired'));
        }

        try {
            $counts = ApplyStudyProgramChanges::execute(
                $request->user(),
                StudyProgramSource::fromArray($sources['registry']),
                StudyProgramSource::fromArray($sources['admission']),
                $request->validated('fingerprint'),
                $request->validated('skipped', []),
                $request->validated('decisions', []),
                $request->validated('languages', []),
                $request->validated('tenants', []),
            );
        } catch (StudyProgramImportException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        Cache::forget($key);

        return to_route('studyPrograms.index')->with('success', __('study_program_import.applied', $counts));
    }

    #[Authorize('import', StudyProgram::class)]
    public function discard(Request $request): RedirectResponse
    {
        Cache::forget($this->cacheKey($request));

        return to_route('studyPrograms.import.show');
    }

    private function cacheKey(Request $request): string
    {
        return 'study-program-import:v2:'.$request->user()->id;
    }

    private function parseRegistry(UploadedFile $file): StudyProgramSource
    {
        try {
            $handle = @fopen($file->getPathname(), 'rb');
            if ($handle === false) {
                throw new StudyProgramImportException(__('study_program_import.registry_unreadable'));
            }

            try {
                return RegistryCsv::parse($handle);
            } finally {
                fclose($handle);
            }
        } catch (StudyProgramImportException $exception) {
            throw ValidationException::withMessages(['registry' => $exception->getMessage()]);
        }
    }
}
