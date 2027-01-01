<?php

namespace App\Services\AdminNavigation;

use App\Models\Banner;
use App\Models\Calendar;
use App\Models\Document;
use App\Models\Duty;
use App\Models\DutyType;
use App\Models\EventType;
use App\Models\Form;
use App\Models\Goal;
use App\Models\Institution;
use App\Models\InstitutionCheckIn;
use App\Models\InstitutionType;
use App\Models\KnowledgeItem;
use App\Models\LearningStep;
use App\Models\MailingList;
use App\Models\Meeting;
use App\Models\Navigation;
use App\Models\News;
use App\Models\Page;
use App\Models\Permission;
use App\Models\Problem;
use App\Models\ProblemCategory;
use App\Models\QuickLink;
use App\Models\Reservation;
use App\Models\Resource;
use App\Models\ResourceCategory;
use App\Models\Role;
use App\Models\StudyProgram;
use App\Models\StudySet;
use App\Models\SupportRequest;
use App\Models\Survey;
use App\Models\SurveyTemplate;
use App\Models\Tag;
use App\Models\Task;
use App\Models\Tenant;
use App\Models\Training;
use App\Models\User;
use App\Settings\AtstovavimasSettings;
use App\Settings\FormSettings;
use App\Support\AuthorityCacheExpiry;
use App\Support\Experiments\GoalsExperiment;
use Illuminate\Support\Facades\Cache;

/**
 * The single, server-side definition of "which admin pages does this user get".
 *
 * The one place a new admin destination is registered; the shell, palette, + Sukurti and Visi
 * skyriai read `for(User): array` instead of repeating the gate (.ai/rules/shell.md).
 */
class AdminNavigationCatalog
{
    /** Bump the suffix when the payload shape or a gate changes, so a deploy never serves the old menu from cache. */
    public const string CACHE_PREFIX = 'admin-navigation-v31-';

    /** Canonical workspace order shared by the shell and the permission matrix editor. */
    public const array WORKSPACE_KEYS = ['pradzia', 'atstovavimas', 'rezervacijos', 'svetaine', 'organizacija', 'sistema', 'wiki'];

    private const array FEATURED_MENU_ENTRIES = [
        'atstovavimas' => ['apzvalga', 'stebesena'],
        'rezervacijos' => ['apzvalga', 'rezervacijos'],
        'svetaine' => ['puslapiai', 'naujienos', 'kalendorius'],
        'organizacija' => ['nariai', 'pareigybes', 'institucijos'],
    ];

    private const int CACHE_TTL = 1800;

    /**
     * The resolved, cached payload for the Inertia prop: only the workspaces, sections and
     * create actions this user may actually see, in the order they should render.
     *
     * @return array{workspaces: list<array<string, mixed>>, commandActions: list<array<string, mixed>>}
     */
    public function for(User $user): array
    {
        $key = self::CACHE_PREFIX.$user->id;
        $tenantIds = GoalsExperiment::enabledTenantIds();
        $cached = Cache::get($key);

        if (is_array($cached) && ($cached['goalsTenantIds'] ?? null) === $tenantIds) {
            return $cached['payload'];
        }

        $payload = $this->resolve($user);
        Cache::put($key, ['goalsTenantIds' => $tenantIds, 'payload' => $payload], AuthorityCacheExpiry::for($user, self::CACHE_TTL));

        return $payload;
    }

    /**
     * Whether the user has any section of a workspace. An overview controller asks this instead of
     * re-deriving the gate, so the page and its tab can never disagree.
     */
    public function opensWorkspace(User $user, string $workspaceKey): bool
    {
        return collect($this->for($user)['workspaces'])->contains(fn (array $workspace): bool => $workspace['key'] === $workspaceKey);
    }

    /**
     * @return array{workspaces: list<array<string, mixed>>, commandActions: list<array<string, mixed>>}
     */
    private function resolve(User $user): array
    {
        $workspaces = [];
        $commandActions = [];

        foreach ([
            $this->pradziaWorkspace(),
            $this->atstovavimasWorkspace(),
            $this->rezervacijosWorkspace(),
            $this->svetaineWorkspace(),
            $this->organizacijaWorkspace($user),
            $this->sistemaWorkspace(),
            $this->wikiWorkspace(),
        ] as $workspace) {
            $shortcuts = [];

            foreach ($workspace->createActions as $action) {
                if (! $action->visibility->allows($user)) {
                    continue;
                }

                $entry = $action->toArray();
                $commandActions[] = [
                    ...$entry,
                    'workspaceKey' => $workspace->key,
                    'workspaceLabel' => $workspace->labelKey,
                    'createsRecord' => $action->createsRecord,
                ];

                if (! $action->paletteOnly) {
                    $shortcuts[] = $entry;
                }
            }

            $resolved = $this->resolveWorkspace($workspace, $user, $shortcuts);

            if ($resolved !== null) {
                $workspaces[] = $resolved;
            }
        }

        return ['workspaces' => $workspaces, 'commandActions' => $commandActions];
    }

