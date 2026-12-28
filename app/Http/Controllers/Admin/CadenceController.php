<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\AdminController;
use App\Http\Requests\Cadences\StoreCadenceRequest;
use App\Http\Requests\Cadences\UpdateCadenceRequest;
use App\Http\Requests\Cadences\UpdateCadenceSettingsRequest;
use App\Models\Cadence;
use App\Services\Cadences\CadencePresenter;
use App\Settings\CadenceSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * Term boundaries. Kept out of {@see SettingsController} because this is a five-action
 * CRUD surface rather than the single edit/update pair every other settings group has.
 *
 * The settings screen owns the global ladder; institution overrides are created from the
 * institution form and are only listed here.
 */
class CadenceController extends AdminController
{
    /** @var list<string> */
    private const array WRITABLE = [
        'institution_id', 'start_meeting_id', 'end_meeting_id', 'start_date', 'end_date',
    ];

    public function index(CadenceSettings $cadenceSettings): InertiaResponse
    {
        abort_if(
            request()->user()->cannot('view-settings'),
            403,
            __('settings.messages.unauthorized'),
        );

        return Inertia::render('Admin/Settings/EditCadenceSettings', [
            'canEdit' => request()->user()->can('manage-settings'),
            'cadences' => CadencePresenter::all(),
            'settings' => [
                'default_start_month_day' => $cadenceSettings->default_start_month_day,
                'default_end_month_day' => $cadenceSettings->default_end_month_day,
            ],
        ]);
    }

    // Authorized in UpdateCadenceSettingsRequest: settings management permission.
    public function updateDefaults(
        UpdateCadenceSettingsRequest $request,
        CadenceSettings $cadenceSettings,
    ): RedirectResponse {
        $validated = $request->validated();

        $cadenceSettings->default_start_month_day = $validated['default_start_month_day'];
        $cadenceSettings->default_end_month_day = $validated['default_end_month_day'];
        $cadenceSettings->save();

        return back()->with('success', __('settings.messages.updated'));
    }

    // Authorized in StoreCadenceRequest: the institution named in the body.
    public function store(StoreCadenceRequest $request): RedirectResponse
    {
        Cadence::create($request->safe()->only(self::WRITABLE));

        return back()->with('success', $this->entityMessage('created', 'cadence'));
    }

    // Authorized in UpdateCadenceRequest: the cadence and its destination institution.
    public function update(UpdateCadenceRequest $request, Cadence $cadence): RedirectResponse
    {
        $cadence->fill($request->safe()->only(self::WRITABLE))->save();

        return back()->with('success', $this->entityMessage('updated', 'cadence'));
    }

    #[Authorize('delete', 'cadence')]
    public function destroy(Cadence $cadence): RedirectResponse
    {
        $cadence->delete();

        return back()->with('success', $this->entityMessage('deleted', 'cadence'));
    }
}
