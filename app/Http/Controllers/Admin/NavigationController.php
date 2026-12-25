<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Navigation\PlaceNavigationItem;
use App\Http\Controllers\AdminController;
use App\Http\Requests\CreateNavigationRequest;
use App\Http\Requests\IndexNavigationRequest;
use App\Http\Requests\ReorderNavigationRequest;
use App\Http\Requests\StoreNavigationRequest;
use App\Http\Requests\UpdateNavigationRequest;
use App\Http\Traits\HandlesSoftDeletes;
use App\Models\Navigation;
use App\Models\Tag;
use App\Services\NavigationPresenter;
use App\Services\NavigationService;
use App\Services\PostCreateRedirect;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

/** @phpstan-import-type MenuItem from NavigationPresenter */
class NavigationController extends AdminController
{
    use HandlesSoftDeletes;

    /**
     * Display a listing of the resource.
     */
    #[Authorize('viewAny', Navigation::class)]
    public function index(IndexNavigationRequest $request)
    {
        $showDeleted = $request->safe()->boolean('showDeleted');
        $lang = $this->resolveLang($request->validated('lang'));

        $deletedCount = Navigation::onlyTrashed()
            ->where('lang', $lang)
            ->count();

        // The builder needs the live, uncached tree with `extra_attributes` intact and
        // every column present (even empty ones) — `getNavigationForPublic()` is cached,
        // flattens extra_attributes, and drops empty columns, all wrong for editing.
        $navigation = $showDeleted
            ? Navigation::onlyTrashed()
                ->where('lang', $lang)
                ->orderBy('parent_id')
                ->orderBy('order')
                ->get()
            : NavigationService::getTreeForAdmin($lang);

        return Inertia::render('Admin/Navigation/IndexNavigation', [
            'navigation' => $navigation,
            // The footer manager has its own, much simpler tree (no drag-and-drop, no
            // fixed 3-column shape) — see NavigationService::getFooterTreeForAdmin().
            // Not shown in trash view: trashed footer columns/links surface through the
            // same flat trashed list as everything else.
            'footerNavigation' => $showDeleted ? [] : NavigationService::getFooterTreeForAdmin($lang),
            'lang' => $lang,
            'linkedRoot' => $this->linkedRoot($request),
            'showDeleted' => $showDeleted,
            'deletedCount' => $deletedCount,
            // Eager, not Inertia::optional() — the drift banner needs to render on the
            // very first load, and this is a single lightweight uncached query.
            'translationSummary' => $this->buildTranslationSummary(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    #[Authorize('create', Navigation::class)]
    public function create(CreateNavigationRequest $request)
    {
        $parent_id = (int) ($request->validated('parent_id') ?? 0);
        $parent = $parent_id === 0 ? null : Navigation::withTrashed()->find($parent_id);
        $lang = $this->resolveLang($parent->lang ?? $request->validated('lang'));
        $location = NavigationPresenter::location($parent_id === 0
            ? $request->validated('location')
            : ($parent?->extra_attributes['location'] ?? null));

        if ($parent_id === 0 && $location === 'header') {
            return to_route('navigation.index', ['create' => 1, 'lang' => $lang]);
        }

        return Inertia::render('Admin/Navigation/CreateNavigation',
            [
                'parent_id' => $parent_id,
                'lang' => $lang,
                'location' => $location,
                'parentElements' => $this->rootElementsForLocation($location),
                'menuItems' => NavigationPresenter::menuItems($lang, $location),
                'topicOptions' => $this->getTopicOptions(),
            ]
        );
    }

    /**
     * Store a newly created resource in storage.
     */
    #[Authorize('create', Navigation::class)]
    public function store(StoreNavigationRequest $request, PostCreateRedirect $redirect)
    {
        $validated = $request->safe()->except('after_id');

        $navigation = new Navigation($validated);

        // Trashed siblings still occupy their order, and a restored one would otherwise
        // come back sharing a position with whatever was created in the meantime.
        $navigation->order = Navigation::withTrashed()->where('parent_id', $navigation->parent_id)->max('order') + 1;

        if ($navigation->parent_id === 0) {
            // Roots pick their own language explicitly (the builder's lang switcher);
            // fall back to the request locale only when none was supplied.
            $navigation->lang = $validated['lang'] ?? app()->getLocale();
        } else {
            // Children always inherit the parent's language — the parent doesn't always
            // exist, so look through trashed ones too, falling back to the request
            // locale would create the child in the wrong language, where it silently
            // disappears from that language's menu.
            $navigation->lang = Navigation::withTrashed()->where('id', $navigation->parent_id)->first()->lang ?? app()->getLocale();
        }

        $this->saveInPlace($navigation, $request->integer('after_id'), $request->filled('after_id'));

        $destination = $this->isHeaderRoot($navigation)
            ? route('navigation.index', ['lang' => $navigation->lang])
            : $redirect->url($request->user(), $navigation, 'navigation.edit', 'update', 'navigation.index');

        return redirect($destination)->with('success', $this->entityMessage('created', 'navigation'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    #[Authorize('update', 'navigation')]
    public function edit(Navigation $navigation)
    {
        if ($this->isHeaderRoot($navigation)) {
            return to_route('navigation.index', ['edit' => $navigation->id, 'lang' => $navigation->lang]);
        }

        $location = NavigationPresenter::location($navigation->extra_attributes['location'] ?? null);

        return Inertia::render('Admin/Navigation/EditNavigation', [
            'navigationElement' => $navigation,
            'menuItems' => NavigationPresenter::menuItems($navigation->lang, $location),
            'parentElements' => $this->rootElementsForLocation($location)->where('lang', $navigation->lang)->values(),
            'topicOptions' => $this->getTopicOptions(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    // Authorized in UpdateNavigationRequest: the navigation entry in the route.
    public function update(UpdateNavigationRequest $request, Navigation $navigation)
    {
        $navigation->fill($request->safe()->except('after_id'));

        $this->saveInPlace($navigation, $request->integer('after_id'), $request->filled('after_id'));

        return back()->with('success', $this->entityMessage('updated', 'navigation'));
    }

    private function saveInPlace(Navigation $navigation, int $afterId, bool $isMoved): void
    {
        DB::transaction(function () use ($navigation, $afterId, $isMoved): void {
            $navigation->save();

            if ($isMoved) {
                PlaceNavigationItem::execute($navigation, $afterId);
            }

            DB::afterCommit(NavigationService::clearCache(...));
        });
    }

    /**
     * Persist drag-reordered navigation.
     *
     * `links` is an array of up to 3 column arrays (array position = column number,
     * 1-indexed), each holding that column's links top-to-bottom — exactly the shape
     * the builder already groups links into for rendering. Order is the index *within
     * its column array*, not a flattened position, so a column move can never corrupt
     * another column's relative order the way the old `flatten(1)` did.
     */
    // Authorized in ReorderNavigationRequest: global navigation editing permission.
    public function updateOrder(ReorderNavigationRequest $request)
    {
        // The update permission applies globally to navigation.
        $this->authorize('update', new Navigation);

        $roots = $request->validated('navigation');

        DB::transaction(function () use ($roots): void {
            $positions = [];

            foreach ($roots as $rootOrder => $root) {
                $rootNavigation = Navigation::query()->lockForUpdate()->findOrFail($root['id']);
                abort_unless((int) $rootNavigation->parent_id === 0, 403);

                $positions[] = [$rootNavigation, $rootOrder, null];
                $children = Navigation::query()
                    ->whereKey($rootNavigation->descendantIds())
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($root['links'] ?? [] as $columnIndex => $columnItems) {
                    foreach ($columnItems as $childOrder => $child) {
                        $childNavigation = $children->get($child['id']);
                        abort_if($childNavigation === null, 403);

                        $positions[] = [$childNavigation, $childOrder, $columnIndex + 1];
                    }
                }
            }

            foreach ($positions as [$navigation, $order, $column]) {
                $navigation->order = $order;

                if ($column !== null) {
                    $extraAttributes = $navigation->extra_attributes ?? [];
                    $extraAttributes['column'] = $column;
                    $navigation->extra_attributes = $extraAttributes;
                }

                $navigation->save();
            }

            DB::afterCommit(NavigationService::clearCache(...));
        });

        return back()->with('success', __('messages.navigation.order_updated'));
    }

    /**
     * Remove the specified resource from storage.
     */
    #[Authorize('delete', 'navigation')]
    public function destroy(Navigation $navigation)
    {
        $navigation->delete();

        return redirect()->route('navigation.index')->with('info', $this->entityMessage('deleted', 'navigation'));
    }

    #[Authorize('restore', 'navigation')]
    public function restore(Navigation $navigation): RedirectResponse
    {
        return $this->restoreModel($navigation);
    }

    #[Authorize('forceDelete', 'navigation')]
    public function forceDelete(Navigation $navigation): RedirectResponse
    {
        return $this->forceDeleteModel($navigation);
    }

    /**
     * Which language the builder is currently editing — independent of the admin UI's
     * own locale, so switching to the EN menu doesn't require switching the whole
     * admin interface to English.
     */
    private function resolveLang(?string $lang): string
    {
        return in_array($lang, ['lt', 'en'], true) ? $lang : app()->getLocale();
    }

    private function isHeaderRoot(Navigation $item): bool
    {
        return $item->parent_id === 0 && NavigationPresenter::location($item->extra_attributes['location'] ?? null) === 'header';
    }

    /** @return (MenuItem&array{created_at: string|null, updated_at: string|null})|null */
    private function linkedRoot(IndexNavigationRequest $request): ?array
    {
        $id = $request->safe()->integer('edit');
        $item = $id > 0 ? Navigation::query()->find($id) : null;

        return $item !== null && $this->isHeaderRoot($item) && $request->user()->can('update', $item)
            ? NavigationPresenter::linkedRoot($item)
            : null;
    }

    /**
     * Root elements (parent selector options / footer root's own siblings) scoped to
     * one menu, so a header form never offers a footer column as a parent and vice
     * versa — the two builders assume disjoint root sets (NavigationService).
     *
     * @return Collection<int, Navigation>
     */
    private function rootElementsForLocation(string $location): Collection
    {
        return Navigation::where('parent_id', 0)->get()
            ->filter(fn (Navigation $root) => NavigationPresenter::location($root->extra_attributes['location'] ?? null) === $location)
            ->values();
    }

    /**
     * Topics aren't Typesense-searchable (a few dozen rows repo-wide, not worth indexing
     * — see AGENTS.md), so the form's link-target picker falls back to a plain list here
     * instead of the multi-collection search dialog used for pages/news/etc.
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

    /**
     * Heuristic, advisory drift indicator between the LT and EN trees: total item
     * counts per language, plus root items whose child count differs between the two
     * (matched by `order`, since roots have no other cross-language link). There is no
     * pairing table — a root that doesn't line up by order is simply not compared.
     *
     * @return array{counts: array<string, int>, mismatchedRoots: list<array<string, mixed>>}
     */
    private function buildTranslationSummary(): array
    {
        /** @var Collection<int, Navigation> $all */
        $all = Navigation::all(['id', 'lang', 'parent_id', 'order']);

        $counts = $all->countBy('lang');

        $childCounts = $all->where('parent_id', '!=', 0)->groupBy('parent_id')->map->count();

        $rootsByLangAndOrder = $all->where('parent_id', 0)
            ->groupBy('lang')
            ->map(fn (Collection $group) => $group->keyBy('order'));

        $ltRoots = $rootsByLangAndOrder->get('lt', collect());
        $enRoots = $rootsByLangAndOrder->get('en', collect());

        $mismatchedRoots = [];

        foreach ($ltRoots->keys()->merge($enRoots->keys())->unique() as $order) {
            $ltRoot = $ltRoots->get($order);
            $enRoot = $enRoots->get($order);

            $ltChildren = $ltRoot ? ($childCounts[$ltRoot->id] ?? 0) : null;
            $enChildren = $enRoot ? ($childCounts[$enRoot->id] ?? 0) : null;

            if ($ltChildren !== $enChildren) {
                $mismatchedRoots[] = [
                    'order' => $order,
                    'lt_children' => $ltChildren,
                    'en_children' => $enChildren,
                ];
            }
        }

        return [
            'counts' => [
                'lt' => $counts->get('lt', 0),
                'en' => $counts->get('en', 0),
            ],
            'mismatchedRoots' => $mismatchedRoots,
        ];
    }
}