    /**
     * @return array<string, mixed>|null null when the user may see none of its sections — a
     *                                   workspace with zero visible sections does not render.
     */
    private function resolveWorkspace(Workspace $workspace, User $user, array $shortcuts): ?array
    {
        $opens = collect($workspace->sections)
            ->contains(fn (Section $section): bool => ! $section->borrowed && $section->visibility->allows($user));

        if (! $opens) {
            return null;
        }

        $sections = $this->visibleSections($workspace->sections, $user);

        $order = array_flip($this->menuSectionKeys($workspace));
        $resolvedSections = collect($this->withOverview($workspace, $sections))
            ->sortBy(fn (array $section): int => $order[$section['key']] ?? PHP_INT_MAX)
            ->values()
            ->all();

        return [
            'key' => $workspace->key,
            'label' => $workspace->labelKey,
            'description' => $workspace->descriptionKey,
            'experimental' => $workspace->experimental,
            'sections' => $resolvedSections,
            'menu' => $this->menu($workspace, $resolvedSections),
            'createActions' => $shortcuts,
        ];
    }

    /** @return list<string> */
    private function menuSectionKeys(Workspace $workspace): array
    {
        return collect($workspace->menu)
            ->flatten(1)
            ->flatMap(fn (string|MenuItem $entry): array => $entry instanceof MenuItem ? $entry->sectionKeys : [$entry])
            ->all();
    }

    /**
     * Entries with nothing visible drop out, and one left with a single page is named after that page.
     *
     * @param  list<array<string, mixed>>  $sections  the visible ones
     * @return list<array{key: string, label: string, startsGroup: bool, featured: bool, sections: list<string>}>
     */
    private function menu(Workspace $workspace, array $sections): array
    {
        $labels = array_column($sections, 'label', 'key');
        $items = [];
        $featured = self::FEATURED_MENU_ENTRIES[$workspace->key] ?? [];

        foreach ($workspace->menu as $group) {
            $startsGroup = $items !== [];

            foreach ($group as $entry) {
                $keys = array_values(array_filter(
                    $entry instanceof MenuItem ? $entry->sectionKeys : [$entry],
                    fn (string $key): bool => isset($labels[$key]),
                ));

                if ($keys === []) {
                    continue;
                }

                $isPage = ! $entry instanceof MenuItem || count($keys) === 1;
                $items[] = [
                    'key' => $isPage ? $keys[0] : $entry->key,
                    'label' => $isPage ? $labels[$keys[0]] : $entry->labelKey,
                    'startsGroup' => $startsGroup,
                    'featured' => in_array($entry instanceof MenuItem ? $entry->key : $entry, $featured, true),
                    'sections' => $keys,
                ];
                $startsGroup = false;
            }
        }

        return $items;
    }

    /**
     * @param  list<array<string, mixed>>  $sections  already filtered to what the user may see; never empty here
     * @return list<array<string, mixed>>
     */
    private function withOverview(Workspace $workspace, array $sections): array
    {
        return $workspace->overview === null
            ? $sections
            : [$workspace->overview->toArray(), ...$sections];
    }

    /**
     * @param  list<Section>  $sections
     * @return list<array<string, mixed>>
     */
    private function visibleSections(array $sections, User $user): array
    {
        return collect($sections)
            ->filter(fn (Section $section) => $section->visibility->allows($user))
            ->map(function (Section $section) use ($user): array {
                $data = $section->toArray();
                $data['collectionActions'] = collect($section->collectionActions)
                    ->filter(fn (CollectionAction $action) => $action->visibility->allows($user))
                    ->map(fn (CollectionAction $action) => $action->toArray())
                    ->values()
                    ->all();

                return $data;
            })
            ->values()
            ->all();
    }

    private function pradziaWorkspace(): Workspace
    {
        return new Workspace(
            key: 'pradzia',
            labelKey: 'shell.workspaces.pradzia.title',
            descriptionKey: 'shell.workspaces.pradzia.description',
            menu: [
                ['apzvalga', 'uzduotys'],
                [
                    'atsakomybes',
                    new MenuItem('uzklausos', 'shell.menu.uzklausos', ['veiklos_uzklausos', 'mano_uzklausos']),
                ],
            ],
            sections: [
                new Section('apzvalga', 'shell.sections.apzvalga', 'dashboard', [], null, Visibility::always()),
                new Section('uzduotys', 'shell.sections.uzduotys', 'tasks.index', [], 'task', Visibility::always(), matches: ['tasks.index'], descriptionKey: 'shell.section_descriptions.uzduotys'),
                new Section('atsakomybes', 'shell.sections.atsakomybes', 'profile.roles', [], null, Visibility::always(), descriptionKey: 'shell.section_descriptions.atsakomybes'),
                new Section('veiklos_uzklausos', 'shell.sections.veiklos_uzklausos', 'profile.activityRequests', [], null, Visibility::always(), descriptionKey: 'shell.section_descriptions.veiklos_uzklausos'),
                new Section('mano_uzklausos', 'shell.sections.mano_uzklausos', 'mySupportRequests.index', [], null, Visibility::always(), matches: ['mySupportRequests.*'], descriptionKey: 'shell.section_descriptions.mano_uzklausos'),
            ],
            createActions: [
                CreateAction::route('new_support_request', 'shell.actions.new_support_request.title', 'shell.actions.new_support_request.description', null, 'mySupportRequests.create', Visibility::can('create', SupportRequest::class)),
            ],
        );
    }

