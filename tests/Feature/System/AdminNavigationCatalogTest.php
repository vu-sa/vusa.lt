<?php

/**
 * The navigation catalog (O19) is the single, server-side definition of "which admin pages does
 * this user get" — see `App\Services\AdminNavigation\AdminNavigationCatalog`. These tests lock in
 * the exact shape per persona so a future permission change that silently shows or hides a
 * section is caught here rather than in a rep's face, plus a route-coverage guard so a new
 * `/mano` index route cannot be forgotten.
 *
 * @see AGENTS.md — "Every mutating route authorizes" (this catalog only ever hides GET routes;
 *      it grants nothing a controller does not already allow)
 */

use App\Models\Form;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AdminNavigation\AdminNavigationCatalog;
use App\Services\ModelAuthorizer;
use App\Services\Permissions\PermissionMapBuilder;
use App\Services\Permissions\PermissionMatrixPresenter;
use App\Settings\FormSettings;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

pest()->use(RefreshDatabase::class);

/**
 * Bare-name GET routes with no `.index` suffix that are still a workspace/section entry point,
 * so the coverage guard must check them exactly like an `.index` route.
 */
const SECTION_LANDING_ROUTES = [
    'dashboard', 'dashboard.atstovavimas', 'dashboard.atstovavimas.padaliniai', 'dashboard.atstovavimas.statistika', 'dashboard.reservations', 'dashboard.svetaine',
    'dashboard.organizacija', 'dashboard.sistema',
    'institutionGraph', 'dutiables.timeline', 'tasks.summary', 'systemStatus',
    'mailQueue', 'administration', 'duties.updateUsersWizard', 'profile', 'learningPath.show', 'knowledgeBase.show',
];

/**
 * Routes deliberately left out of the catalog, with the reason review should hold it to.
 */
const EXCLUDED_FROM_CATALOG = [
    'administration' => 'Visi skyriai is the catalog rendered as a map (PR 7.5); it lists every section, so it is not one itself',
    'profile' => 'reached from the account menu, not a workspace section (PR 4.4)',
    'notifications.index' => 'reached from the notification bell and the phone bottom bar, not a Pradžia tab',
    'profile.notifications' => 'Pranešimų nustatymai, reached from the account menu and Paskyra (PR 9.9)',
    'settings.cadences.index' => 'reached from within Nustatymai, not a top-level section',
    'representatives.index' => 'legacy redirect to Padaliniai',
    'search.index' => 'legacy redirect; cross-entity search lives in the command palette',
    'seasonTree.show' => 'the winter tree is reached from the Pradžia hero and the account menu, only in season',
];

/**
 * GET `/mano` routes that deliberately belong to no workspace: they are reached from the account
 * menu or Pagalba, or are legacy redirects that never render (`SearchController`'s own docblocks).
 */
const WORKSPACELESS_ROUTES = [
    'administration', 'profile', 'profile.appearance', 'profile.notifications',
    'seasonTree.show',
    'search.index', 'search.agendaItems', 'search.institutions',
    'search.meetings', 'search.resources', 'representatives.index', 'representatives.show',
    // The notification bell and the phone bottom bar open it; Pradžia has no tab for it.
    'notifications.index',
    // Redirects straight out to the file's anonymous SharePoint link; never rendered as a page.
    'fileableFiles.open',
    // Redirects to the page of the item where the conversation is.
    'agendaItemHandoffs.show',
    // Streams a private comment image.
    'comments.image',
    'dashboard.atstovavimas.statistika.export',
    // The removed term map redirects to Rodyklė A–Ž.
    'knowledgeBase.graph', 'knowledgeBase.mine',
    // JSON lookups, a thumbnail and a source redirect never render shell pages.
    'knowledgeItems.documentSearch', 'knowledgeItems.linkOptions', 'knowledgeItems.thumbnail', 'knowledgeItems.openSource',
];

/**
 * Every section that claims a route, best match first: a section carrying `routeParams` only
 * claims the route when the params agree, and an exact name beats a wildcard. The frontend's
 * `resolveActive()` (useAdminNavigation.ts) implements the same order.
 *
 * @param  list<array<string, mixed>>  $workspaces
 * @param  array<string, mixed>  $params
 * @return list<array{workspace: string, section: string}>
 */
function catalogCandidates(array $workspaces, string $routeName, array $params = []): array
{
    $candidates = [];

    foreach ($workspaces as $workspace) {
        foreach ($workspace['sections'] as $section) {
            $pattern = collect($section['matches'])->first(fn (string $pattern) => Str::is($pattern, $routeName));

            $paramsAgree = collect($section['routeParams'])
                ->every(fn ($value, $key) => (string) ($params[$key] ?? '') === (string) $value);

            if ($pattern === null || ! $paramsAgree) {
                continue;
            }

            $candidates[] = [
                'workspace' => $workspace['key'],
                'section' => $section['key'],
                'withParams' => $section['routeParams'] !== [],
                'exact' => $pattern === $routeName,
                'borrowed' => $section['borrowed'],
            ];
        }
    }

    return collect($candidates)
        ->sortBy([['withParams', 'desc'], ['exact', 'desc'], ['borrowed', 'asc']])
        ->map(fn (array $candidate) => ['workspace' => $candidate['workspace'], 'section' => $candidate['section']])
        ->values()
        ->all();
}

