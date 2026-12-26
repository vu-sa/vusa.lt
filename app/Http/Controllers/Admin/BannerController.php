<?php

namespace App\Http\Controllers\Admin;

use App\Actions\GetTenantsForUpserts;
use App\Actions\Media\SyncImageMedia;
use App\Http\Controllers\AdminController;
use App\Http\Requests\IndexBannerRequest;
use App\Http\Requests\StoreBannerRequest;
use App\Http\Requests\UpdateBannerRequest;
use App\Http\Requests\UpdateBannerStatusRequest;
use App\Http\Traits\HandlesSoftDeletes;
use App\Http\Traits\HasTanstackTables;
use App\Models\Banner;
use App\Services\ModelAuthorizer as Authorizer;
use App\Services\PostCreateRedirect;
use App\Services\TanstackTableService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class BannerController extends AdminController
{
    use HandlesSoftDeletes, HasTanstackTables;

    public function __construct(public Authorizer $authorizer, private TanstackTableService $tableService) {}

    /**
     * Display a listing of the resource.
     */
    #[Authorize('viewAny', Banner::class)]
    public function index(IndexBannerRequest $request): InertiaResponse
    {
        $query = Banner::query()->with(['tenant:id,shortname', 'media']);

        $searchableColumns = ['title'];

        $query = $this->applyTanstackFilters(
            $query,
            $request,
            $this->tableService,
            $searchableColumns,
            [
                'applySortBeforePagination' => true,
                'tenantRelation' => 'tenant',
                'permission' => 'banners.read.padalinys',
            ]
        );

        $deletedCount = $this->getTrashedCount($query);

        $banners = $query->paginate($request->getPerPage())
            ->withQueryString();

        return Inertia::render('Admin/Content/IndexBanner', [
            'banners' => [
                'data' => $banners->getCollection()->map(fn (Banner $banner): array => [
                    ...$banner->withoutRelations()->toArray(),
                    'tenant' => $banner->tenant,
                    'image_url' => $banner->imageData('image')['thumb'] ?? null,
                ])->values(),
                'meta' => [
                    'total' => $banners->total(),
                    'per_page' => $banners->perPage(),
                    'current_page' => $banners->currentPage(),
                    'last_page' => $banners->lastPage(),
                    'from' => $banners->firstItem(),
                    'to' => $banners->lastItem(),
                ],
            ],
            'filters' => $request->getFilters(),
            'sorting' => $request->getSorting(),
            'showDeleted' => $request->getShowDeleted(),
            'deletedCount' => $deletedCount,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    #[Authorize('create', Banner::class)]
    public function create(Request $request): InertiaResponse
    {
        return Inertia::render('Admin/Content/CreateBanner', [
            'assignableTenants' => GetTenantsForUpserts::execute($request->user(), 'banners.create.padalinys', $this->authorizer),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    #[Authorize('create', Banner::class)]
    public function store(StoreBannerRequest $request, SyncImageMedia $syncImage, PostCreateRedirect $redirect)
    {
        $banner = new Banner;
        $banner->title = $request->validated('title');
        $banner->is_active = $request->validated('is_active') ?? 0;
        $banner->link_url = $request->validated('link_url') ?? '';
        $banner->tenant_id = $request->validated('tenant_id');
        // Order is assigned by the model's creating hook, which knows about trashed banners still holding a slot.

        DB::transaction(function () use ($banner, $request, $syncImage): void {
            $banner->save();

            $syncImage->fromValidated($banner, 'image', $request->validated(), 'image_media', $request->user());
        });

        Cache::forget('banners-'.$banner->tenant_id);

        return redirect($redirect->url($request->user(), $banner, 'banners.edit', 'update', 'banners.index'))
            ->with('success', $this->entityMessage('created', 'banner'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    #[Authorize('update', 'banner')]
    public function edit(Request $request, Banner $banner): InertiaResponse
    {
        return Inertia::render('Admin/Content/EditBanner', [
            'banner' => [...$banner->toArray(), 'image_media' => $banner->imageData('image')],
            'assignableTenants' => GetTenantsForUpserts::execute($request->user(), 'banners.update.padalinys', $this->authorizer),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    #[Authorize('update', 'banner')]
    public function update(UpdateBannerRequest $request, Banner $banner, SyncImageMedia $syncImage)
    {
        DB::transaction(function () use ($banner, $request, $syncImage): void {
            $banner->title = $request->validated('title');
            $banner->is_active = $request->validated('is_active');
            $banner->tenant_id = $request->validated('tenant_id', $banner->tenant_id);
            $banner->link_url = $request->validated('link_url') ?? '';
            $banner->save();

            $syncImage->fromValidated($banner, 'image', $request->validated(), 'image_media', $request->user());
        });

        Cache::forget('banners-'.$banner->tenant_id);

        return $this->backResponse(['success' => $this->entityMessage('updated', 'banner')]);
    }

    #[Authorize('update', 'banner')]
    public function updateStatus(UpdateBannerStatusRequest $request, Banner $banner): RedirectResponse
    {
        $banner->is_active = $request->validated('is_active');
        $banner->save();

        Cache::forget('banners-'.$banner->tenant_id);

        return back()->with('success', $this->entityMessage('updated', 'banner'));
    }

    /**
     * Remove the specified resource from storage.
     */
    #[Authorize('delete', 'banner')]
    public function destroy(Banner $banner): RedirectResponse
    {
        $banner->delete();

        return $this->redirectResponse('banners.index')->with('info', $this->entityMessage('deleted', 'banner'));
    }

    #[Authorize('restore', 'banner')]
    public function restore(Banner $banner): RedirectResponse
    {
        return $this->restoreModel($banner);
    }

    #[Authorize('forceDelete', 'banner')]
    public function forceDelete(Banner $banner): RedirectResponse
    {
        return $this->forceDeleteModel($banner);
    }
}
