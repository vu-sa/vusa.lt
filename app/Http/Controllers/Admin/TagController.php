<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\AdminController;
use App\Http\Requests\IndexTagRequest;
use App\Http\Requests\MergeTagsRequest;
use App\Http\Requests\StoreTagRequest;
use App\Http\Requests\UpdateTagRequest;
use App\Http\Traits\HandlesSoftDeletes;
use App\Http\Traits\HasTanstackTables;
use App\Models\Tag;
use App\Services\Tags\TagPresenter;
use App\Services\TanstackTableService;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class TagController extends AdminController
{
    use HandlesSoftDeletes, HasTanstackTables;

    public function __construct(private TanstackTableService $tableService) {}

    /**
     * Display a listing of the resource.
     */
    #[Authorize('viewAny', Tag::class)]
    public function index(IndexTagRequest $request): Response
    {
        // Build base query
        $query = Tag::query();

        // Define searchable columns
        $searchableColumns = ['name', 'description', 'alias'];

        // Apply Tanstack Table filters
        $query = $this->applyTanstackFilters(
            $query,
            $request,
            $this->tableService,
            $searchableColumns,
            [
                'applySortBeforePagination' => true,
            ]
        );

        // Paginate results
        $deletedCount = $this->getTrashedCount($query);

        $tags = $query->paginate($request->getPerPage())
            ->withQueryString();

        // Get the sorting state
        $sorting = $request->getSorting();

        return Inertia::render('Admin/Taxonomies/IndexTag', [
            'abilities' => [
                'update' => $request->user()->can('update', new Tag),
                'delete' => $request->user()->can('delete', new Tag),
            ],
            'tags' => [
                'data' => array_map(TagPresenter::row(...), $tags->items()),
                'meta' => [
                    'total' => $tags->total(),
                    'per_page' => $tags->perPage(),
                    'current_page' => $tags->currentPage(),
                    'last_page' => $tags->lastPage(),
                    'from' => $tags->firstItem(),
                    'to' => $tags->lastItem(),
                ],
            ],
            'filters' => $request->getFilters(),
            'sorting' => $sorting,
            'showDeleted' => $request->getShowDeleted(),
            'deletedCount' => $deletedCount,
            'initialSorting' => $sorting,
            'linkedTag' => $this->linkedTag($request),
        ]);
    }

    /**
     * The tag a `?edit=` link opens in the sheet, when the viewer may edit it.
     *
     * @return array{id: int, name: array{lt: string, en: string}, description: array{lt: string, en: string}, alias: string|null, is_topic: bool, created_at: string|null, updated_at: string|null, deleted_at: string|null, public_url: string|null}|null
     */
    private function linkedTag(IndexTagRequest $request): ?array
    {
        $tag = $request->filled('edit') ? Tag::query()->find($request->integer('edit')) : null;

        return $tag !== null && $request->user()->can('update', $tag) ? TagPresenter::row($tag) : null;
    }

    /**
     * Show the form for creating a new resource.
     */
    /** Tags are created in the sheet over their list; old links land there. */
    #[Authorize('create', Tag::class)]
    public function create(): RedirectResponse
    {
        return to_route('tags.index', ['create' => 1]);
    }

    /**
     * Store a newly created resource in storage.
     */
    #[Authorize('create', Tag::class)]
    public function store(StoreTagRequest $request): RedirectResponse
    {
        Tag::create($request->validated());

        return to_route('tags.index')->with('success', __('Tag created successfully'));
    }

    /** Tags are edited in the sheet over their list; old links (file usages, bookmarks) open it there. */
    #[Authorize('update', 'tag')]
    public function edit(Tag $tag): RedirectResponse
    {
        return to_route('tags.index', ['edit' => $tag->id]);
    }

    /**
     * Update the specified resource in storage.
     */
    #[Authorize('update', 'tag')]
    public function update(UpdateTagRequest $request, Tag $tag): RedirectResponse
    {
        $tag->update($request->validated());

        return back()->with('success', __('Tag updated successfully'));
    }

    /**
     * Merge multiple tags into a target tag.
     */
    // Authorized in MergeTagsRequest: the target and source tags in the body.
    public function processMergeTags(MergeTagsRequest $request)
    {
        $targetTagId = $request->validated('target_tag_id');
        $sourceTagIds = $request->validated('source_tag_ids');

        if (in_array($targetTagId, $sourceTagIds)) {
            return back()->withErrors(['source_tag_ids' => 'Target tag cannot be in the list of tags to merge.']);
        }

        $targetTag = Tag::findOrFail($targetTagId);

        DB::transaction(function () use ($targetTag, $sourceTagIds): void {
            $sourceTags = Tag::whereIn('id', $sourceTagIds)->get();

            foreach ($sourceTags as $sourceTag) {
                foreach (Tag::TAGGABLE_RELATIONS as $relation) {
                    // detach() clears the links of trashed content too, so they have to be copied first.
                    $sourceIds = $sourceTag->{$relation}()->withoutGlobalScope(SoftDeletingScope::class)->pluck($sourceTag->{$relation}()->getRelated()->getTable().'.id');

                    $targetTag->{$relation}()->syncWithoutDetaching($sourceIds);

                    $sourceTag->{$relation}()->detach();
                }

                $sourceTag->delete();
            }
        });

        return to_route('tags.index')
            ->with('success', __('Tags merged successfully. :count tags merged into :target.', [
                'count' => count($sourceTagIds),
                'target' => is_array($targetTag->name) ? ($targetTag->name['lt'] ?? $targetTag->name['en'] ?? 'Unknown') : $targetTag->name,
            ]));
    }

    /**
     * Remove the specified resource from storage.
     */
    #[Authorize('delete', 'tag')]
    public function destroy(Tag $tag)
    {
        $tag->delete();

        // The list shows its own message, with the way to undo.
        return to_route('tags.index');
    }

    #[Authorize('restore', 'tag')]
    public function restore(Tag $tag): RedirectResponse
    {
        return $this->restoreModel($tag);
    }

    #[Authorize('forceDelete', 'tag')]
    public function forceDelete(Tag $tag): RedirectResponse
    {
        return $this->forceDeleteModel($tag);
    }
}