/**
 * @return Collection<int, string>
 */
function adminGetRouteNames(): Collection
{
    return collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route) => in_array('GET', $route->methods(), true))
        ->filter(fn ($route) => str_starts_with($route->uri(), 'mano'))
        ->map(fn ($route) => $route->getName())
        ->filter()
        ->unique()
        ->values();
}

/**
 * @return array<string, list<string>> workspace key => ordered section keys
 */
function catalogSummary(AdminNavigationCatalog $catalog, User $user): array
{
    return collect($catalog->for($user)['workspaces'])
        ->mapWithKeys(fn (array $workspace) => [
            $workspace['key'] => collect($workspace['sections'])->pluck('key')->all(),
        ])
        ->all();
}

/**
 * @return list<array{routeName: string, routeParams: array<string, mixed>}>
 */
function catalogVisitableSections(AdminNavigationCatalog $catalog, User $user): array
{
    return collect($catalog->for($user)['workspaces'])
        ->flatMap(fn (array $workspace) => $workspace['sections'])
        ->map(fn (array $section) => ['routeName' => $section['routeName'], 'routeParams' => $section['routeParams']])
        ->unique(fn (array $section) => $section['routeName'].json_encode($section['routeParams']))
        ->values()
        ->all();
}

beforeEach(function (): void {
    $this->tenant = Tenant::query()->inRandomOrder()->first();
    $this->catalog = app(AdminNavigationCatalog::class);
});

test('palette commands follow create permissions and reuse the collection sheet target', function (): void {
    $adminCommands = collect($this->catalog->for(makeAdminUser($this->tenant))['commandActions']);
    $memberCommands = collect($this->catalog->for(makeUser($this->tenant))['commandActions']);

    expect($adminCommands->firstWhere('key', 'new_news')['target']['routeName'])->toBe('news.create')
        ->and($adminCommands->firstWhere('key', 'new_tag')['target'])->toBe([
            'kind' => 'route', 'routeName' => 'tags.index', 'routeParams' => ['create' => '1'],
        ])
        ->and($adminCommands->pluck('key')->all())->toContain('new_learning_step', 'new_knowledge_item')
        ->and($memberCommands->pluck('key')->all())->toContain('new_support_request', 'new_reservation')
        ->and($memberCommands->pluck('key')->all())->not->toContain('new_news', 'new_tag');
});

