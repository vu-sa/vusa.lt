<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ActivityRequests\GetUserActivityRequests;
use App\Actions\BuildUserIndexQuery;
use App\Actions\DeleteUserPassword;
use App\Actions\Duties\ResolveTermCadences;
use App\Actions\Duties\SyncUserDuties;
use App\Actions\FindMergeableUserDuplicates;
use App\Actions\ForgetUserAccess;
use App\Actions\GenerateUserPassword;
use App\Actions\GetPermissableTenants;
use App\Actions\GetTenantsWithDutiesForForm;
use App\Actions\Media\SyncPersonPhoto;
use App\Actions\MergeUsers;
use App\Http\Controllers\AdminController;
use App\Http\Requests\ActivityRequests\ActivityRequestHistoryRequest;
use App\Http\Requests\GenerateUserPasswordRequest;
use App\Http\Requests\IndexUserRequest;
use App\Http\Requests\MergeUsersRequest;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Requests\UpdateUserSuperAdminRequest;
use App\Http\Resources\TaskResource;
use App\Http\Resources\UserRowResource;
use App\Http\Traits\HandlesSoftDeletes;
use App\Http\Traits\HasTanstackTables;
use App\Models\Duty;
use App\Models\StudyProgram;
use App\Models\User;
use App\Services\Duties\DutyPanelPresenter;
use App\Services\Duties\DutyPresenter;
use App\Services\ModelAuthorizer as Authorizer;
use App\Services\PostCreateRedirect;
use App\Services\TanstackTableService;
use App\Support\DutyPriority;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends AdminController
{
    use HandlesSoftDeletes, HasTanstackTables;

    public function __construct(public Authorizer $authorizer, private TanstackTableService $tableService) {}

    /**
     * Display a listing of the resource.
     */
    #[Authorize('viewAny', User::class)]
    public function index(IndexUserRequest $request): Response
    {
        $buildQuery = fn (bool $includeDuplicates = true) => $this->applyTanstackFilters(
            BuildUserIndexQuery::execute($request, $this->authorizer, $includeDuplicates),
            $request,
            $this->tableService,
            ['name', 'email', 'phone'],
            [
                'applySortBeforePagination' => true,
                'tenantRelation' => 'tenants',
                'permission' => 'users.read.padalinys',
                'handledFilters' => ['future_duty', 'membership', 'duplicates'],
            ]
        );

        // The duplicate filter only applies to live accounts, so it must not hide the trash door.
        $deletedCount = $this->getTrashedCount($buildQuery(includeDuplicates: false));
        $query = $buildQuery();

        // Trash view only: lets the table say why permanent deletion is refused.
        $query = $this->withForceDeleteBlockers($query, $request, ['authoredComments', 'institutionCheckIns', ...User::countsWithTrashed('createdProblems')]);

        $users = $query->paginate($request->getPerPage())
            ->withQueryString();

        $this->appendForceDeleteBlockedReason($users->getCollection(), $request);

        /** @var Collection<int, User> $collection */
        $collection = $users->getCollection();

        return Inertia::render('Admin/People/IndexUser', [
            'users' => [
                'data' => $collection->map(fn (User $user): array => UserRowResource::make($user)->resolve($request))->values(),
                'meta' => [
                    'total' => $users->total(),
                    'per_page' => $users->perPage(),
                    'current_page' => $users->currentPage(),
                    'last_page' => $users->lastPage(),
                    'from' => $users->firstItem(),
                    'to' => $users->lastItem(),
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
    #[Authorize('create', User::class)]
    public function create(Request $request)
    {
        return Inertia::render('Admin/People/CreateUser', [
            'tenantsWithDuties' => GetTenantsWithDutiesForForm::execute($request->user(), $this->authorizer),
            'permissableTenants' => GetPermissableTenants::execute($request->user(), $this->authorizer, 'users.create.padalinys'),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    #[Authorize('create', User::class)]
    public function store(StoreUserRequest $request, SyncPersonPhoto $syncImage, PostCreateRedirect $redirect)
    {
        $user = DB::transaction(function () use ($request, $syncImage): User {
            $user = new User;

            $validatedData = $request->safe();
            $user->fill(collect($validatedData)->except(['current_duties', 'profile_photo_media'])->toArray());

            $user->save();

            $syncImage->fromValidated($user, 'profile_photo', $request->validated(), 'profile_photo_media', $request->user());

            SyncUserDuties::execute(
                $request->user(),
                new SupportCollection($request->validated('current_duties')),
                new SupportCollection,
                $user,
                $this->authorizer,
                'users.create.padalinys'
            );

            return $user;
        });

        return redirect($redirect->url($request->user(), $user, 'users.show', 'view', 'users.index'))
            ->with('success', $this->entityMessage('created', 'user'));
    }

    /**
     * Display the specified resource.
     */
    // Authorized in ActivityRequestHistoryRequest: the user in the route.
    public function show(ActivityRequestHistoryRequest $request, User $user, GetUserActivityRequests $activityRequests): Response
    {
        $loadUser = fn () => once(function () use ($user) {
            $user->loadMissing([
                'current_duties.institution.tenant',
                'current_duties.types:id',
                'current_duties.institution.types:id,slug',
                'current_duties.current_users:id,name,profile_photo_path',
                'upcoming_duties.institution.tenant',
                'upcoming_duties.types:id',
                'upcoming_duties' => fn ($query) => $query->withPivot('created_at', 'updated_at'),
                'previous_duties.institution.tenant',
                'previous_duties.types:id',
                'previous_duties.formerNames',
            ]);
            $user->setRelation('current_duties', DutyPriority::sort($user->current_duties));
            $user->current_duties->each(fn (Duty $duty) => $duty->institution?->unsetRelation('types'));
            $user->append('has_password');

            return $user;
        });

        $taskStats = function () use ($user): array {
            $tasks = $user->tasks()->get(['tasks.id', 'tasks.completed_at', 'tasks.due_date', 'tasks.action_type']);

            return [
                'total' => $tasks->count(),
                'completed' => $tasks->whereNotNull('completed_at')->count(),
                'pending' => $tasks->whereNull('completed_at')->count(),
                'overdue' => $tasks->filter(fn ($item) => $item->isOverdue())->count(),
                'autoCompleting' => $tasks->filter(fn ($item) => ! $item->canBeManuallyCompleted())->count(),
            ];
        };

        $actor = fn () => once(fn () => request()->user());

        return Inertia::render('Admin/People/ShowUser', [
            'user' => fn () => DutyPresenter::withTermPivots($loadUser(), ['current_duties', 'upcoming_duties', 'previous_duties'], photoEditor: $actor()),
            'termCadences' => function () use ($loadUser) {
                $duties = $loadUser()->current_duties->concat($loadUser()->previous_duties);

                return ResolveTermCadences::execute($duties, $duties->pluck('pivot'));
            },
            'isSuperAdmin' => $user->isSuperAdmin(...),
            'activityRequests' => Inertia::defer(fn () => $activityRequests->history($user, $actor(), $request->historyPage()), 'activityRequests'),
            'tasks' => Inertia::defer(fn () => TaskResource::collection(
                $user->tasks()->withListingRelations()->latest('tasks.created_at')->get()
            )->resolve(), 'tasks'),
            'taskStats' => $taskStats,
            // Per-record, not from `auth.can`, which carries no flat permission names.
            'can' => fn () => [
                'viewActivityRequests' => $activityRequests->visible($user, $actor()),
                'update' => (bool) $actor()->can('update', $user),
                'delete' => (bool) $actor()->can('delete', $user),
                'updateSuperAdmin' => (bool) $actor()->isSuperAdmin(),
                'managePasswords' => (bool) ($actor()->isSuperAdmin() && $actor()->can('update', $user)),
            ],
            // The Priskirti sheet's programme picker: only someone who may act on it needs it, and it
            // does not belong on the first paint.
            'assignment' => Inertia::defer(fn () => $actor()->can('update', $user) ? [
                'studyPrograms' => DutyPanelPresenter::studyPrograms(StudyProgram::notArchived()->orWhereIn('id',
                    DB::table('dutiable_study_program')->whereIn('dutiable_id', $user->dutiables()->select('id'))->select('study_program_id'),
                )->get()),
            ] : null, 'userPanels'),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    #[Authorize('update', 'user')]
    public function edit(User $user)
    {
        $actor = Auth::user();

        return Inertia::render('Admin/People/EditUser', [
            'user' => [
                ...DutyPresenter::withTermPivots($user->load('current_duties')->append('has_password'), ['current_duties']),
                'profile_photo_media' => $user->imageData('profile_photo'),
            ],
            'canUpdateIdentity' => $actor->can('updateIdentity', $user),
            'duplicates' => Inertia::defer(fn () => app(FindMergeableUserDuplicates::class)->execute($actor, $user)),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    #[Authorize('update', 'user')]
    public function update(UpdateUserRequest $request, User $user)
    {
        $actor = $request->user();

        // Keep the field allowlist permission-scoped for callers that bypass request validation.
        $fields = ['facebook_url', 'phone', 'pronouns', 'show_pronouns'];

        if ($actor->can('updateName', $user)) {
            $fields[] = 'name';
        }

        if ($actor->can('updateIdentity', $user)) {
            $fields[] = 'email';
        }

        $mutation = fn () => DB::transaction(function () use ($request, $actor, $user, $fields): void {
            // The editor omits current_duties when duty assignments should stay as they are.
            if ($request->has('current_duties')) {
                SyncUserDuties::execute(
                    $actor,
                    new SupportCollection($request->validated('current_duties') ?? []),
                    $user->current_duties()->wherePivotNull('tenant_id')->wherePivotNull('via_dutiable_id')->pluck('duties.id'),
                    $user,
                    $this->authorizer,
                    'users.update.padalinys'
                );
            }

            $user->update($request->safe()->only($fields));
            app(SyncPersonPhoto::class)->fromValidated($user, 'profile_photo', $request->validated(), 'profile_photo_media', $actor);
        });

        // Editing your own profile can drop the duties that grant your access.
        $couldAffectSelf = $user->is($actor);

        if ($warning = $this->guardSelfLockout($actor, $couldAffectSelf, $request, $mutation)) {
            return $warning;
        }

        return back()->with('success', $this->entityMessage('updated', 'user'));
    }

    /**
     * Make a person a super admin or take it away. Other roles reach people only through their
     * duties' responsibilities, which scope them to a padalinys; a role held by the person
     * directly would apply in every padalinys they hold any duty in.
     */
    // Authorized in UpdateUserSuperAdminRequest: super admins only.
    public function updateSuperAdmin(UpdateUserSuperAdminRequest $request, User $user)
    {
        $actor = $request->user();
        $superAdminRole = config('permission.super_admin_role_name');

        $mutation = fn () => $request->boolean('is_super_admin')
            ? $user->assignRole($superAdminRole)
            : $user->removeRole($superAdminRole);

        // Removing your own Super Admin role locks you out, so it goes through the same guard as every access change.
        if ($warning = $this->guardSelfLockout($actor, $user->is($actor), $request, $mutation)) {
            return $warning;
        }

        ForgetUserAccess::execute([$user->getKey()]);

        return back()->with('success', $this->entityMessage('updated', 'user'));
    }

    /**
     * Remove the specified resource from storage.
     */
    #[Authorize('delete', 'user')]
    public function destroy(User $user)
    {
        // UserPolicy blocks this too, but Gate::before grants super admins every
        // ability outright, so the policy never runs for them.
        abort_if($user->is(Auth::user()), 403, __('users.cannot_delete_self'));

        $user->delete();

        return to_route('users.index')->with('info', $this->entityMessage('deleted', 'user'));
    }

    /**
     * Merge duplicate user accounts into one.
     */
    // Authorized in MergeUsersRequest: the users and any identity change in the body.
    public function mergeUsers(MergeUsersRequest $request): RedirectResponse
    {
        $keptUser = $request->keptUser();

        MergeUsers::execute($keptUser, $request->sourceUsers(), $request->validated('login_email'), $request->user(), $request->validated('dutiable_email_ids', []));

        // Merging from a duplicate's own edit page would send "back" to a deleted record.
        $redirect = $request->validated('redirect_to_kept')
            ? to_route('users.edit', $keptUser)
            : back();

        return $redirect->with('success', __('messages.merged'));
    }

    /**
     * Restore a soft-deleted user.
     */
    #[Authorize('restore', 'user')]
    public function restore(User $user): RedirectResponse
    {
        return $this->restoreModel($user, $this->entityMessage('restored', 'user'));
    }

    /**
     * Permanently delete a user.
     */
    #[Authorize('forceDelete', 'user')]
    public function forceDelete(User $user): RedirectResponse
    {
        abort_if($user->is(Auth::user()), 403, __('users.cannot_delete_self'));

        return $this->forceDeleteModel($user, $this->entityMessage('deleted', 'user'));
    }

    /**
     * Generate a random password for the user (super admin only).
     */
    // Authorized in GenerateUserPasswordRequest: super admins only.
    public function generatePassword(User $user, GenerateUserPasswordRequest $request)
    {
        $password = GenerateUserPassword::execute($user);

        return back()->with('data', $password)
            ->with('success', __('messages.user.password_created'));
    }

    /**
     * Delete a user's password (super admin only).
     */
    // Authorized in GenerateUserPasswordRequest: super admins only.
    public function deletePassword(User $user, GenerateUserPasswordRequest $request)
    {
        DeleteUserPassword::execute($user);

        return back()->with('success', __('messages.user.password_deleted'));
    }
}
