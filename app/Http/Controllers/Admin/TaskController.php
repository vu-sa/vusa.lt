<?php

namespace App\Http\Controllers\Admin;

use App\Actions\BuildTaskIndexQuery;
use App\Events\TaskCreated;
use App\Http\Controllers\AdminController;
use App\Http\Requests\IndexTasksRequest;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskCompletionRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use App\Models\Tenant;
use App\Models\User;
use App\Services\ModelAuthorizer as Authorizer;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class TaskController extends AdminController
{
    public function __construct(public Authorizer $authorizer) {}

    /**
     * Mano → Užduotys: the tasks assigned to the current user.
     */
    public function index(IndexTasksRequest $request): Response
    {
        return $this->renderCollection($request, BuildTaskIndexQuery::SCOPE_MINE);
    }

    /**
     * Store a newly created resource in storage.
     */
    // Authorized in StoreTaskRequest: the task target in the body.
    public function store(StoreTaskRequest $request)
    {
        $validatedData = $request->safe();
        $taskData = [
            'name' => $validatedData['name'],
            'taskable_id' => $validatedData['taskable_id'],
            'taskable_type' => $validatedData['taskable_type'],
            'due_date' => $validatedData['due_date'],
        ];

        $people = $validatedData['responsible_people'] ?? [];
        $assigneeGroups = $request->boolean('separate_tasks')
            ? array_map(fn ($person): array => [$person], $people)
            : [$people];

        $assigner = $request->user();

        DB::transaction(function () use ($assigneeGroups, $taskData, $assigner): void {
            foreach ($assigneeGroups as $assignees) {
                $task = Task::create($taskData);
                $task->users()->attach($assignees);

                DB::afterCommit(fn () => event(new TaskCreated($task, $assigner)));
            }
        });

        return back()->with('success', $this->entityMessage('created', 'task'));
    }

    /**
     * Remove the specified resource from storage.
     */
    #[Authorize('delete', 'task')]
    public function destroy(Task $task)
    {
        $task->delete();

        return back()->with('success', $this->entityMessage('deleted', 'task'));
    }

    #[Authorize('update', 'task')]
    public function updateCompletionStatus(UpdateTaskCompletionRequest $request, Task $task)
    {
        // Prevent manual completion of auto-completing tasks
        if (! $task->canBeManuallyCompleted()) {
            return back()->with('error', __('messages.task.automatic_not_markable'));
        }

        $completed = $request->safe()->boolean('completed');

        if (! $completed && $task->loadMissing('taskable')->taskable === null) {
            return back()->with('error', __('messages.task.cannot_reopen_without_subject'));
        }

        $task->completed_at = $completed ? now() : null;

        $task->save();

        return back()->with('success', __('messages.task.status_updated'));
    }

    /**
     * ViSAK → Užduotys: every task in the padaliniai the user may read, on the same page as
     * their own list.
     */
    #[Authorize('viewAny', Task::class)]
    public function summary(IndexTasksRequest $request): Response
    {
        return $this->renderCollection($request, BuildTaskIndexQuery::SCOPE_TENANT);
    }

    private function renderCollection(IndexTasksRequest $request, string $scope): Response
    {
        /** @var User $user */
        $user = $request->user();

        $tasks = BuildTaskIndexQuery::execute($request, $scope, $user, $this->authorizer)
            ->paginate($request->getPerPage());

        // `?item=` opens the preview on a task that may sit past the first page; it resolves
        // through the same scope, so no id outside it can be reached.
        $itemId = $request->validated('item');
        $item = $itemId
            ? BuildTaskIndexQuery::base($scope, $user, $this->authorizer)->withListingRelations()->find($itemId)
            : null;

        return Inertia::render('Admin/Tasks/IndexTask', [
            'scope' => $scope,
            'data' => $tasks->getCollection()->map(fn (Task $task) => TaskResource::forListing($task, $user))->values(),
            'meta' => [
                'total' => $tasks->total(),
                'per_page' => $tasks->perPage(),
                'current_page' => $tasks->currentPage(),
                'last_page' => $tasks->lastPage(),
            ],
            'linkedTask' => $item ? TaskResource::forListing($item, $user) : null,
            'taskCounts' => fn () => BuildTaskIndexQuery::counts($scope, $user, $this->authorizer),
            'canViewAllTasks' => $user->can('viewAny', Task::class),
            'tenants' => $scope === BuildTaskIndexQuery::SCOPE_TENANT
                ? Tenant::query()
                    ->whereIn('id', BuildTaskIndexQuery::readableTenantIds($user, $this->authorizer))
                    ->orderBy('shortname')
                    ->get(['id', 'shortname'])
                    ->map(fn (Tenant $tenant) => ['id' => $tenant->id, 'shortname' => __($tenant->shortname)])
                : [],
        ]);
    }
}