describe('per-persona visibility', function (): void {
    test('a plain member sees Pradžia, the public ViSAK collections and the always-visible reservation entries', function (): void {
        $user = makeUser($this->tenant);

        // Rezervacijos' Apžvalga is deliberately "always" (.ai/rules/shell.md); ResourcePolicy::viewAny()
        // and ReservationPolicy::create() are unconditional, and ReservationPolicy::viewList() opens the
        // list to anyone who can reserve (holding only their own) — so a member with no role at all
        // still gets a foothold in Rezervacijos. Active institutions, public meetings, their agenda items
        // documents and problems are open to every admin too (the viewAny() of each policy).
        expect(catalogSummary($this->catalog, $user))->toEqual([
            'pradzia' => ['apzvalga', 'uzduotys', 'atsakomybes', 'veiklos_uzklausos', 'mano_uzklausos'],
            'wiki' => ['wiki', 'kelias', 'mokymai', 'rodykle'],
            'atstovavimas' => ['apzvalga', 'padaliniu_apzvalga', 'institucijos', 'posedziai', 'darbotvarkes_klausimai', 'dokumentai', 'problemos'],
            'rezervacijos' => ['apzvalga', 'rezervacijos', 'istekliai'],
        ]);

        $payload = $this->catalog->for($user);
        expect(array_column($payload['workspaces'], 'key'))->toBe(['pradzia', 'atstovavimas', 'rezervacijos', 'wiki'])
            ->and($payload['workspaces'][0])->toEqual([
                'key' => 'pradzia',
                'label' => 'shell.workspaces.pradzia.title',
                'description' => 'shell.workspaces.pradzia.description',
                'sections' => [
                    ['key' => 'apzvalga', 'label' => 'shell.sections.apzvalga', 'routeName' => 'dashboard', 'routeParams' => [], 'entityType' => null, 'description' => null, 'collectionActions' => [], 'matches' => ['dashboard'], 'borrowed' => false],
                    ['key' => 'uzduotys', 'label' => 'shell.sections.uzduotys', 'routeName' => 'tasks.index', 'routeParams' => [], 'entityType' => 'task', 'description' => 'shell.section_descriptions.uzduotys', 'collectionActions' => [], 'matches' => ['tasks.index'], 'borrowed' => false],
                    ['key' => 'atsakomybes', 'label' => 'shell.sections.atsakomybes', 'routeName' => 'profile.roles', 'routeParams' => [], 'entityType' => null, 'description' => 'shell.section_descriptions.atsakomybes', 'collectionActions' => [], 'matches' => ['profile.roles'], 'borrowed' => false],
                    ['key' => 'veiklos_uzklausos', 'label' => 'shell.sections.veiklos_uzklausos', 'routeName' => 'profile.activityRequests', 'routeParams' => [], 'entityType' => null, 'description' => 'shell.section_descriptions.veiklos_uzklausos', 'collectionActions' => [], 'matches' => ['profile.activityRequests'], 'borrowed' => false],
                    ['key' => 'mano_uzklausos', 'label' => 'shell.sections.mano_uzklausos', 'routeName' => 'mySupportRequests.index', 'routeParams' => [], 'entityType' => null, 'description' => 'shell.section_descriptions.mano_uzklausos', 'collectionActions' => [], 'matches' => ['mySupportRequests.*'], 'borrowed' => false],
                ],
                'menu' => [
                    ['key' => 'apzvalga', 'label' => 'shell.sections.apzvalga', 'startsGroup' => false, 'featured' => false, 'sections' => ['apzvalga']],
                    ['key' => 'uzduotys', 'label' => 'shell.sections.uzduotys', 'startsGroup' => false, 'featured' => false, 'sections' => ['uzduotys']],
                    ['key' => 'atsakomybes', 'label' => 'shell.sections.atsakomybes', 'startsGroup' => true, 'featured' => false, 'sections' => ['atsakomybes']],
                    ['key' => 'uzklausos', 'label' => 'shell.menu.uzklausos', 'startsGroup' => false, 'featured' => false, 'sections' => ['veiklos_uzklausos', 'mano_uzklausos']],
                ],
                'createActions' => [
                    ['key' => 'new_support_request', 'label' => 'shell.actions.new_support_request.title', 'description' => 'shell.actions.new_support_request.description', 'entityType' => null, 'target' => ['kind' => 'route', 'routeName' => 'mySupportRequests.create']],
                ],
                'experimental' => false,
            ])
            ->and($payload['workspaces'][3])->toEqual([
                'key' => 'wiki',
                'label' => 'shell.workspaces.wiki.title',
                'description' => 'shell.workspaces.wiki.description',
                'experimental' => true,
                'sections' => [
                    ['key' => 'wiki', 'label' => 'shell.sections.wiki', 'routeName' => 'knowledgeBase.show', 'routeParams' => [], 'entityType' => null, 'description' => 'shell.section_descriptions.wiki', 'collectionActions' => [], 'matches' => ['knowledgeBase.show', 'knowledgeSections.show'], 'borrowed' => false],
                    ['key' => 'kelias', 'label' => 'shell.sections.kelias', 'routeName' => 'learningPath.show', 'routeParams' => [], 'entityType' => null, 'description' => 'shell.section_descriptions.kelias', 'collectionActions' => [], 'matches' => ['learningPath.*', 'learningSteps.show'], 'borrowed' => false],
                    ['key' => 'mokymai', 'label' => 'shell.sections.mokymai', 'routeName' => 'trainings.index', 'routeParams' => [], 'entityType' => null, 'description' => 'shell.section_descriptions.mokymai', 'collectionActions' => [], 'matches' => ['trainings.*'], 'borrowed' => false],
                    ['key' => 'rodykle', 'label' => 'shell.sections.rodykle', 'routeName' => 'knowledgeItems.alphabet', 'routeParams' => [], 'entityType' => null, 'description' => 'shell.section_descriptions.rodykle', 'collectionActions' => [], 'matches' => ['knowledgeItems.alphabet', 'knowledgeItems.show'], 'borrowed' => false],
                ],
                'menu' => [
                    ['key' => 'wiki', 'label' => 'shell.sections.wiki', 'startsGroup' => false, 'featured' => false, 'sections' => ['wiki']],
                    ['key' => 'kelias', 'label' => 'shell.sections.kelias', 'startsGroup' => false, 'featured' => false, 'sections' => ['kelias']],
                    ['key' => 'mokymai', 'label' => 'shell.sections.mokymai', 'startsGroup' => false, 'featured' => false, 'sections' => ['mokymai']],
                    ['key' => 'rodykle', 'label' => 'shell.sections.rodykle', 'startsGroup' => false, 'featured' => false, 'sections' => ['rodykle']],
                ],
                'createActions' => [],
            ])
            ->and($payload['workspaces'][2]['createActions'])->toEqual([
                ['key' => 'new_reservation', 'label' => 'shell.actions.new_reservation.title', 'description' => 'shell.actions.new_reservation.description', 'entityType' => 'reservation', 'target' => ['kind' => 'route', 'routeName' => 'reservations.create']],
            ]);
    });

    test('a plain Student Representative sees no Sistema or Organizacija workspace', function (): void {
        $user = makeTenantUserWithRole(ResponsibilitySeeder::REPRESENTATION, $this->tenant);

        // Which meetings and institutions the rep gets is the scoped search key's job, not the catalog's.
        // The institution graph is a padalinys view; a rep reads only their own institutions.
        expect(catalogSummary($this->catalog, $user))->toEqual([
            'pradzia' => ['apzvalga', 'uzduotys', 'atsakomybes', 'veiklos_uzklausos', 'mano_uzklausos'],
            'wiki' => ['wiki', 'kelias', 'mokymai', 'rodykle'],
            'atstovavimas' => ['apzvalga', 'padaliniu_apzvalga', 'institucijos', 'posedziai', 'darbotvarkes_klausimai', 'dokumentai', 'problemos'],
            'rezervacijos' => ['apzvalga', 'rezervacijos', 'istekliai'],
        ]);
    });

    test('a Student Representative who is also a Communication Coordinator gains Organizacija and Svetainė', function (): void {
        $user = makeUser($this->tenant);
        $duty = $user->duties()->first();
        $duty->pivot->end_date = null;
        $duty->pivot->save();
        $duty->assignRole(ResponsibilitySeeder::REPRESENTATION);
        $duty->assignRole(ResponsibilitySeeder::UNIT_COMMUNICATION);

        expect(catalogSummary($this->catalog, $user))->toEqual([
            'pradzia' => ['apzvalga', 'uzduotys', 'atsakomybes', 'veiklos_uzklausos', 'mano_uzklausos'],
            'wiki' => ['wiki', 'kelias', 'mokymai', 'rodykle'],
            'atstovavimas' => ['apzvalga', 'padaliniu_apzvalga', 'statistika', 'institucijos', 'institucijos_grafas', 'posedziai', 'darbotvarkes_klausimai', 'dokumentai', 'problemos'],
            'rezervacijos' => ['apzvalga', 'rezervacijos', 'istekliai'],
            'svetaine' => ['apzvalga', 'puslapiai', 'naujienos', 'kalendorius', 'greitosios_nuorodos', 'baneriai', 'failai', 'dokumentai', 'studiju_rinkiniai', 'nariai', 'pareigybes', 'institucijos'],
            'organizacija' => ['apzvalga', 'nariai', 'pareigybes', 'pareigybiu_atnaujinimas', 'pareigybiu_laikotarpiai', 'institucijos', 'studiju_programos', 'formos', 'apklausos', 'apklausu_sablonai'],
        ]);
    });

    test('a resources administrator gets Rezervacijos management and nothing to administer elsewhere', function (): void {
        $user = makeTenantUserWithRole(ResponsibilitySeeder::RESERVATIONS, $this->tenant);

        expect(catalogSummary($this->catalog, $user))->toEqual([
            'pradzia' => ['apzvalga', 'uzduotys', 'atsakomybes', 'veiklos_uzklausos', 'mano_uzklausos'],
            'wiki' => ['wiki', 'kelias', 'mokymai', 'rodykle'],
            'atstovavimas' => ['apzvalga', 'padaliniu_apzvalga', 'institucijos', 'posedziai', 'darbotvarkes_klausimai', 'dokumentai', 'problemos'],
            'rezervacijos' => ['apzvalga', 'rezervacijos', 'istekliai', 'kategorijos'],
            'sistema' => ['apzvalga', 'tipai', 'kategorijos'],
        ]);
    });

    test('problem categories are managed only by those who edit problems in every padalinys', function (): void {
        $keysFor = fn (User $user): array => collect(collect($this->catalog->for($user)['workspaces'])->firstWhere('key', 'atstovavimas')['sections'] ?? [])->pluck('key')->all();

        expect($keysFor(makeTenantUserWithRole(ResponsibilitySeeder::REP_COORDINATION, $this->tenant)))->toContain('problemos')->not->toContain('problemu_kategorijos')
            ->and($keysFor(makeTenantUserWithRole(ResponsibilitySeeder::FULL_ADMIN, $this->tenant)))->toContain('problemu_kategorijos');
    });

    test('a super admin sees every workspace and every section', function (): void {
        $user = makeAdminUser($this->tenant);

        expect(catalogSummary($this->catalog, $user))->toEqual([
            'pradzia' => ['apzvalga', 'uzduotys', 'atsakomybes', 'veiklos_uzklausos', 'mano_uzklausos'],
            'wiki' => ['wiki', 'kelias', 'mokymai', 'rodykle', 'wiki_biblioteka', 'kelio_zingsniai'],
            'atstovavimas' => ['apzvalga', 'padaliniu_apzvalga', 'statistika', 'uzduociu_suvestine', 'institucijos', 'institucijos_grafas', 'posedziai', 'darbotvarkes_klausimai', 'dokumentai', 'problemos', 'problemu_kategorijos'],
            'rezervacijos' => ['apzvalga', 'rezervacijos', 'istekliai', 'kategorijos'],
            'svetaine' => ['apzvalga', 'puslapiai', 'naujienos', 'zymos', 'kalendorius', 'renginiu_tipai', 'navigacija', 'greitosios_nuorodos', 'baneriai', 'failai', 'dokumentai', 'studiju_rinkiniai', 'nariai', 'pareigybes', 'institucijos'],
            'organizacija' => ['apzvalga', 'nariai', 'pareigybes', 'pareigybiu_atnaujinimas', 'pareigybiu_laikotarpiai', 'institucijos', 'padaliniai', 'studiju_programos', 'formos', 'apklausos', 'apklausu_sablonai', 'konferencijos'],
            'sistema' => ['apzvalga', 'roles', 'leidimai', 'tipai', 'instituciju_tipai', 'pareigybiu_tipai', 'renginiu_tipai', 'zymos', 'kategorijos', 'problemu_kategorijos', 'nustatymai', 'pagalbos_uzklausos', 'sistemos_busena', 'laisku_eile', 'laisku_perziura'],
        ]);
    });

    test('permission matrix workspace order and resource placement follow the admin navigation catalog', function (): void {
        $this->tenant->update(['goals_enabled' => true]);
        $workspaces = $this->catalog->for(makeAdminUser($this->tenant))['workspaces'];
        $frontend = PermissionMatrixPresenter::toFrontend();

        expect(array_column($workspaces, 'key'))->toBe(AdminNavigationCatalog::WORKSPACE_KEYS)
            ->and($frontend['areas'])->toBe(array_column($workspaces, 'key'));

        $matrixRows = collect($frontend['resources'])->whereNotNull('model')->keyBy('model');
        $secondaryEntries = ['atstovavimas:task', 'svetaine:document', 'organizacija:institution'];

        foreach ($workspaces as $workspace) {
            $navModels = collect($workspace['sections'])
                ->reject(fn (array $section): bool => $section['borrowed'])
                ->pluck('entityType')
                ->filter()
                ->unique()
                ->reject(fn (string $model): bool => in_array("{$workspace['key']}:{$model}", $secondaryEntries, true))
                ->filter(fn (string $model): bool => $matrixRows->has($model))
                ->values()
                ->all();

            $matrixSubset = $matrixRows->where('area', $workspace['key'])
                ->only($navModels)
                ->keys()
                ->all();

            expect($matrixSubset)->toBe($navModels, "Workspace [{$workspace['key']}] matrix placement or order drifted from navigation");
        }
    });

    test('step management lives in Wiki, beside the article library', function (): void {
        $workspaces = collect($this->catalog->for(makeTenantUserWithPermissions(['learningSteps.create.padalinys', 'knowledgeItems.create.padalinys', 'duties.read.padalinys'], $this->tenant))['workspaces']);
        $wiki = $workspaces->firstWhere('key', 'wiki');

        expect(collect($wiki['sections'])->firstWhere('key', 'kelio_zingsniai'))->toEqual([
            'key' => 'kelio_zingsniai', 'label' => 'shell.sections.kelio_zingsniai', 'routeName' => 'learningSteps.index', 'routeParams' => [], 'entityType' => 'learning_step', 'description' => 'shell.section_descriptions.kelio_zingsniai', 'collectionActions' => [], 'matches' => ['learningSteps.index', 'learningSteps.create', 'learningSteps.edit'], 'borrowed' => false,
        ])
            ->and(collect($wiki['createActions'])->firstWhere('key', 'new_learning_step'))->toEqual([
                'key' => 'new_learning_step', 'label' => 'shell.actions.new_learning_step.title', 'description' => 'shell.actions.new_learning_step.description', 'entityType' => 'learning_step', 'target' => ['kind' => 'route', 'routeName' => 'learningSteps.create'],
            ])
            ->and(array_column($workspaces->firstWhere('key', 'organizacija')['sections'], 'key'))->not->toContain('kelio_zingsniai')
            ->and(array_column($workspaces->firstWhere('key', 'pradzia')['createActions'], 'key'))->toBe(['new_support_request']);

        $member = collect($this->catalog->for(makeUser($this->tenant))['workspaces'])->firstWhere('key', 'wiki');
        expect(array_column($member['sections'], 'key'))->not->toContain('kelio_zingsniai')
            ->and($member['createActions'])->toBe([]);
    });

    test('survey create actions are available to creators without survey read access', function (): void {
        $creator = makeUser($this->tenant);
        $role = Role::firstOrCreate(['name' => 'Survey creator', 'guard_name' => 'web']);
        $role->syncPermissions(['surveys.create.padalinys']);
        $creator->current_duties()->firstOrFail()->assignRole($role);

        $catalog = $this->catalog->for($creator);

        expect(collect($catalog['workspaces'])->firstWhere('key', 'organizacija'))->toBeNull()
            ->and(collect($catalog['commandActions'])->pluck('target.routeName', 'key')->all())->toMatchArray([
                'new_survey' => 'surveys.create',
                'new_survey_template' => 'surveyTemplates.create',
            ]);
    });

    test('every section but an overview carries a tile description', function (): void {
        $sections = collect($this->catalog->for(makeAdminUser($this->tenant))['workspaces'])->flatMap(fn (array $workspace) => $workspace['sections']);

        expect($sections->where('key', 'apzvalga')->pluck('description')->unique()->all())->toBe([null])
            ->and($sections->where('key', '!=', 'apzvalga')->reject(fn (array $section) => $section['description'] === "shell.section_descriptions.{$section['key']}")->pluck('key')->all())->toBeEmpty();

        foreach (['lt', 'en'] as $locale) {
            $unresolved = $sections->pluck('description')->filter()->reject(fn (string $key) => trans($key, [], $locale) !== $key)->values()->all();

            expect($unresolved)->toBeEmpty();
        }
    });

    test('a workspace overview never appears on its own', function (): void {
        // Organizacija and Sistema have no model gating their Apžvalga: it shows exactly when some
        // other section does, so a user with none of them gets neither the tab nor the workspace.
        $user = makeUser($this->tenant);

        expect($this->catalog->opensWorkspace($user, 'organizacija'))->toBeFalse()
            ->and($this->catalog->opensWorkspace($user, 'sistema'))->toBeFalse()
            ->and($this->catalog->opensWorkspace(makeAdminUser($this->tenant), 'sistema'))->toBeTrue();
    });

});

