<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Tenants\CreateTenant;
use App\Enums\LocaleEnum;
use App\Enums\TenantType;
use App\Http\Controllers\AdminController;
use App\Http\Requests\EditTenantMainPageRequest;
use App\Http\Requests\IndexTenantRequest;
use App\Http\Requests\StoreTenantRequest;
use App\Http\Requests\UpdateContentRequest;
use App\Http\Requests\UpdateTenantRequest;
use App\Models\Content;
use App\Models\Tenant;
use App\Services\ContentService;
use App\Services\TenantPresenter;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class TenantController extends AdminController
{
    /**
     * Display a listing of the resource.
     */
    #[Authorize('viewAny', Tenant::class)]
    public function index(IndexTenantRequest $request): Response
    {
        // A short list sent whole: the collection searches, sorts and filters it in the browser.
        return Inertia::render('Admin/People/IndexTenant', [
            'tenants' => TenantPresenter::rows($request->user()),
        ]);
    }

    #[Authorize('create', Tenant::class)]
    public function create(): Response
    {
        return Inertia::render('Admin/People/CreateTenant');
    }

    /**
     * Store a newly created resource in storage.
     */
    #[Authorize('create', Tenant::class)]
    public function store(StoreTenantRequest $request, CreateTenant $create)
    {
        $tenant = $create->execute($request->safe()->except('create_institution'), $request->boolean('create_institution'), $request->user());

        return redirect()->route('tenants.edit', $tenant)->with('success', $this->entityMessage('created', 'tenant'));
    }

    #[Authorize('update', 'tenant')]
    public function edit(Request $request, Tenant $tenant): Response
    {
        return Inertia::render('Admin/People/EditTenant', [
            'tenant' => TenantPresenter::forEdit($tenant),
            // Super admins skip TenantPolicy, which allows deleting only a PKP.
            'canDelete' => $tenant->type === TenantType::Pkp && $request->user()->can('delete', $tenant),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    #[Authorize('update', 'tenant')]
    public function update(UpdateTenantRequest $request, Tenant $tenant)
    {
        $tenant->fill($request->validated());

        $tenant->save();

        return back()->with('success', $this->entityMessage('updated', 'tenant'));
    }

    /**
     * Remove the specified resource from storage.
     */
    #[Authorize('delete', 'tenant')]
    public function destroy(Tenant $tenant)
    {
        try {
            DB::transaction(fn () => $tenant->delete());
        } catch (QueryException $e) {
            // Restricting foreign keys keep a tenant that still owns records.
            throw_unless($e->getCode() === '23000', $e);

            return back()->with('error', __('messages.tenant.has_records'));
        }

        return redirect()->route('tenants.index')->with('success', $this->entityMessage('deleted', 'tenant'));
    }

    #[Authorize('updateMainPage', 'tenant')]
    public function editMainPage(EditTenantMainPageRequest $request, Tenant $tenant)
    {
        $locale = $request->requestedLocale();
        $content = $tenant->homepageContents()
            ->where('locale', $locale->value)
            ->with('content.parts')
            ->first()?->content;

        return Inertia::render('Admin/Content/EditHomePage', [
            'tenant' => $tenant,
            'content' => $content,
            'locale' => $locale->value,
        ]);
    }

    #[Authorize('updateMainPage', 'tenant')]
    public function updateMainPage(UpdateContentRequest $request, Tenant $tenant)
    {
        // `validated()` only keeps array-shaped fields (`parts.*.options`, `json_content.*`
        // sub-values) down to the wildcard sub-keys the shared union of block-type rules
        // happens to name — a type-specific option no other block also declares (hero-carousel's
        // `scrim`/`grayscale`/`autoplay`, say) is silently dropped, not merely left unvalidated.
        // Read the already-validated request's raw `parts` instead, same as
        // PageController::update()/NewsController's `$request->content['parts']` — the rules
        // above still ran and would have failed the request on genuinely malformed input.
        $locale = $request->validated('locale');
        $parts = $request->input('parts', []);

        DB::transaction(function () use ($tenant, $locale, $parts): void {
            $lockedTenant = Tenant::query()->lockForUpdate()->findOrFail($tenant->id);
            $homepageContent = $lockedTenant->homepageContents()
                ->where('locale', $locale)
                ->first();

            $homepageContent ??= $lockedTenant->homepageContents()->create([
                'content_id' => Content::query()->create()->id,
                'locale' => $locale,
            ]);

            app(ContentService::class)->updateContentParts($homepageContent->content, $parts);
        });

        foreach (LocaleEnum::cases() as $locale) {
            Cache::tags(['homepage'])->forget("homepage_content_{$tenant->id}_{$locale->value}");
        }

        return redirect()->back()->with('success', $this->entityMessage('updated', 'tenant'));
    }
}
