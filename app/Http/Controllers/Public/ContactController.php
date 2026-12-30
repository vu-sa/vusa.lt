<?php

namespace App\Http\Controllers\Public;

use App\Actions\GenerateInstitutionAlias;
use App\Actions\GetPublicMeetingDocuments;
use App\Enums\InstitutionScope;
use App\Enums\SystemDutyType;
use App\Enums\TenantType;
use App\Http\Controllers\PublicController;
use App\Http\Requests\ShowRepresentativeBodiesRequest;
use App\Models\DutyType;
use App\Models\Form;
use App\Models\Institution;
use App\Models\InstitutionType;
use App\Models\Meeting;
use App\Models\Tenant;
use App\Services\AgendaItemPresenter;
use App\Services\ContactPresentationService;
use App\Services\Contacts\ContactDirectoryPresenter;
use App\Services\Contacts\PublicContactPresenter;
use App\Services\PublicAssetService;
use App\Services\PublicUrlService;
use App\Services\SystemDutyTypes;
use App\Settings\AtstovavimasSettings;
use App\Settings\DutyTypeSettings;
use App\Settings\FormSettings;
use App\Support\CanonicalRedirect;
use App\Support\LocalizedRouteSlugs;
use App\Support\MeetingTitle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Inertia\Inertia;
use Inertia\Response;

class ContactController extends PublicController
{
    public function __construct(private readonly ContactPresentationService $presentationService, PublicAssetService $publicAssets)
    {
        parent::__construct($publicAssets);
    }

    public function contacts()
    {
        $this->getTenantLinks();
        $this->shareOtherLangURL('contacts', $this->subdomain);

        $this->applyPageHead(
            contentTenant: $this->tenant,
            title: __('Kontaktų paieška'),
            description: __('search.institution_page_description'),
        );

        $atstovavimasSettings = app(AtstovavimasSettings::class);
        $studentRepTypeSlugs = $atstovavimasSettings->getStudentRepInstitutionTypeSlugs()->toArray();

        return Inertia::render('Public/Contacts/ShowContacts', [
            'tenantSwitchTarget' => 'same-page',
            'institutionTypes' => $this->institutionTypeTree(),
            'studentRepTypeSlugs' => $studentRepTypeSlugs,
            'tabs' => $this->directoryTabs(),
            'activeTab' => ContactDirectoryPresenter::ALL_CONTACTS,
        ]);
    }

    /**
     * Types in use plus their ancestors, so the page can expand a parent filter to its sub-types.
     * Resolved per request rather than indexed: re-parenting a type then needs no reindex.
     *
     * @return list<array{slug: string, title: string, parent_slug: string|null, governance_scope: InstitutionScope|null}>
     */
    private function institutionTypeTree(): array
    {
        $types = InstitutionType::query()->whereHas('institutions', fn ($query) => $query->publiclyVisible())->with('recursiveParent')->get();

        return $types
            ->flatMap(function (InstitutionType $type): array {
                $lineage = [];

                for ($current = $type; $current !== null; $current = $current->recursiveParent) {
                    $lineage[] = $current;
                }

                return $lineage;
            })
            ->filter(fn (InstitutionType $type): bool => filled($type->slug))
            ->unique('id')
            ->map(fn (InstitutionType $type): array => [
                'slug' => $type->slug,
                'title' => $type->getTranslation('title', app()->getLocale()),
                'parent_slug' => $type->recursiveParent?->slug,
                'governance_scope' => $type->governanceScope(),
            ])
            ->values()
            ->all();
    }

    public function institutionContacts($subdomain, $lang, $contactsString, Institution $institution)
    {
        if (! $institution->isPubliclyVisible()) {
            $destination = app(PublicUrlService::class)->visibleInstitution($institution)?->publicUrl(app()->getLocale());
            abort_if($destination === null, 404);

            return CanonicalRedirect::respond(request(), $destination);
        }

        $this->getTenantLinks();

        Inertia::share('otherLangURL', $institution->publicUrl($this->getOtherLang())
            ?? route('contacts.institution', ['subdomain' => $this->subdomain, 'lang' => $this->getOtherLang(), 'institution' => $institution->id]));

        // Load types for breadcrumb navigation
        $institution->load('types');

        $this->sharePublicEditLink($institution);

        $duties = $institution->duties()->with(['current_users', 'types'])->get();

        return $this->renderInstitutionPage(
            $institution,
            $this->presentationService->contactsFor($institution, $duties),
            $institution->name,
            activeDutyTypeTab: 'all',
            canonicalUrl: $institution->publicUrl(app()->getLocale()),
        );
    }