    private function wikiWorkspace(): Workspace
    {
        return new Workspace(
            key: 'wiki',
            labelKey: 'shell.workspaces.wiki.title',
            descriptionKey: 'shell.workspaces.wiki.description',
            experimental: true,
            menu: [
                [
                    'wiki',
                    'kelias',
                    'mokymai',
                    'rodykle',
                ],
                [
                    new MenuItem('turinio_tvarkymas', 'shell.menu.turinio_tvarkymas', ['wiki_biblioteka', 'kelio_zingsniai']),
                ],
            ],
            sections: [
                new Section('wiki', 'shell.sections.wiki', 'knowledgeBase.show', [], null, Visibility::always(), matches: ['knowledgeBase.show', 'knowledgeSections.show'], descriptionKey: 'shell.section_descriptions.wiki'),
                new Section('kelias', 'shell.sections.kelias', 'learningPath.show', [], null, Visibility::always(), matches: ['learningPath.*', 'learningSteps.show'], descriptionKey: 'shell.section_descriptions.kelias'),
                new Section('mokymai', 'shell.sections.mokymai', 'trainings.index', [], null, Visibility::can('viewAny', Training::class), matches: ['trainings.*'], descriptionKey: 'shell.section_descriptions.mokymai'),
                new Section('rodykle', 'shell.sections.rodykle', 'knowledgeItems.alphabet', [], null, Visibility::always(), matches: ['knowledgeItems.alphabet', 'knowledgeItems.show'], descriptionKey: 'shell.section_descriptions.rodykle'),
                new Section('wiki_biblioteka', 'shell.sections.wiki_biblioteka', 'knowledgeItems.index', [], 'knowledge_item', Visibility::can('manage', KnowledgeItem::class), matches: ['knowledgeItems.index', 'knowledgeItems.create', 'knowledgeItems.edit'], descriptionKey: 'shell.section_descriptions.wiki_biblioteka'),
                new Section('kelio_zingsniai', 'shell.sections.kelio_zingsniai', 'learningSteps.index', [], 'learning_step', Visibility::can('manage', LearningStep::class), matches: ['learningSteps.index', 'learningSteps.create', 'learningSteps.edit'], descriptionKey: 'shell.section_descriptions.kelio_zingsniai'),
            ],
            createActions: [
                CreateAction::route('new_knowledge_item', 'shell.actions.new_knowledge_item.title', 'shell.actions.new_knowledge_item.description', 'knowledge_item', 'knowledgeItems.create', Visibility::can('create', KnowledgeItem::class)),
                CreateAction::route('new_training', 'shell.actions.new_training.title', 'shell.actions.new_training.description', null, 'trainings.index', Visibility::can('create', Training::class), routeParams: ['create' => '1']),
                CreateAction::route('new_learning_step', 'shell.actions.new_learning_step.title', 'shell.actions.new_learning_step.description', 'learning_step', 'learningSteps.create', Visibility::can('create', LearningStep::class)),
            ],
        );
    }

