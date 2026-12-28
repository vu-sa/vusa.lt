<?php

namespace App\Http\Controllers\Api\Admin;

use App\Actions\Trash\ResolveRelatedTrash;
use App\Contracts\Archivable;
use App\Contracts\GuardsForceDelete;
use App\Contracts\KeepsHistory;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\IndexTrashRequest;
use App\Http\Requests\Trash\RelatedTrashRequest;
use App\Http\Requests\Trash\TrashAbilitiesRequest;
use App\Http\Traits\HasTanstackTables;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\News;
use App\Models\Page;
use App\Models\User;
use App\Services\MeetingAccessService;
use App\Services\ModelAuthorizer;
use App\Services\TanstackTableService;
use App\Support\Archive\RecordHistory;
use App\Support\TrashCollections;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;

/**
 * The trash view of the Typesense-backed collections. The search index never holds soft-deleted
 * rows, so their trash reads the database — but it answers with each model's search document,
 * so the page renders trash through the same cells as the live list.
 */
class TrashApiController extends ApiController
{
    use HasTanstackTables;

    /**
     * Allowlisted collections; the route constrains `{collection}` to these keys.
     *
     * @var array<string, array{model: class-string<Model>, tenantRelation: string, permission: string, search: list<string>, blockers: list<string>}>
     */
    public const array COLLECTIONS = [
        'institutions' => [
            'model' => Institution::class,
            'tenantRelation' => 'tenant',
            'permission' => 'institutions.read.padalinys',
            'search' => ['name', 'alias', 'email'],
            'blockers' => ['checkIns'],
        ],
        'meetings' => [
            'model' => Meeting::class,
            'tenantRelation' => 'tenants',
            'permission' => 'meetings.read.padalinys',
            'search' => ['title', 'description'],
            'blockers' => [],
        ],
        'news' => [
            'model' => News::class,
            'tenantRelation' => 'tenant',
            'permission' => 'news.read.padalinys',
            'search' => ['title', 'short'],
            'blockers' => [],
        ],
        'pages' => [
            'model' => Page::class,
            'tenantRelation' => 'tenant',
            'permission' => 'pages.read.padalinys',
            'search' => ['title', 'permalink'],
            'blockers' => [],
        ],
    ];

    public function __construct(
        private readonly TanstackTableService $tableService,
        private readonly ModelAuthorizer $authorizer,
    ) {}

    public function index(IndexTrashRequest $request, string $collection): JsonResponse
    {
        $config = self::COLLECTIONS[$collection];

        $this->authorize('viewAny', $config['model']);

        return match ($collection) {
            'institutions' => $this->respond($this->tenantScoped(Institution::onlyTrashed()->withCount(Institution::countsWithTrashed('meetings', 'duties')), $request->user(), $config), $request, $config),
            'meetings' => $this->respond(app(MeetingAccessService::class)->trashedMeetings(Meeting::onlyTrashed(), $request->user()), $request, $config),
            'news' => $this->respond($this->tenantScoped(News::onlyTrashed(), $request->user(), $config), $request, $config),
            'pages' => $this->respond($this->tenantScoped(Page::onlyTrashed(), $request->user(), $config), $request, $config),
            default => abort(404),
        };
    }

    /**
     * What the user may do with each visible row of any trash view; rows they may do nothing with are left out.
     */
    // Authorized in TrashAbilitiesRequest: `viewAny` on the collection's model.
    public function abilities(TrashAbilitiesRequest $request): JsonResponse
    {
        $user = $this->requireAuth($request);
        $data = [];

        foreach ($request->records() as $record) {
            $abilities = [
                'restore' => $user->can('restore', $record),
                'forceDelete' => $user->can('forceDelete', $record)
                    && ! ($record instanceof GuardsForceDelete && $record->forceDeleteBlockedReason() !== null),
                'archive' => $record instanceof Archivable && $user->can('restore', $record) && $user->can('unarchive', $record),
            ];

            if (in_array(true, $abilities, true)) {
                $data[(string) $record->getKey()] = $abilities;
            }
        }

        return $this->jsonSuccess((object) $data);
    }

    /** Asked before restoring: what else in the trash belongs to these records. */
    // Authorized in RelatedTrashRequest: every picked record.
    public function related(RelatedTrashRequest $request): JsonResponse
    {
        return $this->jsonSuccess(ResolveRelatedTrash::execute($request->records(), $this->requireAuth($request)));
    }

    /** Asked before a live record is deleted: with history it can only be archived. */
    public function history(string $collection, string $id): JsonResponse
    {
        $record = TrashCollections::MODELS[$collection]::query()->findOrFail($id);
        $this->authorize('delete', $record);

        return $this->jsonSuccess([
            'history' => $record instanceof KeepsHistory ? RecordHistory::describe($record) : null,
            'can_archive' => request()->user()->can('archive', $record),
            'duties_count' => $record instanceof Institution ? $record->duties()->count() : 0,
        ]);
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  array{tenantRelation: string, permission: string}  $config
     * @return Builder<TModel>
     */
    private function tenantScoped(Builder $query, User $actor, array $config): Builder
    {
        return $this->tableService->applyPermissionFiltering($query, $actor, $config['tenantRelation'], $config['permission'], $this->authorizer);
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $trashed
     * @param  array{tenantRelation: string, permission: string, search: list<string>, blockers: list<string>}  $config
     */
    private function respond(Builder $trashed, IndexTrashRequest $request, array $config): JsonResponse
    {
        $query = $this->applyTanstackFilters(
            $trashed,
            $request,
            $this->tableService,
            $config['search'],
        );

        if ($config['blockers'] !== []) {
            $query->withCount($config['blockers']);
        }

        if ($query->hasNamedScope('withSearchableRelations')) {
            $query->scopes('withSearchableRelations');
        }

        $records = $query->paginate($request->getPerPage());

        return $this->jsonSuccess([
            'items' => $records->getCollection()->map(fn (Model $record): array => $this->row($record))->values(),
            'total' => $records->total(),
            'per_page' => $records->perPage(),
            'current_page' => $records->currentPage(),
            'last_page' => $records->lastPage(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function row(Model $record): array
    {
        $deletedAt = $record->getAttribute('deleted_at');

        $row = [
            ...(method_exists($record, 'toSearchableArray') ? $record->toSearchableArray() : []),
            'id' => (string) $record->getKey(),
            'deleted_at' => $deletedAt instanceof CarbonInterface ? $deletedAt->toIso8601String() : null,
            'force_delete_blocked_reason' => $record instanceof GuardsForceDelete ? $record->forceDeleteBlockedReason() : null,
        ];

        if ($record instanceof Meeting || $record instanceof News || $record instanceof Page) {
            $row['abilities'] = [
                'restore' => request()->user()->can('restore', $record),
                'forceDelete' => request()->user()->can('forceDelete', $record),
            ];
        }

        return $row;
    }
}