    public function institutionDutyTypeContacts($subdomain, $lang, $contactsString, string $type)
    {
        $part = SystemDutyType::fromPublicSegment($type);
        $dutyType = $part === null ? null : app(SystemDutyTypes::class)->type($part);

        abort_if($dutyType === null, 404);

        $this->getTenantLinks();

        Inertia::share('otherLangURL', LocalizedRouteSlugs::route('contacts.dutyType', [
            'subdomain' => $this->subdomain,
            'type' => $type,
        ], $this->getOtherLang()));

        $types = $dutyType->getDescendantsAndSelf();

        if ($this->tenant->isMain()) {
            $institution = Institution::query()->publiclyVisible()->where('alias', '=', GenerateInstitutionAlias::CENTRAL_OFFICE_ALIAS)->firstOrFail();
        } else {
            $institution = Institution::query()->publiclyVisible()->where('alias', '=', $this->tenant->alias)->firstOrFail();
        }

        // Load types for breadcrumb navigation
        $institution->load('types');

        $duties = $institution->duties()
            ->whereHas('types', fn (Builder $query) => $query->whereIn('id', $types->pluck('id')))
            ->with(['current_users', 'types'])
            ->get();

        $curators = $part === SystemDutyType::Curator ? $this->presentationService->curatorContactsFor($institution, $duties) : null;

        return $this->renderInstitutionPage(
            $institution,
            $curators['contacts'] ?? $this->presentationService->contactsFor($institution, $duties),
            ($part === SystemDutyType::Coordinator ? __('Koordinatoriai') : __('Kuratoriai')).': '.$institution->name,
            activeDutyTypeTab: $type,
            curatorSections: $curators['sections'] ?? null,
            curatorLeads: $curators === null ? [] : $this->curatorLeads($institution),
        );
    }

    /** @return list<array<string, mixed>> */
    private function curatorLeads(Institution $institution): array
    {
        $typeIds = app(SystemDutyTypes::class)->idsWithDescendants(SystemDutyType::IntegrationCoordinator);

        if ($typeIds === []) {
            return [];
        }

        $duties = $institution->duties()
            ->whereHas('types', fn (Builder $query) => $query->whereIn('id', $typeIds))
            ->with(['current_users', 'types'])
            ->get();

        return $this->presentationService->contactsFor($institution, $duties, preferCuratorLeadPhoto: true);
    }

    /** The padalinys's own page with its board's people, so the tab opens in place. */
    public function boardContacts()
    {
        $board = $this->tenant->type === TenantType::Padalinys ? app(DutyTypeSettings::class)->boardFor($this->tenant) : null;

        abort_if($board === null, 404);

        $this->getTenantLinks();
        $this->shareOtherLangURL('contacts.board', $this->subdomain);

        $institution = Institution::query()->publiclyVisible()->where('alias', $this->tenant->alias)->firstOrFail();
        $institution->load('types');

        $duties = $board->duties()->with(['current_users', 'types'])->get();

        return $this->renderInstitutionPage(
            $institution,
            $this->presentationService->contactsFor($board, $duties),
            __('Valdyba').': '.$institution->name,
            activeDutyTypeTab: GenerateInstitutionAlias::BOARD_SEGMENT,
            board: $board,
        );
    }

    public function studentRepresentatives(ShowRepresentativeBodiesRequest $request)
    {
        $this->getTenantLinks();
        $this->shareOtherLangURL('contacts.studentRepresentatives', $this->subdomain);

        $type = app(AtstovavimasSettings::class)->getStudentRepRootType();
        $unit = $request->unit($this->tenant);

        $this->applyPageHead(
            contentTenant: $this->tenant,
            title: __('Studentų atstovai'),
            description: __('seo.student_reps_description', ['tenant' => $this->tenant->shortname]),
        );

        return Inertia::render('Public/Contacts/ShowStudentReps', [
            'tenantSwitchTarget' => 'same-page',
            'types' => $this->representativeBodies($type, $unit),
            'categoryType' => null,
            'unit' => $unit?->alias,
            'tabs' => $this->directoryTabs(),
            'activeTab' => ContactDirectoryPresenter::STUDENT_REPRESENTATIVES,
        ]);
    }