describe('menu', function (): void {
    /** @return Collection<string, Collection<int, array<string, mixed>>> workspace key => menu entries */
    function catalogMenus(AdminNavigationCatalog $catalog, User $user): Collection
    {
        return collect($catalog->for($user)['workspaces'])->mapWithKeys(fn (array $workspace) => [$workspace['key'] => collect($workspace['menu'])]);
    }

    test('every page is in exactly one entry, in the order of the page list', function (string $persona): void {
        $this->tenant->update(['goals_enabled' => true]);
        $user = $persona === 'superAdmin' ? makeAdminUser($this->tenant) : makeTenantUserWithRole($persona, $this->tenant);

        foreach ($this->catalog->for($user)['workspaces'] as $workspace) {
            expect(collect($workspace['menu'])->flatMap(fn (array $entry) => $entry['sections'])->all())
                ->toBe(array_column($workspace['sections'], 'key'), "Workspace [{$workspace['key']}] has a page outside its menu")
                ->and($workspace['menu'][0]['startsGroup'])->toBeFalse();
        }
    })->with(['superAdmin', ResponsibilitySeeder::UNIT_COMMUNICATION, ResponsibilitySeeder::RESERVATIONS, ResponsibilitySeeder::REPRESENTATION]);

    test('the registration forms sit under Nariai', function (): void {
        $settings = app(FormSettings::class);
        $settings->member_registration_form_id = Form::factory()->for($this->tenant)->create()->id;
        $settings->save();

        $nariai = catalogMenus($this->catalog, makeAdminUser($this->tenant))['organizacija']->firstWhere('key', 'nariai');

        expect($nariai['sections'])->toBe(['nariai', 'registracija_nariai']);
    });

    test('no workspace asks for a long list', function (): void {
        $this->tenant->update(['goals_enabled' => true]);

        expect(catalogMenus($this->catalog, makeAdminUser($this->tenant))->map->count()->all())->toEqual([
            'pradzia' => 4, 'atstovavimas' => 7, 'rezervacijos' => 3, 'svetaine' => 10, 'organizacija' => 9, 'sistema' => 6, 'wiki' => 5,
        ]);
    });

    test('an entry left with one page is named after that page', function (): void {
        $member = catalogMenus($this->catalog, makeUser($this->tenant))['atstovavimas'];
        $admin = catalogMenus($this->catalog, makeAdminUser($this->tenant))['atstovavimas'];

        expect($member[1])->toBe(['key' => 'padaliniu_apzvalga', 'label' => 'shell.sections.padaliniu_apzvalga', 'startsGroup' => false, 'featured' => true, 'sections' => ['padaliniu_apzvalga']])
            ->and($admin[1]['label'])->toBe('shell.menu.stebesena');
    });

    test('only the featured entries in each workspace are emphasised', function (): void {
        $menus = catalogMenus($this->catalog, makeAdminUser($this->tenant));

        expect($menus->map(fn (Collection $entries) => $entries->where('featured', true)->pluck('key')->all())->all())->toEqual([
            'pradzia' => [],
            'atstovavimas' => ['apzvalga', 'stebesena'],
            'rezervacijos' => ['apzvalga', 'rezervacijos'],
            'svetaine' => ['puslapiai', 'naujienos', 'kalendorius'],
            'organizacija' => ['nariai', 'pareigybes', 'institucijos'],
            'sistema' => [],
            'wiki' => [],
        ]);
    });

    test('Organizacija lists Institucijos only for those who look after a padalinys', function (): void {
        expect(catalogMenus($this->catalog, makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->tenant))['organizacija']->pluck('key')->all())->toContain('institucijos')
            ->and(catalogMenus($this->catalog, makeTenantUserWithRole(ResponsibilitySeeder::REPRESENTATION, $this->tenant)))->not->toHaveKey('organizacija');
    });

    test('a borrowed page never opens a workspace by itself', function (): void {
        $user = makeTenantUserWithPermissions(['users.read.padalinys'], $this->tenant);
        $workspaces = collect($this->catalog->for($user)['workspaces']);

        expect($user->can('viewAny', User::class))->toBeTrue()
            ->and($workspaces->pluck('key'))->toContain('organizacija')->not->toContain('svetaine');
    });

    test('Svetainė and Sistema list the pages they borrow for those who may open them', function (): void {
        $menus = catalogMenus($this->catalog, makeAdminUser($this->tenant));

        expect($menus['svetaine']->pluck('key')->all())->toContain('nariai', 'pareigybes', 'institucijos')
            ->and($menus['sistema']->firstWhere('key', 'tipai')['sections'])
            ->toBe(['tipai', 'instituciju_tipai', 'pareigybiu_tipai', 'renginiu_tipai', 'zymos', 'kategorijos', 'problemu_kategorijos']);
    });

    test('one name never means two different pages', function (string $locale): void {
        $this->tenant->update(['goals_enabled' => true]);
        $workspaces = collect($this->catalog->for(makeAdminUser($this->tenant))['workspaces']);

        $clashes = $workspaces
            ->flatMap(fn (array $workspace) => collect($workspace['menu'])->map(fn (array $entry): array => [
                'name' => trans($entry['label'], [], $locale),
                'route' => collect($workspace['sections'])->firstWhere('key', $entry['sections'][0])['routeName'],
            ]))
            ->reject(fn (array $entry): bool => $entry['name'] === trans('shell.sections.apzvalga', [], $locale))
            ->groupBy('name')
            ->filter(fn (Collection $entries): bool => $entries->pluck('route')->unique()->count() > 1)
            ->keys()
            ->all();

        expect($clashes)->toBeEmpty();
    })->with(['lt', 'en']);
});