    private function atstovavimasWorkspace(): Workspace
    {
        return new Workspace(
            key: 'atstovavimas',
            labelKey: 'shell.workspaces.atstovavimas.title',
            descriptionKey: 'shell.workspaces.atstovavimas.description',
            menu: [
                [
                    'apzvalga',
                    new MenuItem('stebesena', 'shell.menu.stebesena', ['padaliniu_apzvalga', 'statistika', 'uzduociu_suvestine']),
                ],
                [
                    new MenuItem('institucijos', 'shell.sections.institucijos', ['institucijos', 'institucijos_grafas']),
                    new MenuItem('posedziai', 'shell.sections.posedziai', ['posedziai', 'darbotvarkes_klausimai']),
                    'dokumentai',
                ],
                [
                    new MenuItem('problemos', 'shell.sections.problemos', ['problemos', 'problemu_kategorijos']),
                    'tikslai',
                ],
            ],
            sections: [
                new Section('apzvalga', 'shell.sections.apzvalga', 'dashboard.atstovavimas', [], null, Visibility::can('viewAny', Meeting::class)),
                new Section('padaliniu_apzvalga', 'shell.sections.padaliniu_apzvalga', 'dashboard.atstovavimas.padaliniai', [], null, Visibility::can('viewAny', Meeting::class), matches: ['dashboard.atstovavimas.padaliniai'], descriptionKey: 'shell.section_descriptions.padaliniu_apzvalga'),
                new Section('statistika', 'shell.sections.statistika', 'dashboard.atstovavimas.statistika', [], null, Visibility::callback(fn (User $user): bool => app(AtstovavimasSettings::class)->getVisibleTenantIds($user)->isNotEmpty()), descriptionKey: 'shell.section_descriptions.statistika'),
                new Section('uzduociu_suvestine', 'shell.sections.uzduociu_suvestine', 'tasks.summary', [], 'task', Visibility::can('viewAny', Task::class), descriptionKey: 'shell.section_descriptions.uzduociu_suvestine'),
                new Section('institucijos', 'shell.sections.institucijos', 'institutions.index', [], 'institution', Visibility::can('viewAny', Institution::class), [CollectionAction::merge(Visibility::can('merge', Institution::class))], descriptionKey: 'shell.section_descriptions.institucijos'),
                new Section('posedziai', 'shell.sections.posedziai', 'meetings.index', [], 'meeting', Visibility::can('viewAny', Meeting::class), descriptionKey: 'shell.section_descriptions.posedziai'),
                new Section('darbotvarkes_klausimai', 'shell.sections.darbotvarkes_klausimai', 'agendaItems.index', [], 'agenda_item', Visibility::can('viewAny', Meeting::class), matches: ['agendaItems.*'], descriptionKey: 'shell.section_descriptions.darbotvarkes_klausimai'),
                // Also in Svetainė for its managers; the shell keeps whichever workspace is active.
                new Section('dokumentai', 'shell.sections.dokumentai', 'documents.index', [], 'document', Visibility::can('viewAny', Document::class), descriptionKey: 'shell.section_descriptions.dokumentai'),
                new Section('problemos', 'shell.sections.problemos', 'problems.index', [], 'problem', Visibility::can('viewAny', Problem::class), descriptionKey: 'shell.section_descriptions.problemos'),
                new Section('tikslai', 'shell.sections.tikslai', 'goals.index', [], 'goal', Visibility::can('viewAny', Goal::class), descriptionKey: 'shell.section_descriptions.tikslai'),
                // The whole organisation's graph: not widened with the `.own` index (InstitutionPolicy::viewAny).
                new Section('institucijos_grafas', 'shell.sections.institucijos_grafas', 'institutionGraph', [], 'institution', Visibility::permission('institutions.read.padalinys'), descriptionKey: 'shell.section_descriptions.institucijos_grafas'),
                // Every member browses problems; only those who edit them everywhere manage the shared taxonomy.
                $this->problemCategoriesSection(),
            ],
            createActions: [
                CreateAction::route('new_institution', 'shell.actions.new_institution.title', null, 'institution', 'institutions.create', Visibility::can('create', Institution::class), paletteOnly: true),
                CreateAction::route('new_problem_category', 'shell.actions.new_problem_category.title', null, null, 'problemCategories.index', Visibility::callback(fn (User $user): bool => $user->can('viewAny', ProblemCategory::class) && $user->can('create', ProblemCategory::class)), paletteOnly: true, routeParams: ['create' => '1']),
                CreateAction::screen('new_meeting', 'shell.actions.new_meeting.title', 'shell.actions.new_meeting.description', 'meeting', 'meeting.institution', Visibility::can('create', Meeting::class)),
                CreateAction::screen('no_meeting', 'shell.actions.no_meeting.title', 'shell.actions.no_meeting.description', 'meeting', 'checkin.institution', Visibility::can('create', Meeting::class), createsRecord: false),
                CreateAction::screen('complete_meeting', 'shell.actions.complete_meeting.title', 'shell.actions.complete_meeting.description', 'meeting', 'meeting.pick', Visibility::can('create', Meeting::class), createsRecord: false),
                CreateAction::screen('ask_activity', 'shell.actions.ask_activity.title', 'shell.actions.ask_activity.description', 'institution', 'activity.campaign', Visibility::can('viewAny', InstitutionCheckIn::class), createsRecord: false),
                CreateAction::route('new_problem', 'shell.actions.new_problem.title', 'shell.actions.new_problem.description', 'problem', 'problems.create', Visibility::can('create', Problem::class)),
                CreateAction::route('new_goal', 'shell.actions.new_goal.title', 'shell.actions.new_goal.description', 'goal', 'goals.create', Visibility::can('create', Goal::class)),
            ],
        );
    }

    private function rezervacijosWorkspace(): Workspace
    {
        return new Workspace(
            key: 'rezervacijos',
            labelKey: 'shell.workspaces.rezervacijos.title',
            descriptionKey: 'shell.workspaces.rezervacijos.description',
            menu: [
                ['apzvalga'],
                [
                    'rezervacijos',
                    new MenuItem('istekliai', 'shell.sections.istekliai', ['istekliai', 'kategorijos']),
                ],
            ],
            sections: [
                new Section('apzvalga', 'shell.sections.apzvalga', 'dashboard.reservations', [], null, Visibility::always()),
                new Section('rezervacijos', 'shell.sections.rezervacijos', 'reservations.index', [], 'reservation', Visibility::can('viewList', Reservation::class), [CollectionAction::merge(Visibility::can('viewList', Reservation::class))], matches: ['reservations.*', 'reservationResources.*'], descriptionKey: 'shell.section_descriptions.rezervacijos'),
                new Section('istekliai', 'shell.sections.istekliai', 'resources.index', [], 'resource', Visibility::can('viewAny', Resource::class), descriptionKey: 'shell.section_descriptions.istekliai'),
                // ResourceCategory carries no permissions of its own — its policy delegates to
                // the `resources.*` ability (ResourceCategoryPolicy docblock), so there is no
                // `resource_category` ModelEnum case and no icon-registry entry for it.
                $this->resourceCategoriesSection(),
            ],
            createActions: [
                CreateAction::route('new_resource', 'shell.actions.new_resource.title', null, 'resource', 'resources.create', Visibility::can('create', Resource::class), paletteOnly: true),
                CreateAction::route('new_resource_category', 'shell.actions.new_resource_category.title', null, null, 'resourceCategories.index', Visibility::callback(fn (User $user): bool => $user->can('viewAny', ResourceCategory::class) && $user->can('create', ResourceCategory::class)), paletteOnly: true, routeParams: ['create' => '1']),
                CreateAction::route('new_reservation', 'shell.actions.new_reservation.title', 'shell.actions.new_reservation.description', 'reservation', 'reservations.create', Visibility::can('create', Reservation::class)),
            ],
        );
    }