    /** @return list<array{key: string, label: string, href: string}> */
    private function directoryTabs(): array
    {
        return ContactDirectoryPresenter::tabs(
            $this->subdomain,
            app()->getLocale(),
            app(AtstovavimasSettings::class)->getStudentRepRootType(),
        );
    }

    /**
     * @param  list<array<string, mixed>>  $contacts
     * @param  list<array{key: string, kind: 'program'|'level'|'other', name: string|null, degree: string|null, people: list<array{contact_id: string, languages: list<string>}>}>|null  $curatorSections
     * @param  list<array<string, mixed>>  $curatorLeads
     */
    private function renderInstitutionPage(
        Institution $institution,
        array $contacts,
        string $title,
        ?string $activeDutyTypeTab = 'all',
        ?string $canonicalUrl = null,
        ?Institution $board = null,
        ?array $curatorSections = null,
        array $curatorLeads = [],
    ) {
        abort_unless($institution->isPubliclyVisible(), 404);

        $institution->loadMissing('tenant');

        // PKP tenants have no site of their own; their institutions live on www.
        $siteTenant = $institution->tenant?->type === TenantType::Pkp ? Tenant::main() : $institution->tenant;

        $this->applyPageHead(
            contentTenant: $siteTenant,
            title: $title,
            description: [
                $institution->description,
                __('seo.institution_description', ['institution' => $institution->name, 'tenant' => $siteTenant->shortname ?? $this->tenant->shortname]),
            ],
            image: $institution->imageData('image')['url'] ?? null,
            canonicalUrl: $canonicalUrl,
        );

        $data = [
            // The contacts are passed on their own; the duty tree would be serialized twice.
            // The page reads image_url; it comes from the image's media now.
            'institution' => $institution->unsetRelation('duties')
                ->setAttribute('image_url', $institution->imageData('image')['url'] ?? null)
                ->setAttribute('image_media', $institution->imageData('image'))
                ->unsetRelation('media'),
            'meetingYears' => AgendaItemPresenter::publicMeetingYears($this->publicMeetingsOf($institution)),
            'studentRepFormInfo' => $this->getStudentRepFormInfo($institution),
            'dutyTypeTabs' => $this->contactTabs($institution),
            'activeDutyTypeTab' => $activeDutyTypeTab,
            'contacts' => $contacts,
            'curatorSections' => $curatorSections,
            'curatorLeads' => $curatorLeads,
            'board' => $board === null ? null : [
                'name' => $board->name,
                'url' => $board->publicUrl(app()->getLocale())
                    ?? route('contacts.institution', ['subdomain' => $this->subdomain, 'lang' => app()->getLocale(), 'institution' => $board->id]),
            ],
        ];

        return Inertia::render('Public/Contacts/ShowInstitution', $data);
    }

    /**
     * Visi plus the parts this padalinys institution has; empty when there is nothing to switch between.
     *
     * @return list<array{label: string, slug: string, href: string}>
     */
    private function contactTabs(Institution $institution): array
    {
        if ($institution->tenant?->type !== TenantType::Padalinys) {
            return [];
        }

        $url = fn (string $name, array $parameters = []): string => route($name, [
            'subdomain' => $this->subdomain,
            'lang' => app()->getLocale(),
            ...$parameters,
        ]);
        $systemTypes = app(SystemDutyTypes::class);
        $tabs = [];

        foreach ([SystemDutyType::Coordinator, SystemDutyType::Curator] as $part) {
            $hasDuties = DutyType::query()->whereIn('id', $systemTypes->idsWithDescendants($part))
                ->whereHas('duties', fn ($query) => $query->where('institution_id', $institution->id))
                ->exists();

            if ($hasDuties) {
                $tabs[] = [
                    'label' => $part === SystemDutyType::Coordinator ? __('Koordinatoriai') : __('Kuratoriai'),
                    'slug' => (string) $part->publicSegment(),
                    'href' => $url('contacts.dutyType', ['type' => $part->publicSegment()]),
                ];
            }
        }

        // Only the padalinys's own page: its SPKs and other bodies share the tenant.
        if ($institution->alias === $institution->tenant->alias && app(DutyTypeSettings::class)->boardFor($institution->tenant) !== null) {
            $tabs[] = ['label' => __('Valdyba'), 'slug' => GenerateInstitutionAlias::BOARD_SEGMENT, 'href' => $url('contacts.board')];
        }

        return $tabs === [] ? [] : [
            ['label' => __('Visi'), 'slug' => 'all', 'href' => $url('contacts.alias', ['institution' => $institution->alias])],
            ...$tabs,
        ];
    }

