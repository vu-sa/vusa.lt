<?php

namespace App\Http\Controllers;

use App\Actions\ForgetUserAccess;
use App\Http\Traits\TranslatesEntityMessages;
use App\Models\User;
use App\Services\AdminNavigation\AdminNavigationCatalog;
use App\Services\Permissions\AccessChangeAnalyzer;
use App\Services\Permissions\AccessChangeReport;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

abstract class AdminController extends Controller
{
    use TranslatesEntityMessages;

    /**
     * Gate a workspace's overview page on the navigation catalog: it opens for exactly the users
     * whose tab row would show it, so the page and its tab can never disagree.
     */
    protected function authorizeWorkspace(string $workspaceKey): void
    {
        $user = request()->user();

        if ($user === null || ! app(AdminNavigationCatalog::class)->opensWorkspace($user, $workspaceKey)) {
            throw new AuthorizationException;
        }
    }

    /**
     * Run a persistence mutation, guarding against the acting user locking
     * themselves out of admin access.
     *
     * The mutation is always executed exactly once. When the change could affect
     * the acting user and hasn't been acknowledged, it runs through
     * {@see AccessChangeAnalyzer} which rolls it back and returns a redirect
     * carrying an `access_change_warning` flash if it would remove one of the
     * user's own roles. Super admins are only blocked when the change removes the
     * Super Admin role itself — losing an ordinary duty role never blocks them. In
     * every other case the mutation is committed normally and null is returned,
     * signalling the caller to continue to its success response.
     *
     * @param  Closure():mixed  $mutation  The persistence to perform
     */
    protected function guardSelfLockout(User $actor, bool $couldAffectSelf, Request $request, Closure $mutation, bool $allowAcknowledgement = true): ?RedirectResponse
    {
        // DELETE requests from some clients/environments carry the acknowledgement
        // in the query string rather than the body, so check both sources.
        $acknowledged = $allowAcknowledgement && ($request->boolean('acknowledge_access_change')
            || filter_var($request->query('acknowledge_access_change'), FILTER_VALIDATE_BOOLEAN));

        if (! $couldAffectSelf || $acknowledged) {
            $mutation();

            if ($couldAffectSelf) {
                $this->forgetActorPermissionMaps($actor);

                // The actor acknowledged a change to their own roles. It may have
                // removed the permission that lets them view the page they came
                // from, so the caller's back() would 403 (and Inertia would throw a
                // network error). Land them on the dashboard (auth-only) instead.
                return redirect()->route('dashboard')->with('success', __('access_change.applied'));
            }

            return null;
        }

        $superRole = config('permission.super_admin_role_name');
        $shouldBlock = $actor->isSuperAdmin()
            ? fn (AccessChangeReport $report) => in_array($superRole, $report->lostRoles, true)
            : fn (AccessChangeReport $report) => count($report->lostRoles) > 0;

        $report = app(AccessChangeAnalyzer::class)->apply($actor, $mutation, $shouldBlock);

        if ($shouldBlock($report)) {
            return back()->with('access_change_warning', $report->toArray());
        }

        // The analyzer committed the change; refresh the actor's cached menus.
        $this->forgetActorPermissionMaps($actor);

        return null;
    }

    private function forgetActorPermissionMaps(User $actor): void
    {
        ForgetUserAccess::execute([$actor->id]);
    }
}
