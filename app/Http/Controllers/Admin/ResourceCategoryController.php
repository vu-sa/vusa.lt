<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\AdminController;
use App\Http\Requests\IndexResourceCategoryRequest;
use App\Http\Requests\StoreResourceCategoryRequest;
use App\Http\Requests\UpdateResourceCategoryRequest;
use App\Models\ResourceCategory;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Inertia\Inertia;
use Inertia\Response;

class ResourceCategoryController extends AdminController
{
    /**
     * Display a listing of the resource.
     */
    #[Authorize('viewAny', ResourceCategory::class)]
    public function index(IndexResourceCategoryRequest $request): Response
    {
        // A short list sent whole: the collection searches, sorts and filters it in the browser.
        return Inertia::render('Admin/Taxonomies/IndexResourceCategory', [
            'abilities' => [
                'update' => $request->user()->can('update', new ResourceCategory),
                'delete' => $request->user()->can('delete', new ResourceCategory),
            ],
            'resourceCategories' => ResourceCategory::query()
                ->orderBy('id')
                ->get()
                ->map->toFullArray()
                ->values(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    #[Authorize('create', ResourceCategory::class)]
    public function store(StoreResourceCategoryRequest $request)
    {
        $resourceCategory = new ResourceCategory;

        $validatedData = $request->safe();
        $resourceCategory->fill($validatedData->toArray());
        $resourceCategory->save();

        return redirect()->route('resourceCategories.index')->with(['success' => $this->entityMessage('created', 'resourceCategory')]);
    }

    /**
     * Update the specified resource in storage.
     */
    #[Authorize('update', 'resourceCategory')]
    public function update(UpdateResourceCategoryRequest $request, ResourceCategory $resourceCategory)
    {
        $validatedData = $request->safe();
        $resourceCategory->fill($validatedData->toArray());
        $resourceCategory->save();

        return back()->with(['success' => $this->entityMessage('updated', 'resourceCategory')]);
    }

    /**
     * Remove the specified resource from storage.
     */
    #[Authorize('delete', 'resourceCategory')]
    public function destroy(ResourceCategory $resourceCategory)
    {
        $resourceCategory->delete();

        return redirect()->route('resourceCategories.index')->with(['success' => $this->entityMessage('deleted', 'resourceCategory')]);
    }
}
