<?php

namespace App\Http\Controllers\Admin;

use App\Actions\GetTenantsForUpserts;
use App\Enums\TenantType;
use App\Http\Controllers\AdminController;
use App\Http\Requests\CreateQuickLinkRequest;
use App\Http\Requests\IndexQuickLinkRequest;
use App\Http\Requests\StoreQuickLinkRequest;
use App\Http\Requests\UpdateQuickLinkOrderRequest;
use App\Http\Requests\UpdateQuickLinkRequest;
use App\Http\Requests\UpdateQuickLinkStatusRequest;
use App\Http\Traits\HandlesSoftDeletes;
use App\Http\Traits\HasTanstackTables;
use App\Models\QuickLink;
use App\Models\Tag;
use App\Services\ModelAuthorizer as Authorizer;
use App\Services\PostCreateRedirect;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class QuickLinkController extends AdminController
{
    use HandlesSoftDeletes, HasTanstackTables;

    public function __construct(public Authorizer $authorizer) {}

    /**
     * Display a listing of the resource.
     */
    #[Authorize('viewAny', QuickLink::class)]
    public function index(IndexQuickLinkRequest $request)
    {
        $tenants = GetTenantsForUpserts::execute($request->user(), 'quickLinks.read.padalinys', $this->authorizer)
            ->filter(fn ($tenant) => in_array($tenant['type'], TenantType::representationalValues(), true))
            ->values();

        $tenant = $tenants->firstWhere('id', $request->integer('tenant')) ?? $tenants->first();
        $lang = $request->input('lang', 'lt');
        $showDeleted = $request->getShowDeleted();
        $quickLinksQuery = QuickLink::query()->whereIn('tenant_id', $tenants->pluck('id'));
        $deletedCount = (clone $quickLinksQuery)->onlyTrashed()->count();

        if ($showDeleted) {
            $quickLinksQuery->onlyTrashed();
        }

        $quickLinks = $quickLinksQuery->orderBy('order')->get();
        $reorderTenants = GetTenantsForUpserts::execute($request->user(), 'quickLinks.update.padalinys', $this->authorizer)
            ->whereIn('id', $tenants->pluck('id'))->values();

        return Inertia::render('Admin/Content/IndexQuickLink', [
            'quickLinks' => $quickLinks,
            'tenant' => $tenant,
            'tenants' => $tenants,
            'reorderTenants' => $reorderTenants,
            'currentLang' => $lang,
            'showDeleted' => $showDeleted,
            'deletedCount' => $deletedCount,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    #[Authorize('create', QuickLink::class)]
    public function create(CreateQuickLinkRequest $request)
    {
        $tenantOptions = GetTenantsForUpserts::execute($request->user(), 'quickLinks.create.padalinys', $this->authorizer);

        // Prefill from the index's tenant/language scope, so a link started from the EN list is an EN link.
        $requestedTenantId = $request->safe()->integer('tenant');
        $requestedLang = $request->validated('lang');

        return Inertia::render('Admin/Content/CreateQuickLink', [
            'topicOptions' => $this->getTopicOptions(),
            'tenantOptions' => $tenantOptions,
            'defaultTenantId' => $tenantOptions->contains('id', $requestedTenantId) ? $requestedTenantId : null,
            'defaultLang' => in_array($requestedLang, config('app.locales'), true) ? $requestedLang : null,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    #[Authorize('create', QuickLink::class)]
    public function store(StoreQuickLinkRequest $request, PostCreateRedirect $redirect)
    {
        $quickLink = DB::transaction(function () use ($request): QuickLink {
            $quickLink = new QuickLink;
            $quickLink->fill($request->safe()->only('text', 'link', 'lang', 'icon', 'is_active', 'is_important'));
            $quickLink->tenant()->associate($request->validated('tenant_id'));
            $quickLink->save();

            return $quickLink;
        });

        return redirect($redirect->url($request->user(), $quickLink, 'quickLinks.edit', 'update', 'quickLinks.index'))
            ->with('success', $this->entityMessage('created', 'quickLink'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    #[Authorize('update', 'quickLink')]
    public function edit(Request $request, QuickLink $quickLink)
    {
        return Inertia::render('Admin/Content/EditQuickLink', [
            'quickLink' => $quickLink,
            'tenantOptions' => GetTenantsForUpserts::execute($request->user(), 'quickLinks.update.padalinys', $this->authorizer),
            'topicOptions' => $this->getTopicOptions(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    #[Authorize('update', 'quickLink')]
    public function update(UpdateQuickLinkRequest $request, QuickLink $quickLink)
    {
        DB::transaction(function () use ($request, $quickLink): void {
            $quickLink->update($request->safe()->only('text', 'link', 'lang', 'icon', 'is_active', 'is_important', 'tenant_id'));
        });

        return back()->with('success', $this->entityMessage('updated', 'quickLink'));
    }

    #[Authorize('update', 'quickLink')]
    public function updateStatus(UpdateQuickLinkStatusRequest $request, QuickLink $quickLink): RedirectResponse
    {
        $quickLink->update($request->validated());

        return back()->with('success', $this->entityMessage('updated', 'quickLink'));
    }

    /**
     * Remove the specified resource from storage.
     */
    #[Authorize('delete', 'quickLink')]
    public function destroy(QuickLink $quickLink)
    {
        $quickLink->delete();

        return redirect()->route('quickLinks.index')->with('info', $this->entityMessage('deleted', 'quickLink'));
    }

    public function updateOrder(UpdateQuickLinkOrderRequest $request)
    {
        $orderList = $request->validated('orderList');
        $quickLinks = QuickLink::query()->whereIn('id', array_column($orderList, 'id'))->get()->keyBy('id');

        // Authorize every row before writing any, so a mixed batch changes nothing.
        foreach ($quickLinks as $quickLink) {
            $this->authorize('update', [QuickLink::class, $quickLink, $this->authorizer]);
        }

        DB::transaction(function () use ($orderList, $quickLinks): void {
            foreach ($orderList as $idAndOrder) {
                $quickLink = $quickLinks[$idAndOrder['id']];
                $quickLink->order = $idAndOrder['order'];
                $quickLink->save();
            }
        });

        $tenantId = $request->input('tenant_id');
        $lang = $request->input('lang', 'lt');

        return redirect()->route('quickLinks.index', [
            'tenant' => $tenantId,
            'lang' => $lang,
        ])->with('success', __('messages.order_updated'));
    }

    /**
     * Topics aren't Typesense-searchable (a few dozen rows repo-wide — see AGENTS.md), so
     * the link-target picker falls back to a plain list here instead of the
     * multi-collection search dialog used for pages/news/calendar events/institutions.
     *
     * Page/news/calendar/institution options used to be built the same way (an
     * unpaginated, unfiltered full-table dump per type) until the picker moved to
     * `MultiCollectionSelectDialog`, which searches those collections directly.
     *
     * @return array<int, array{id: int, name: string, alias: string|null}>
     */
    private function getTopicOptions(): array
    {
        return Tag::query()->topics()->orderBy('sort_order')->get(['id', 'name', 'alias'])
            ->map(fn (Tag $tag): array => [
                'id' => $tag->id,
                'name' => $tag->name,
                'alias' => $tag->alias,
            ])
            ->all();
    }

    #[Authorize('restore', 'quickLink')]
    public function restore(QuickLink $quickLink): RedirectResponse
    {
        return $this->restoreModel($quickLink);
    }

    #[Authorize('forceDelete', 'quickLink')]
    public function forceDelete(QuickLink $quickLink): RedirectResponse
    {
        return $this->forceDeleteModel($quickLink);
    }
}