describe('route-coverage guard', function (): void {
    test('every admin index or landing route is in the catalog or excluded', function (): void {
        // Route coverage includes the pilot section when a tenant participates.
        $this->tenant->update(['goals_enabled' => true]);

        $indexRouteNames = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => in_array('GET', $route->methods(), true))
            ->filter(fn ($route) => str_starts_with($route->uri(), 'mano'))
            ->map(fn ($route) => $route->getName())
            ->filter()
            ->filter(fn (string $name) => str_ends_with($name, '.index') || in_array($name, SECTION_LANDING_ROUTES, true))
            ->unique()
            ->values();

        $catalogRouteNames = collect(catalogVisitableSections($this->catalog, makeAdminUser($this->tenant)))
            ->pluck('routeName')
            ->unique();

        $missing = $indexRouteNames
            ->reject(fn (string $name) => $catalogRouteNames->contains($name))
            ->reject(fn (string $name) => array_key_exists($name, EXCLUDED_FROM_CATALOG))
            ->values()
            ->all();

        expect($missing)->toBeEmpty();
    });

    test('every catalog route name is a real route', function (): void {
        $realNames = collect(Route::getRoutes()->getRoutes())
            ->map(fn ($route) => $route->getName())
            ->filter()
            ->unique();

        $catalogRouteNames = collect(catalogVisitableSections($this->catalog, makeAdminUser($this->tenant)))
            ->pluck('routeName')
            ->unique();

        $unknown = $catalogRouteNames->diff($realNames)->values()->all();

        expect($unknown)->toBeEmpty();
    });
});

