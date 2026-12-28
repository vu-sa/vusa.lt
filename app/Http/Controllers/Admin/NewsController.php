<?php

namespace App\Http\Controllers\Admin;

use App\Actions\DuplicateNewsAction;
use App\Actions\GetTenantsForUpserts;
use App\Http\Controllers\AdminController;
use App\Http\Requests\Content\BulkDestroyNewsRequest;
use App\Http\Requests\Content\BulkUpdateNewsStatusRequest;
use App\Http\Requests\IndexNewsRequest;
use App\Http\Requests\StoreNewsRequest;
use App\Http\Requests\UpdateNewsRequest;
use App\Http\Traits\HandlesSoftDeletes;
use App\Http\Traits\HasTanstackTables;
use App\Models\News;
use App\Models\PublicUrl;
use App\Models\Tag;
use App\Services\ContentEditorService;
use App\Services\Forms\FormPresenter;
use App\Services\ModelAuthorizer as Authorizer;
use App\Services\PostCreateRedirect;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class NewsController extends AdminController
{
    use HandlesSoftDeletes, HasTanstackTables;

    public function __construct(public Authorizer $authorizer) {}

    /**
     * Display a listing of the resource.
     */
    #[Authorize('viewAny', News::class)]
    public function index(IndexNewsRequest $request)
    {
        // Live rows come from Typesense (the scoped key carries the authorization) and the trash
        // from api.v1.admin.trash.index, so the page itself needs no rows.
        return Inertia::render('Admin/Content/IndexNews', [
            'canBulkEdit' => collect(['update', 'delete'])->contains(fn (string $ability): bool => collect(['*', 'padalinys'])
                ->contains(fn (string $scope): bool => $this->authorizer->allows($request->user(), "news.{$ability}.{$scope}"))),
            'deletedCount' => $this->scopedTrashedCount(News::query(), $request->user(), 'tenant', 'news.read.padalinys'),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    #[Authorize('create', News::class)]
    public function create(Request $request)
    {
        $tags = Tag::orderBy('alias')->get();

        return Inertia::render('Admin/Content/CreateNews', [
            'availableTags' => $tags->map->toFullArray(),
            'formBlock' => FormPresenter::blockCreatePermissions($request->user(), $this->authorizer),
            'assignableTenants' => GetTenantsForUpserts::execute($request->user(), 'news.create.padalinys', $this->authorizer),
        ]);
    }

    #[Authorize('create', News::class)]
    #[Authorize('view', 'news')]
    public function duplicate(Request $request, News $news)
    {
        $user = $request->user();
        abort_unless($this->authorizer->scope($user, 'news.create.padalinys')->allowsTenant($news->tenant), 403);

        $newNews = DuplicateNewsAction::execute($news, $user);

        return to_route('news.edit', $newNews)->with('success', __('messages.news.duplicated'));
    }

    /**
     * Store a newly created resource in storage.
     */
    #[Authorize('create', News::class)]
    public function store(StoreNewsRequest $request, PostCreateRedirect $redirect)
    {
        $news = app(ContentEditorService::class)->save('news', $request->validated(), $request->user());

        return redirect($redirect->url($request->user(), $news, 'news.edit', 'update', 'news.index'))
            ->with('success', $this->entityMessage('created', 'news'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    #[Authorize('update', 'news')]
    public function edit(Request $request, News $news)
    {
        $tags = Tag::orderBy('alias')->get();

        return Inertia::render('Admin/Content/EditNews', [
            'formBlock' => FormPresenter::blockPermissions($request->user(), $this->authorizer, $news->tenant),
            'news' => [
                ...app(ContentEditorService::class)->snapshot($news),
                'public_urls' => $news->publicUrls()->get(['id', 'url', 'locale', 'created_at']),
            ],
            'availableTags' => $tags->map->toFullArray(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    #[Authorize('update', 'news')]
    public function update(UpdateNewsRequest $request, News $news)
    {
        $news = app(ContentEditorService::class)->save('news', $request->validated(), $request->user(), $news);

        return back()->with('success', $this->entityMessage('updated', 'news'))->with('data', $news->load('content'));
    }

    /**
     * Remove the specified resource from storage.
     */
    #[Authorize('delete', 'news')]
    public function destroy(News $news)
    {
        $news->delete();

        return to_route('news.index')->with('info', $this->entityMessage('deleted', 'news'));
    }

    /**
     * Publish or unpublish the articles picked in the collection (one id for the inline status menu).
     * Saved one by one so Scout, the public index and the activity log see every change.
     */
    // Authorized in BulkUpdateNewsStatusRequest: every picked article.
    public function bulkUpdateStatus(BulkUpdateNewsStatusRequest $request): RedirectResponse
    {
        $news = $request->records();
        $isDraft = ! $request->boolean('published');

        DB::transaction(function () use ($news, $isDraft, $request): void {
            $articles = News::whereKey($news->modelKeys())->orderBy('id')->lockForUpdate()->get();
            abort_unless($articles->count() === $news->count(), 404);
            abort_unless($articles->every(fn (News $article) => $request->user()->can('update', $article)), 403);

            if (! $isDraft && $articles->contains(fn (News $article) => $article->publish_time === null)) {
                throw ValidationException::withMessages([
                    'publish_time' => __('editor.news_publish_time_required'),
                ]);
            }

            $articles->each(fn (News $article) => $article->update(['draft' => $isDraft]));
        });

        return back()->with('success', __('messages.bulk_updated', ['count' => $news->count()]));
    }

    // Authorized in BulkDestroyNewsRequest: every picked article.
    public function bulkDestroy(BulkDestroyNewsRequest $request): RedirectResponse
    {
        $news = $request->records();

        DB::transaction(fn () => $news->each(fn (News $article) => $article->delete()));

        return back()->with('info', __('messages.bulk_deleted', ['count' => $news->count()]));
    }

    #[Authorize('restore', 'news')]
    public function restore(News $news): RedirectResponse
    {
        return $this->restoreModel($news, $this->entityMessage('restored', 'news'));
    }

    #[Authorize('forceDelete', 'news')]
    public function forceDelete(News $news): RedirectResponse
    {
        return $this->forceDeleteModel($news);
    }

    /**
     * Remove a legacy public URL (an old permalink that still 301-redirects here).
     */
    #[Authorize('update', 'news')]
    public function destroyPublicUrl(News $news, PublicUrl $publicUrl): RedirectResponse
    {
        $publicUrl->delete();

        return back()->with('info', $this->entityMessage('deleted', 'publicUrl'));
    }
}