    private function svetaineWorkspace(): Workspace
    {
        return new Workspace(
            key: 'svetaine',
            labelKey: 'shell.workspaces.svetaine.title',
            descriptionKey: 'shell.workspaces.svetaine.description',
            menu: [
                ['apzvalga'],
                [
                    'puslapiai',
                    new MenuItem('naujienos', 'shell.sections.naujienos', ['naujienos', 'zymos']),
                    new MenuItem('kalendorius', 'shell.sections.kalendorius', ['kalendorius', 'renginiu_tipai']),
                ],
                [
                    new MenuItem('meniu_ir_nuorodos', 'shell.menu.meniu_ir_nuorodos', ['navigacija', 'greitosios_nuorodos', 'baneriai']),
                    new MenuItem('failai_ir_dokumentai', 'shell.menu.failai_ir_dokumentai', ['failai', 'dokumentai']),
                    'studiju_rinkiniai',
                ],
                ['nariai', 'pareigybes', 'institucijos'],
            ],
            sections: [
                new Section('apzvalga', 'shell.sections.apzvalga', 'dashboard.svetaine', [], null, Visibility::can('viewAny', Page::class)),
                new Section('puslapiai', 'shell.sections.puslapiai', 'pages.index', [], 'page', Visibility::can('viewAny', Page::class), descriptionKey: 'shell.section_descriptions.puslapiai'),
                new Section('naujienos', 'shell.sections.naujienos', 'news.index', [], 'news', Visibility::can('viewAny', News::class), descriptionKey: 'shell.section_descriptions.naujienos'),
                new Section('kalendorius', 'shell.sections.kalendorius', 'calendar.index', [], 'calendar', Visibility::can('viewAny', Calendar::class), descriptionKey: 'shell.section_descriptions.kalendorius'),
                new Section('baneriai', 'shell.sections.baneriai', 'banners.index', [], 'banner', Visibility::can('viewAny', Banner::class), descriptionKey: 'shell.section_descriptions.baneriai'),
                new Section('navigacija', 'shell.sections.navigacija', 'navigation.index', [], 'navigation', Visibility::can('viewAny', Navigation::class), descriptionKey: 'shell.section_descriptions.navigacija'),
                new Section('greitosios_nuorodos', 'shell.sections.greitosios_nuorodos', 'quickLinks.index', [], 'quick_link', Visibility::can('viewAny', QuickLink::class), descriptionKey: 'shell.section_descriptions.greitosios_nuorodos'),
                $this->eventTypesSection(),
                $this->tagsSection(),
                // `File` is not in `ModelEnum` (its own docblock: "is not a model, but is used
                // for generating file permissions") and has no `viewAny` policy method — gate on
                // the raw permission the controller itself checks (`FilesController::index()`).
                new Section('failai', 'shell.sections.failai', 'files.index', [], null, Visibility::permission('files.read.padalinys'), descriptionKey: 'shell.section_descriptions.failai'),
                // The managing view; everyone else reaches documents through ViSAK.
                new Section('dokumentai', 'shell.sections.dokumentai', 'documents.index', [], 'document', Visibility::permission('documents.read.padalinys'), descriptionKey: 'shell.section_descriptions.dokumentai'),
                new Section('studiju_rinkiniai', 'shell.sections.studiju_rinkiniai', 'studySets.index', [], 'study_set', Visibility::can('viewAny', StudySet::class), descriptionKey: 'shell.section_descriptions.studiju_rinkiniai'),
                // Contact pages show these three, so whoever edits the site finds them here too.
                $this->usersSection()->borrowed(),
                $this->dutiesSection()->borrowed(),
                $this->managedInstitutionsSection()->borrowed(),
            ],
            createActions: [
                CreateAction::route('new_page', 'shell.actions.new_page.title', null, 'page', 'pages.create', Visibility::can('create', Page::class), paletteOnly: true),
                CreateAction::route('new_news', 'shell.actions.new_news.title', null, 'news', 'news.create', Visibility::can('create', News::class), paletteOnly: true),
                CreateAction::route('new_calendar', 'shell.actions.new_calendar.title', null, 'calendar', 'calendar.create', Visibility::can('create', Calendar::class), paletteOnly: true),
                CreateAction::route('new_banner', 'shell.actions.new_banner.title', null, 'banner', 'banners.create', Visibility::can('create', Banner::class), paletteOnly: true),
                CreateAction::route('new_navigation', 'shell.actions.new_navigation.title', null, 'navigation', 'navigation.create', Visibility::can('create', Navigation::class), paletteOnly: true),
                CreateAction::route('new_quick_link', 'shell.actions.new_quick_link.title', null, 'quick_link', 'quickLinks.create', Visibility::can('create', QuickLink::class), paletteOnly: true),
                CreateAction::route('new_study_set', 'shell.actions.new_study_set.title', null, 'study_set', 'studySets.create', Visibility::can('create', StudySet::class), paletteOnly: true),
                CreateAction::route('new_tag', 'shell.actions.new_tag.title', null, 'tag', 'tags.index', Visibility::callback(fn (User $user): bool => $user->can('viewAny', Tag::class) && $user->can('create', Tag::class)), paletteOnly: true, routeParams: ['create' => '1']),
                CreateAction::route('new_event_type', 'shell.actions.new_event_type.title', null, 'event_type', 'eventTypes.index', Visibility::callback(fn (User $user): bool => $user->can('viewAny', EventType::class) && $user->can('create', EventType::class)), paletteOnly: true, routeParams: ['create' => '1']),
            ],
        );
    }

