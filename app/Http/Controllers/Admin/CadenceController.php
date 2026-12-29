<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\AdminController;
use App\Http\Requests\Cadences\StoreCadenceRequest;
use App\Http\Requests\Cadences\UpdateCadenceRequest;
use App\Models\Cadence;
use App\Services\Cadences\CadencePresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class CadenceController extends AdminController
{
    #[Authorize('view-settings')]
    public function index(): InertiaResponse
    {
        return Inertia::render('Admin/Settings/EditCadenceSettings', [
            'canEdit' => request()->user()->can('manage-settings'),
            'cadences' => CadencePresenter::all(),
        ]);
    }

    #[Authorize('create', Cadence::class)]
    public function store(StoreCadenceRequest $request): RedirectResponse
    {
        DB::transaction(fn () => Cadence::create($request->validated()));

        return back()->with('success', $this->entityMessage('created', 'cadence'));
    }

    #[Authorize('update', 'cadence')]
    public function update(UpdateCadenceRequest $request, Cadence $cadence): RedirectResponse
    {
        DB::transaction(fn () => $cadence->update($request->validated()));

        return back()->with('success', $this->entityMessage('updated', 'cadence'));
    }

    #[Authorize('delete', 'cadence')]
    public function destroy(Cadence $cadence): RedirectResponse
    {
        DB::transaction(fn () => $cadence->delete());

        return back()->with('success', $this->entityMessage('deleted', 'cadence'));
    }
}