describe('route resolution', function (): void {
    test('learning and Wiki pages are claimed by exactly one section', function (string $routeName, string $workspace, string $section): void {
        $workspaces = $this->catalog->for(makeAdminUser($this->tenant))['workspaces'];

        expect(catalogCandidates($workspaces, $routeName))->toBe([['workspace' => $workspace, 'section' => $section]]);
    })->with([
        'learning path' => ['learningPath.show', 'wiki', 'kelias'],
        'training record' => ['trainings.show', 'wiki', 'mokymai'],
        'step record' => ['learningSteps.show', 'wiki', 'kelias'],
        'step library' => ['learningSteps.index', 'wiki', 'kelio_zingsniai'],
        'step creation' => ['learningSteps.create', 'wiki', 'kelio_zingsniai'],
        'step editor' => ['learningSteps.edit', 'wiki', 'kelio_zingsniai'],
        'Wiki home' => ['knowledgeBase.show', 'wiki', 'wiki'],
        'section page' => ['knowledgeSections.show', 'wiki', 'wiki'],
        'article index' => ['knowledgeItems.alphabet', 'wiki', 'rodykle'],
        'article record' => ['knowledgeItems.show', 'wiki', 'rodykle'],
        'article library' => ['knowledgeItems.index', 'wiki', 'wiki_biblioteka'],
        'article creation' => ['knowledgeItems.create', 'wiki', 'wiki_biblioteka'],
        'article editor' => ['knowledgeItems.edit', 'wiki', 'wiki_biblioteka'],
    ]);

    test('every admin route belongs to a workspace or is deliberately workspace-less', function (): void {
        $this->tenant->update(['goals_enabled' => true]);

        $workspaces = $this->catalog->for(makeAdminUser($this->tenant))['workspaces'];

        $unresolved = adminGetRouteNames()
            ->reject(fn (string $name) => in_array($name, WORKSPACELESS_ROUTES, true))
            ->filter(fn (string $name) => catalogCandidates($workspaces, $name) === [])
            ->values()
            ->all();

        expect($unresolved)->toBeEmpty();
    });

    test('no admin route resolves into two workspaces', function (): void {
        $workspaces = $this->catalog->for(makeAdminUser($this->tenant))['workspaces'];

        // Listed in ViSAK (everyone) and Svetainė or Organizacija (managers); the shell keeps the active workspace.
        $sharedRoutes = ['documents.*', 'institutions.*'];
        $workspaces = array_map(fn (array $workspace): array => [
            ...$workspace,
            'sections' => array_filter($workspace['sections'], fn (array $section): bool => ! $section['borrowed']),
        ], $workspaces);

        $ambiguous = adminGetRouteNames()
            ->reject(fn (string $name) => Str::is($sharedRoutes, $name))
            ->filter(fn (string $name) => collect(catalogCandidates($workspaces, $name))->pluck('workspace')->unique()->count() > 1)
            ->values()
            ->all();

        expect($ambiguous)->toBeEmpty();
    });

    test('record pages resolve to the section they belong to', function (string $routeName, string $workspace, string $section): void {
        $workspaces = $this->catalog->for(makeAdminUser($this->tenant))['workspaces'];

        expect(catalogCandidates($workspaces, $routeName)[0] ?? null)->toBe(['workspace' => $workspace, 'section' => $section]);
    })->with([
        'meeting record' => ['meetings.show', 'atstovavimas', 'posedziai'],
        'agenda item editor' => ['agendaItems.edit', 'atstovavimas', 'darbotvarkes_klausimai'],
        'institution form' => ['institutions.edit', 'atstovavimas', 'institucijos'],
        'reservation record' => ['reservations.show', 'rezervacijos', 'rezervacijos'],
        'reservation resource' => ['reservationResources.show', 'rezervacijos', 'rezervacijos'],
        'news editor' => ['news.edit', 'svetaine', 'naujienos'],
        'survey record' => ['surveys.show', 'organizacija', 'apklausos'],
        'survey template' => ['surveyTemplates.show', 'organizacija', 'apklausu_sablonai'],
        'duty record' => ['duties.show', 'organizacija', 'pareigybes'],
        'occupancy edit' => ['dutiables.edit', 'organizacija', 'pareigybes'],
        'the duty wizard beats the duties wildcard' => ['duties.updateUsersWizard', 'organizacija', 'pareigybiu_atnaujinimas'],
        'a settings page' => ['settings.site.edit', 'sistema', 'nustatymai'],
        'key expiry settings' => ['settings.keys.edit', 'sistema', 'nustatymai'],
        'my support requests list' => ['mySupportRequests.index', 'pradzia', 'mano_uzklausos'],
        'new support request form' => ['mySupportRequests.create', 'pradzia', 'mano_uzklausos'],
        'support request record' => ['supportRequests.show', 'sistema', 'pagalbos_uzklausos'],
    ]);
});