    private function organizacijaWorkspace(User $user): Workspace
    {
        return new Workspace(
            key: 'organizacija',
            labelKey: 'shell.workspaces.organizacija.title',
            descriptionKey: 'shell.workspaces.organizacija.description',
            menu: [
                ['apzvalga'],
                [
                    new MenuItem('nariai', 'shell.sections.nariai', ['nariai', 'registracija_nariai', 'registracija_atstovai']),
                    new MenuItem('pareigybes', 'shell.sections.pareigybes', ['pareigybes', 'pareigybiu_atnaujinimas', 'pareigybiu_laikotarpiai']),
                    'institucijos',
                ],
                ['padaliniai', 'studiju_programos'],
                [
                    'formos',
                    new MenuItem('apklausos', 'shell.sections.apklausos', ['apklausos', 'apklausu_sablonai']),
                    'konferencijos',
                ],
            ],
            sections: [
                $this->usersSection(),
                $this->dutiesSection(),
                new Section('pareigybiu_atnaujinimas', 'shell.sections.pareigybiu_atnaujinimas', 'duties.updateUsersWizard', [], 'duty', Visibility::can('create', Duty::class), descriptionKey: 'shell.section_descriptions.pareigybiu_atnaujinimas'),
                new Section('pareigybiu_laikotarpiai', 'shell.sections.pareigybiu_laikotarpiai', 'dutiables.timeline', [], 'dutiable', Visibility::can('viewAny', Duty::class), descriptionKey: 'shell.section_descriptions.pareigybiu_laikotarpiai'),
                // Also in ViSAK, where everyone browses them; here for those who look after a padalinys' institutions.
                $this->managedInstitutionsSection(),
                new Section('padaliniai', 'shell.sections.padaliniai', 'tenants.index', [], 'tenant', Visibility::can('viewAny', Tenant::class), descriptionKey: 'shell.section_descriptions.padaliniai'),
                new Section(
                    'studiju_programos', 'shell.sections.studiju_programos', 'studyPrograms.index', [],
                    'study_program', Visibility::can('viewAny', StudyProgram::class),
                    [
                        CollectionAction::merge(Visibility::can('viewAny', StudyProgram::class)),
                        CollectionAction::import(Visibility::can('import', StudyProgram::class)),
                    ],
                    descriptionKey: 'shell.section_descriptions.studiju_programos',
                ),
                new Section('konferencijos', 'shell.sections.konferencijos', 'mailingLists.index', [], 'mailing_list', Visibility::can('viewAny', MailingList::class), descriptionKey: 'shell.section_descriptions.konferencijos'),
                new Section('formos', 'shell.sections.formos', 'forms.index', [], 'form', Visibility::can('viewAny', Form::class), descriptionKey: 'shell.section_descriptions.formos'),
                new Section('apklausos', 'shell.sections.apklausos', 'surveys.index', [], 'survey', Visibility::can('viewAny', Survey::class), descriptionKey: 'shell.section_descriptions.apklausos'),
                new Section('apklausu_sablonai', 'shell.sections.apklausu_sablonai', 'surveyTemplates.index', [], null, Visibility::can('viewAny', SurveyTemplate::class), descriptionKey: 'shell.section_descriptions.apklausu_sablonai'),
                ...$this->registrationSections($user),
            ],
            overview: new Section('apzvalga', 'shell.sections.apzvalga', 'dashboard.organizacija', [], null, Visibility::always()),
            createActions: [
                CreateAction::route('new_user', 'shell.actions.new_user.title', null, 'user', 'users.create', Visibility::can('create', User::class), paletteOnly: true),
                CreateAction::route('new_duty', 'shell.actions.new_duty.title', null, 'duty', 'duties.create', Visibility::can('create', Duty::class), paletteOnly: true),
                CreateAction::route('new_study_program', 'shell.actions.new_study_program.title', null, 'study_program', 'studyPrograms.create', Visibility::can('create', StudyProgram::class), paletteOnly: true),
                CreateAction::route('new_form', 'shell.actions.new_form.title', null, 'form', 'forms.create', Visibility::can('create', Form::class), paletteOnly: true),
                CreateAction::route('new_survey', 'shell.actions.new_survey.title', null, 'survey', 'surveys.create', Visibility::can('create', Survey::class)),
                CreateAction::route('new_survey_template', 'shell.actions.new_survey_template.title', null, 'survey', 'surveyTemplates.create', Visibility::can('create', SurveyTemplate::class)),
                CreateAction::route('new_mailing_list', 'shell.actions.new_mailing_list.title', null, 'mailing_list', 'mailingLists.create', Visibility::can('create', MailingList::class), paletteOnly: true),
                CreateAction::route('new_tenant', 'shell.actions.new_tenant.title', null, 'tenant', 'tenants.create', Visibility::can('create', Tenant::class), paletteOnly: true),
                CreateAction::route('duty_update', 'shell.actions.duty_update.title', 'shell.actions.duty_update.description', 'duty', 'duties.updateUsersWizard', Visibility::can('create', Duty::class), createsRecord: false),
                CreateAction::route('curator_update', 'shell.actions.curator_update.title', 'shell.actions.curator_update.description', 'duty', 'duties.updateUsersWizard', Visibility::can('create', Duty::class), createsRecord: false, routeParams: ['mode' => 'curators']),
                CreateAction::route('duty_periods', 'shell.actions.duty_periods.title', 'shell.actions.duty_periods.description', 'dutiable', 'dutiables.timeline', Visibility::can('viewAny', Duty::class), createsRecord: false),
            ],
        );
    }

