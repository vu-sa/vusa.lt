<?php

namespace App\Http\Controllers\Admin;

use App\Actions\GetUserCoordinators;
use App\Actions\ResolveLearningPath;
use App\Http\Controllers\AdminController;
use App\Models\LearningStep;
use App\Services\KnowledgeBasePresenter;
use App\Services\LearningPathPresenter;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Inertia\Inertia;
use Inertia\Response;

class LearningPathController extends AdminController
{
    #[Authorize('viewAny', LearningStep::class)]
    public function show(Request $request): Response
    {
        $path = ResolveLearningPath::execute($request->user());

        return Inertia::render('Admin/Learning/ShowLearningPath', [
            'path' => LearningPathPresenter::path($path, app()->getLocale()),
            'reading' => KnowledgeBasePresenter::reading($path, app()->getLocale()),
            'coordinators' => GetUserCoordinators::execute($request->user()),
        ]);
    }
}