describe('access parity', function (): void {
    /**
     * "Hidden, never disabled" only holds if a catalog gate never disagrees with the route's
     * own authorization — otherwise a section shows up and then 403s the moment it is opened.
     */
    test('every section a persona sees actually opens for them', function (string $factory): void {
        /** @var User $user */
        $user = match ($factory) {
            'plain' => makeUser($this->tenant),
            'rep' => makeTenantUserWithRole(ResponsibilitySeeder::REPRESENTATION, $this->tenant),
            'resources' => makeTenantUserWithRole(ResponsibilitySeeder::RESERVATIONS, $this->tenant),
            'superAdmin' => makeAdminUser($this->tenant),
        };

        foreach (catalogVisitableSections($this->catalog, $user) as $section) {
            $response = asUser($user)->get(route($section['routeName'], $section['routeParams']));

            expect($response->status())
                ->not->toBe(403, "{$section['routeName']} 403'd for persona [{$factory}] despite being catalog-visible");
        }
    })->with(['plain', 'rep', 'resources', 'superAdmin']);
});

describe('caching', function (): void {
    test('a previously cached Atstovai tab is discarded and its route can still redirect', function (): void {
        $user = makeAdminUser($this->tenant);
        $catalog = $this->catalog->for($user);
        $navigation = Cache::get(AdminNavigationCatalog::CACHE_PREFIX.$user->id);
        $navigation['payload']['workspaces'][0]['sections'][] = ['routeName' => 'representatives.index'];
        Cache::put('admin-navigation-v21-'.$user->id, $navigation, 1800);
        Cache::forget(AdminNavigationCatalog::CACHE_PREFIX.$user->id);

        expect($this->catalog->for($user))->toBe($catalog);
        asUser($user)->get(route('representatives.index'))
            ->assertRedirect(route('dashboard.atstovavimas.padaliniai'))
            ->assertStatus(301);
    });

    test('the resolved catalog is served from cache on a second call', function (): void {
        $user = makeUser($this->tenant);

        $this->catalog->for($user);

        $key = AdminNavigationCatalog::CACHE_PREFIX.$user->id;
        $cached = Cache::get($key);
        $cached['payload'] = ['workspaces' => ['sentinel']];
        Cache::put($key, $cached, 1800);

        expect($this->catalog->for($user))->toBe(['workspaces' => ['sentinel']]);
    });

    test('forgetCachedMaps invalidates the cached catalog', function (): void {
        $user = makeUser($this->tenant);
        $duty = $user->duties()->first();
        $duty->pivot->end_date = null;
        $duty->pivot->save();

        expect(catalogSummary($this->catalog, $user))->not->toHaveKey('organizacija');

        $duty->assignRole(ResponsibilitySeeder::UNIT_COMMUNICATION);

        // Assigning a role straight to a duty (the test fixture's shortcut, not a flow the app
        // itself exposes) invalidates neither cache on its own: `PermissionMapBuilder`'s own
        // maps via `forgetCachedMaps()`, and separately `ModelAuthorizer`'s persisted
        // `auth:duties:{id}` cache (see `.ai/rules/services.md`) via `resetCache()` — the same
        // pair `HandleDutiableChange` calls together for the flow the app does expose.
        PermissionMapBuilder::forgetCachedMaps($user->id);
        app(ModelAuthorizer::class)->resetCache($user->id);

        expect(catalogSummary($this->catalog, $user->fresh()))->toHaveKey('organizacija');
    });
});