    /**
     * The registration forms are two ordinary `Form` records whose ids live in `FormSettings`
     * (O22 concerns the *institution* secretary; these are the member/student-rep intake forms,
     * unrelated). Their target and visibility are resolved per-user rather than declared
     * statically like every other section, because the id is data, not part of the definition,
     * and access is a per-record `FormPolicy::view()` check, not a class-level `viewAny`.
     *
     * @return list<Section>
     */
    private function registrationSections(User $user): array
    {
        $settings = app(FormSettings::class);
        $formIds = array_filter([
            $settings->member_registration_form_id,
            $settings->student_rep_registration_form_id,
        ]);

        if ($formIds === []) {
            return [];
        }

        $forms = Form::query()->whereIn('id', $formIds)->get()->keyBy('id');
        $sections = [];

        $memberForm = $forms->get($settings->member_registration_form_id);
        if ($memberForm && $user->can('view', $memberForm)) {
            $sections[] = new Section('registracija_nariai', 'shell.sections.registracija_nariai', 'forms.show', ['form' => $memberForm->id], 'form', Visibility::always(), descriptionKey: 'shell.section_descriptions.registracija_nariai');
        }

        $studentRepForm = $forms->get($settings->student_rep_registration_form_id);
        if ($studentRepForm && $user->can('view', $studentRepForm)) {
            $sections[] = new Section('registracija_atstovai', 'shell.sections.registracija_atstovai', 'forms.show', ['form' => $studentRepForm->id], 'form', Visibility::always(), descriptionKey: 'shell.section_descriptions.registracija_atstovai');
        }

        return $sections;
    }

    /** @return list<array<string, mixed>> */
    public function taxonomyDestinations(User $user): array
    {
        $sections = [];
        foreach ([$this->sistemaWorkspace(), $this->svetaineWorkspace(), $this->rezervacijosWorkspace(), $this->atstovavimasWorkspace()] as $workspace) {
            foreach ($workspace->sections as $section) {
                if ($section->taxonomy && ! $section->borrowed && $section->visibility->allows($user)) {
                    $sections[] = $section->toArray();
                }
            }
        }

        return $sections;
    }

    private function eventTypesSection(): Section
    {
        return new Section('renginiu_tipai', 'shell.sections.renginiu_tipai', 'eventTypes.index', [], 'event_type', Visibility::can('viewAny', EventType::class), descriptionKey: 'shell.section_descriptions.renginiu_tipai', taxonomy: true);
    }

    private function tagsSection(): Section
    {
        return new Section('zymos', 'shell.sections.zymos', 'tags.index', [], 'tag', Visibility::can('viewAny', Tag::class), [CollectionAction::merge(Visibility::can('viewAny', Tag::class))], descriptionKey: 'shell.section_descriptions.zymos');
    }

    private function resourceCategoriesSection(): Section
    {
        return new Section('kategorijos', 'shell.sections.kategorijos', 'resourceCategories.index', [], null, Visibility::can('viewAny', ResourceCategory::class), descriptionKey: 'shell.section_descriptions.kategorijos', taxonomy: true);
    }

    private function problemCategoriesSection(): Section
    {
        return new Section('problemu_kategorijos', 'shell.sections.problemu_kategorijos', 'problemCategories.index', [], null, Visibility::permission('problems.update.*'), descriptionKey: 'shell.section_descriptions.problemu_kategorijos', taxonomy: true);
    }

    private function usersSection(): Section
    {
        return new Section('nariai', 'shell.sections.nariai', 'users.index', [], 'user', Visibility::can('viewAny', User::class), [CollectionAction::merge(Visibility::can('viewAny', User::class))], descriptionKey: 'shell.section_descriptions.nariai');
    }