    /**
     * Show individual meeting detail page
     */
    public function showMeeting($subdomain, $lang, $meetingsString, Meeting $meeting)
    {
        $this->getTenantLinks();

        $meeting->load([
            'agendaItems' => function ($query): void {
                $query->orderBy('order')->orderBy('start_time');
            },
            'agendaItems.votes',
            'institutions.types',
        ]);

        // Settings-only — see Meeting::isPubliclyVisible().
        abort_unless($meeting->isPubliclyVisible(), 404);

        $this->sharePublicEditLink($meeting);

        $documents = GetPublicMeetingDocuments::execute($meeting);

        // The institution that makes the meeting public: its other meetings are public too, so the previous/next links never 404.
        $primaryInstitution = $meeting->institutions->first(fn (Institution $institution) => $institution->has_public_meetings);

        $representatives = $meeting->getRepresentativesActiveAt();

        $previousMeeting = Meeting::query()
            ->whereHas('institutions', fn ($q) => $q->where('institutions.id', $primaryInstitution->id))
            ->where('start_time', '<', $meeting->start_time)
            ->orderBy('start_time', 'desc')
            ->select(['id', 'start_time', 'type'])
            ->first();

        $nextMeeting = Meeting::query()
            ->whereHas('institutions', fn ($q) => $q->where('institutions.id', $primaryInstitution->id))
            ->where('start_time', '>', $meeting->start_time)
            ->orderBy('start_time', 'asc')
            ->select(['id', 'start_time', 'type'])
            ->first();

        Inertia::share('otherLangURL', route('publicMeetings.show', [
            'subdomain' => $this->subdomain,
            'lang' => $this->getOtherLang(),
            'meeting' => $meeting->id,
        ]));

        // Use the institution's tenant for proper canonical URL. The title is suffixed with
        // the institution's name rather than the (possibly different) tenant's shortname.
        $this->applyPageHead(
            contentTenant: $primaryInstitution->tenant,
            title: MeetingTitle::for($meeting, app()->getLocale()),
            titleSuffix: ' - '.$primaryInstitution->name,
            description: $meeting->description,
            robots: 'noindex, nofollow',
        );

        return Inertia::render('Public/Meetings/ShowMeeting', [
            'meeting' => AgendaItemPresenter::publicMeeting($meeting),
            'institution' => PublicContactPresenter::meetingInstitution($primaryInstitution),
            'representatives' => PublicContactPresenter::meetingRepresentatives($representatives),
            'previousMeeting' => $previousMeeting,
            'nextMeeting' => $nextMeeting,
            'documents' => $documents,
            'requiresStudentPerspective' => $meeting->requiresStudentPerspective(),
        ]);
    }

    /**
     * contactsCategory
     *
     * @param  string  $subdomain
     * @param  string  $lang
     * @return Response
     */
    public function institutionCategory(ShowRepresentativeBodiesRequest $request, $subdomain, $lang, $contactsString, $contactCategoryString, InstitutionType $type)
    {
        $this->getTenantLinks();

        Inertia::share('otherLangURL', route('contacts.category', [
            'subdomain' => $this->subdomain,
            'lang' => $this->getOtherLang(), 'type' => $type->slug]));

        $activeTab = ContactDirectoryPresenter::activeTab($type, app(AtstovavimasSettings::class)->getStudentRepRootType());

        // These have photos, logos and descriptions of their own; other types are lists of people.
        if (in_array($type->slug, ['padaliniai', 'pkp'], true)) {
            $isPkp = $type->slug === 'pkp';

            $institutions = $type->load(['institutions' => function ($query) use ($isPkp): void {
                $query->publiclyVisible()->orderBy('name')->with(['tenant' => function ($query) use ($isPkp): void {
                    $query->unless($isPkp, fn ($query) => $query->where('type', TenantType::Padalinys));
                }, 'types', 'media']);
            }])->institutions;

            $this->applyPageHead(
                contentTenant: $this->tenant,
                title: __('Kontaktai').': '.$type->title,
                description: [$type->description, __('seo.contact_category_description', ['category' => $type->title, 'tenant' => $this->tenant->shortname])],
            );

            return Inertia::render('Public/Contacts/ShowContactCategory', [
                'tenantSwitchTarget' => 'same-page',
                'institutions' => $institutions->map(function (Institution $institution) use ($isPkp): array {
                    $image = $institution->imageData('image');

                    return [
                        ...$institution->unsetRelation('media')->toArray(),
                        'image_url' => $image['url'] ?? null,
                        'image_media' => $image,
                        'description' => $isPkp ? $institution->description : '',
                    ];
                }),
                'type' => $type->unsetRelation('institutions'),
                'tabs' => $this->directoryTabs(),
                'activeTab' => $activeTab,
            ]);
        }

        $unit = $request->unit($this->tenant);

        $this->applyPageHead(
            contentTenant: $this->tenant,
            title: __('Kontaktai').': '.$type->title,
            description: [$type->description, __('seo.contact_category_description', ['category' => $type->title, 'tenant' => $this->tenant->shortname])],
        );

        return Inertia::render('Public/Contacts/ShowStudentReps', [
            'tenantSwitchTarget' => 'same-page',
            'types' => $this->representativeBodies($type, $unit),
            'categoryType' => $type->only(['id', 'slug', 'title', 'description']),
            'unit' => $unit?->alias,
            'tabs' => $this->directoryTabs(),
            'activeTab' => $activeTab,
        ]);
    }

