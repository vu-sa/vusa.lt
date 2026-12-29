<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Cadences\ResolveCadenceWindows;
use App\Http\Controllers\AdminController;
use App\Http\Requests\Cadences\StoreCadenceRequest;
use App\Http\Requests\Cadences\UpdateCadenceRequest;
use App\Models\Cadence;
use App\Models\CadenceStart;
use App\Services\Cadences\CadencePresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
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
        DB::transaction(function () use ($request): void {
            Cadence::create($request->validated());
            ResolveCadenceWindows::ensureStartsOrdered(ResolveCadenceWindows::shared(), CadenceStart::query()->get(), 'start_date');
        });

        return back()->with('success', $this->entityMessage('created', 'cadence'));
    }

    #[Authorize('update', 'cadence')]
    public function update(UpdateCadenceRequest $request, Cadence $cadence): RedirectResponse
    {
        DB::transaction(function () use ($cadence, $request): void {
            $shared = Cadence::query()->orderBy('id')->lockForUpdate()->get();
            $edited = $shared->findOrFail($cadence->id);
            $edited->fill($request->validated());
            ResolveCadenceWindows::ensureStartsOrdered($shared, CadenceStart::query()->get(), 'start_date');
            $edited->save();
        });

        return back()->with('success', $this->entityMessage('updated', 'cadence'));
    }

    #[Authorize('delete', 'cadence')]
    public function destroy(Cadence $cadence): RedirectResponse
    {
        try {
            DB::transaction(function () use ($cadence): void {
                $shared = Cadence::query()->orderBy('id')->lockForUpdate()->get();
                ResolveCadenceWindows::ensureStartsOrdered(
                    $shared->where('id', '!==', $cadence->id)->values(),
                    CadenceStart::query()->where('cadence_id', '!=', $cadence->id)->get(),
                    'cadence',
                );
                $shared->findOrFail($cadence->id)->delete();
            });
        } catch (ValidationException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', $this->entityMessage('deleted', 'cadence'));
    }
}