    private function dutiesSection(): Section
    {
        return new Section('pareigybes', 'shell.sections.pareigybes', 'duties.index', [], 'duty', Visibility::can('viewAny', Duty::class), [CollectionAction::merge(Visibility::can('merge', Duty::class))], ['duties.*', 'dutiables.edit'], descriptionKey: 'shell.section_descriptions.pareigybes');
    }

    private function managedInstitutionsSection(): Section
    {
        return new Section('institucijos', 'shell.sections.institucijos', 'institutions.index', [], 'institution', Visibility::permission('institutions.read.padalinys'), [CollectionAction::merge(Visibility::can('merge', Institution::class))], descriptionKey: 'shell.section_descriptions.institucijos');
    }

    private function sistemaWorkspace(): Workspace
    {
        return new Workspace(
            key: 'sistema',
            labelKey: 'shell.workspaces.sistema.title',
            descriptionKey: 'shell.workspaces.sistema.description',
            menu: [
                ['apzvalga'],
                [
                    new MenuItem('atsakomybes_ir_leidimai', 'shell.menu.atsakomybes_ir_leidimai', ['roles', 'leidimai']),
                    new MenuItem('tipai', 'shell.sections.tipai', ['tipai', 'instituciju_tipai', 'pareigybiu_tipai', 'renginiu_tipai', 'zymos', 'kategorijos', 'problemu_kategorijos']),
                    'nustatymai',
                ],
                [
                    'pagalbos_uzklausos',
                    new MenuItem('sistemos_busena', 'shell.sections.sistemos_busena', ['sistemos_busena', 'laisku_eile', 'laisku_perziura']),
                ],
            ],
            sections: [
                new Section('roles', 'shell.sections.roles', 'responsibilities.index', [], 'role', Visibility::can('viewAny', Role::class), descriptionKey: 'shell.section_descriptions.roles'),
                new Section('leidimai', 'shell.sections.leidimai', 'permissions.index', [], 'permission', Visibility::can('viewAny', Permission::class), descriptionKey: 'shell.section_descriptions.leidimai'),
                new Section('tipai', 'shell.sections.tipai', 'types.index', [], null, Visibility::callback(fn (User $user): bool => $this->taxonomyDestinations($user) !== []), matches: ['types.index'], descriptionKey: 'shell.section_descriptions.tipai'),
                new Section('instituciju_tipai', 'shell.sections.instituciju_tipai', 'institutionTypes.index', [], 'institution_type', Visibility::can('viewAny', InstitutionType::class), descriptionKey: 'shell.section_descriptions.instituciju_tipai', taxonomy: true),
                new Section('pareigybiu_tipai', 'shell.sections.pareigybiu_tipai', 'dutyTypes.index', [], 'duty_type', Visibility::can('viewAny', DutyType::class), descriptionKey: 'shell.section_descriptions.pareigybiu_tipai', taxonomy: true),
                $this->eventTypesSection()->borrowed(),
                $this->tagsSection()->borrowed(),
                $this->resourceCategoriesSection()->borrowed(),
                $this->problemCategoriesSection()->borrowed(),
                new Section('nustatymai', 'shell.sections.nustatymai', 'settings.index', [], null, Visibility::gate('view-settings'), descriptionKey: 'shell.section_descriptions.nustatymai'),
                // Both gate on `viewAny(Role)` in the controller (SystemStatusController,
                // MailQueueController) — not a distinct "super-admin" gate as the phase-0
                // inventory's shorthand suggested.
                new Section('sistemos_busena', 'shell.sections.sistemos_busena', 'systemStatus', [], null, Visibility::can('viewAny', Role::class), descriptionKey: 'shell.section_descriptions.sistemos_busena'),
                new Section('laisku_eile', 'shell.sections.laisku_eile', 'mailQueue', [], null, Visibility::can('viewAny', Role::class), matches: ['mailQueue', 'mailQueue.*'], descriptionKey: 'shell.section_descriptions.laisku_eile'),
                new Section('laisku_perziura', 'shell.sections.laisku_perziura', 'mailPreviews.index', [], null, Visibility::can('viewAny', Role::class), descriptionKey: 'shell.section_descriptions.laisku_perziura'),
                new Section('pagalbos_uzklausos', 'shell.sections.pagalbos_uzklausos', 'supportRequests.index', [], null, Visibility::can('viewAny', SupportRequest::class), descriptionKey: 'shell.section_descriptions.pagalbos_uzklausos'),
            ],
            overview: new Section('apzvalga', 'shell.sections.apzvalga', 'dashboard.sistema', [], null, Visibility::always()),
            createActions: [
                CreateAction::route('new_role', 'shell.actions.new_role.title', null, 'role', 'responsibilities.create', Visibility::can('create', Role::class), paletteOnly: true),
                CreateAction::route('new_institution_type', 'shell.actions.new_institution_type.title', 'shell.actions.new_institution_type.description', 'institution_type', 'institutionTypes.create', Visibility::can('create', InstitutionType::class)),
                CreateAction::route('new_duty_type', 'shell.actions.new_duty_type.title', 'shell.actions.new_duty_type.description', 'duty_type', 'dutyTypes.create', Visibility::can('create', DutyType::class)),
            ],
        );
    }
}