    /**
     * @return list<array{id: int, slug: string|null, title: string, institutions: list<array{id: string, name: string, alias: string|null, governance_scope: InstitutionScope, tenant: array{id: int, alias: string, shortname: string, type: TenantType|null}|null, representatives: list<array{id: string, name: string, email: string|null, photo: string|null, focal_point: string|null}>}>}>
     */
    private function representativeBodies(?InstitutionType $root, ?Tenant $unit): array
    {
        if ($root === null) {
            return [];
        }

        /** @var Collection<int, InstitutionType> $types */
        $types = $root->getDescendantsAndSelf();

        $types->load(['institutions' => function ($query) use ($unit): void {
            $query
                ->with(['duties' => fn ($duties) => $duties->notArchived()->with('current_users:id,name,email,profile_photo_path,profile_photo_focal_point')])
                ->with(['tenant:id,alias,shortname,type', 'types'])
                ->publiclyVisible()
                ->when($unit !== null, fn ($query) => $query->where('tenant_id', $unit?->id))
                // Central-office institutions first, then by name.
                ->orderByRaw(
                    'CASE WHEN EXISTS (SELECT 1 FROM tenants WHERE tenants.id = institutions.tenant_id AND tenants.type = ?) THEN 0 ELSE 1 END',
                    [TenantType::Pagrindinis->value]
                )
                ->orderBy('name');
        }]);

        return ContactDirectoryPresenter::representativeBodies($types);
    }

    /** @return Collection<int, Meeting> */
    private function publicMeetingsOf(Institution $institution): Collection
    {
        if (! $institution->has_public_meetings) {
            return new Collection([]);
        }

        return $institution->meetings()
            ->with(['agendaItems.votes', 'institutions.types'])
            ->where('start_time', '<=', now())
            ->orderBy('start_time', 'desc')
            ->get();
    }

    /**
     * Get student representative registration form info for an institution.
     *
     * Returns null if:
     * - No student rep form is configured
     * - The institution type is not in the allowed types
     *
     * @return array{formPath: string, institutionId: string}|null
     */
    protected function getStudentRepFormInfo(Institution $institution): ?array
    {
        $formSettings = app(FormSettings::class);

        // Check if a form is configured
        if (! $formSettings->student_rep_registration_form_id) {
            return null;
        }

        // Check if institution type is in allowed types
        $allowedTypeIds = $formSettings->getStudentRepInstitutionTypeIds();

        if ($allowedTypeIds->isNotEmpty()) {
            // Load types if not already loaded
            if (! $institution->relationLoaded('types')) {
                $institution->load('types');
            }

            $institutionTypeIds = $institution->types->pluck('id');
            $hasAllowedType = $institutionTypeIds->intersect($allowedTypeIds)->isNotEmpty();

            if (! $hasAllowedType) {
                return null;
            }
        }

        // Get the form path
        $form = Form::find($formSettings->student_rep_registration_form_id);

        if (! $form) {
            return null;
        }

        return [
            'formPath' => route('registrationPage', [
                'registrationForm' => $form->path,
                'lang' => app()->getLocale(),
            ]),
            'institutionId' => $institution->id,
            'institutionName' => $institution->name,
        ];
    }
}
