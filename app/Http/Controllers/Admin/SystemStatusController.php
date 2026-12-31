<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SystemMaintenanceAction;
use App\Http\Controllers\AdminController;
use App\Http\Requests\RunSystemMaintenanceRequest;
use App\Models\Role;
use App\Services\DeviceMetricService;
use App\Services\KeyExpiryService;
use App\Services\ListMetricService;
use App\Services\Monitoring\MaintenanceRunLog;
use App\Services\Monitoring\MaintenanceRunPresenter;
use App\Services\Monitoring\UptimeRobotClient;
use App\Services\SystemMaintenanceService;
use App\Services\SystemMonitorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Inertia\Inertia;

class SystemStatusController extends AdminController
{
    public function __construct(
        private readonly SystemMonitorService $monitor,
        private readonly DeviceMetricService $deviceMetrics,
        private readonly ListMetricService $listMetrics,
    ) {}

    #[Authorize('viewAny', Role::class)]
    public function index(Request $request, KeyExpiryService $keyExpiry, MaintenanceRunLog $runs, UptimeRobotClient $uptimeRobot)
    {
        $isSuperAdmin = $request->user()->isSuperAdmin();

        return Inertia::render('Admin/SystemStatus', [
            'lastUpdated' => now()->toISOString(),
            'status' => fn () => $this->status($isSuperAdmin, $keyExpiry),
            // Unconfigured is known at once, so the page shows no skeleton for a section that never comes.
            'externalSites' => $uptimeRobot->isConfigured()
                ? Inertia::defer(fn () => $uptimeRobot->overview())
                : null,
            'deviceMetrics' => fn () => $this->deviceMetrics->getRecentMetrics(30),
            'listMetrics' => fn () => $this->listMetrics->recent(30),
            'maintenanceRuns' => fn () => $isSuperAdmin ? MaintenanceRunPresenter::recent($runs) : [],
            'maintenanceActions' => $isSuperAdmin
                ? array_map(fn (SystemMaintenanceAction $action) => [
                    'action' => $action->value,
                    'queued' => $action->isQueued(),
                    'disruptive' => $action->isDisruptive(),
                ], SystemMaintenanceAction::cases())
                : [],
        ]);
    }

    private function status(bool $isSuperAdmin, KeyExpiryService $keyExpiry): array
    {
        $status = $this->monitor->getAllStatus();

        if ($isSuperAdmin) {
            $status['key_expiry'] = $keyExpiry->status();
        } else {
            // Command output can name people.
            $status['background_work']['problems'] = array_map(
                fn (array $problem): array => [...$problem, 'error' => null],
                $status['background_work']['problems'],
            );
        }

        return $status;
    }

    // Authorized in RunSystemMaintenanceRequest: super admins only.
    public function runMaintenance(RunSystemMaintenanceRequest $request, SystemMaintenanceService $maintenance): RedirectResponse
    {
        $action = $request->action();

        if (! $maintenance->run($action, $request->user())) {
            return back()->with('error', __('messages.system_maintenance.failed'));
        }

        return back()->with('success', __($action->isQueued()
            ? 'messages.system_maintenance.queued'
            : 'messages.system_maintenance.done'));
    }
}
