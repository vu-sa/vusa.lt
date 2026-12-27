<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ResolveLearningPath;
use App\Http\Controllers\AdminController;
use App\Http\Requests\ShowKnowledgeBaseRequest;
use App\Models\KnowledgeItem;
use App\Services\KnowledgeBasePresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Inertia\Inertia;
use Inertia\Response;

class KnowledgeBaseController extends AdminController
{
    #[Authorize('viewAny', KnowledgeItem::class)]
    public function show(ShowKnowledgeBaseRequest $request): Response|RedirectResponse
    {
        // Old links to the reading list, which now lives on Mokymosi kelias.
        if (in_array($request->validated('view'), ['importance', 'sections', 'mine'], true)) {
            return to_route('learningPath.show', status: 301);
        }
        $locale = app()->getLocale();

        return Inertia::render('Admin/Knowledge/ShowKnowledgeBase', [
            'reading' => KnowledgeBasePresenter::readingTotals(ResolveLearningPath::execute($request->user())),
            'index' => KnowledgeBasePresenter::index($locale),
            'doneIds' => KnowledgeBasePresenter::doneIds($request->user()),
            'sections' => KnowledgeBasePresenter::sections($locale),
        ]);
    }

    #[Authorize('viewAny', KnowledgeItem::class)]
    public function alphabet(Request $request): Response
    {
        return Inertia::render('Admin/Knowledge/IndexKnowledgeAlphabet', [
            'index' => KnowledgeBasePresenter::index(app()->getLocale(), terms: true),
            'doneIds' => KnowledgeBasePresenter::doneIds($request->user()),
        ]);
    }
}
