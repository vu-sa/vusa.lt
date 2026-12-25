<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\AdminController;
use App\Http\Requests\IndexEventTypeRequest;
use App\Http\Requests\ReorderEventTypesRequest;
use App\Http\Requests\StoreEventTypeRequest;
use App\Http\Requests\UpdateEventTypeRequest;
use App\Http\Traits\HandlesSoftDeletes;
use App\Http\Traits\HasTanstackTables;
use App\Models\EventType;
use App\Services\TanstackTableService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class EventTypeController extends AdminController
{
    use HandlesSoftDeletes, HasTanstackTables;

    public function __construct(private TanstackTableService $tableService) {}

    /**
     * Display a listing of the resource.
     */
    #[Authorize('viewAny', EventType::class)]
    public function index(IndexEventTypeRequest $request): Response
    {
        $query = EventType::query();

        $searchableColumns = ['name', 'slug'];

        $query = $this->applyTanstackFilters(
            $query,
            $request,
            $this->tableService,
            $searchableColumns,
            [
                'applySortBeforePagination' => true,
            ]
        );

        $deletedCount = $this->getTrashedCount($query);

        // Trash view only: lets the table say why permanent deletion is refused.
        $query = $this->withForceDeleteBlockers($query, $request, EventType::countsWithTrashed('calendarEvents'));

        $eventTypes = $query->paginate($request->getPerPage())
            ->withQueryString();

        $this->appendForceDeleteBlockedReason($eventTypes->getCollection(), $request);

        return Inertia::render('Admin/Taxonomies/IndexEventType', [
            'abilities' => [
                'update' => $request->user()->can('update', new EventType),
                'delete' => $request->user()->can('delete', new EventType),
                'restore' => $request->user()->can('restore', new EventType),
            ],
            'eventTypes' => [
                'data' => $eventTypes->getCollection()
                    ->map(function ($eventType) {
                        /** @var EventType $eventType */
                        return $eventType->toFullArray();
                    }),
                'meta' => [
                    'total' => $eventTypes->total(),
                    'per_page' => $eventTypes->perPage(),
                    'current_page' => $eventTypes->currentPage(),
                    'last_page' => $eventTypes->lastPage(),
                    'from' => $eventTypes->firstItem(),
                    'to' => $eventTypes->lastItem(),
                ],
            ],
            'allEventTypes' => EventType::query()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(['id', 'name', 'slug', 'is_active', 'sort_order'])
                ->map(fn (EventType $eventType): array => $eventType->toFullArray())
                ->values(),
            'filters' => $request->getFilters(),
            'sorting' => $request->getSorting(),
            'showDeleted' => $request->getShowDeleted(),
            'deletedCount' => $deletedCount,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    #[Authorize('create', EventType::class)]
    public function store(StoreEventTypeRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        if (! array_key_exists('sort_order', $validated) || $validated['sort_order'] === null) {
            $validated['sort_order'] = ((int) EventType::query()->max('sort_order')) + 1;
        }

        EventType::create($validated);

        return $this->redirectToIndexWithSuccess('eventTypes', $this->entityMessage('created', 'eventType'));
    }

    // Authorized in ReorderEventTypesRequest: every event type in the payload.
    public function reorder(ReorderEventTypesRequest $request): RedirectResponse
    {
        $ids = $request->orderedIds();

        DB::transaction(function () use ($ids): void {
            // Locking the whole live set makes a concurrent save wait, then fail as stale, instead of interleaving.
            $eventTypes = EventType::query()->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            if ($eventTypes->keys()->sort()->values()->all() !== collect($ids)->sort()->values()->all()) {
                throw ValidationException::withMessages(['ids' => __('messages.event_type.order_stale')]);
            }

            foreach ($ids as $position => $id) {
                $eventTypes[$id]->update(['sort_order' => $position]);
            }
        });

        return back()->with('success', __('messages.event_type.order_updated'));
    }

    /**
     * Update the specified resource in storage.
     */
    #[Authorize('update', 'eventType')]
    public function update(UpdateEventTypeRequest $request, EventType $eventType): RedirectResponse
    {
        $eventType->update($request->validated());

        return $this->redirectToIndexWithSuccess('eventTypes', $this->entityMessage('updated', 'eventType'));
    }

    /**
     * Remove the specified resource from storage.
     */
    #[Authorize('delete', 'eventType')]
    public function destroy(EventType $eventType): RedirectResponse
    {
        $eventType->delete();

        return $this->redirectToIndexWithSuccess('eventTypes', $this->entityMessage('deleted', 'eventType'));
    }

    #[Authorize('restore', 'eventType')]
    public function restore(EventType $eventType): RedirectResponse
    {
        return $this->restoreModel($eventType);
    }

    #[Authorize('forceDelete', 'eventType')]
    public function forceDelete(EventType $eventType): RedirectResponse
    {
        return $this->forceDeleteModel($eventType);
    }
}
