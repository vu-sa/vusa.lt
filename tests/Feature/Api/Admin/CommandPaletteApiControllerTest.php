<?php

use App\Enums\ResponsibilityPurpose;
use App\Models\Cadence;
use App\Models\Duty;
use App\Models\DutyType;
use App\Models\EventType;
use App\Models\Form;
use App\Models\Institution;
use App\Models\InstitutionType;
use App\Models\MailingList;
use App\Models\ProblemCategory;
use App\Models\ResourceCategory;
use App\Models\Role;
use App\Models\StudyProgram;
use App\Models\Tag;
use App\Models\Tenant;
use App\Settings\FormSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

test('a guest cannot list personal records', function (): void {
    $this->getJson(route('api.v1.admin.commandPalette.personalRecords'))->assertUnauthorized();
});

test('a guest cannot list command palette records', function (): void {
    $this->getJson(route('api.v1.admin.commandPalette.records'))->assertUnauthorized();
});

test('personal records include only the caller’s eligible institutions and current duties', function (): void {
    $tenant = Tenant::query()->firstOrFail();
    $actor = makeUser($tenant);
    $duty = $actor->current_duties()->firstOrFail();
    $assigned = $duty->institution;
    $followed = Institution::factory()->for($tenant)->create();
    $inaccessible = Institution::factory()->for($tenant)->archived()->create();
    $secretaried = Institution::factory()->for($tenant)->create();
    $actor->secretariedInstitutions()->attach($secretaried, ['cadence_id' => Cadence::factory()->current()->create()->id]);
    $other = Institution::factory()->for($tenant)->create();
    $endedDuty = Duty::factory()->for($other)->create();
    $actor->duties()->attach($endedDuty, [
        'start_date' => today()->subMonths(2),
        'end_date' => today()->subMonth(),
        'tenant_id' => $tenant->id,
    ]);
    $actor->followedInstitutions()->attach([$assigned->id, $followed->id, $inaccessible->id]);

    $records = asUser($actor)->getJson(route('api.v1.admin.commandPalette.personalRecords'))
        ->assertOk()->assertJsonCount(4, 'data')->json('data');

    expect(collect($records)->pluck('kind', 'id')->all())->toEqual([
        $assigned->id => 'assigned',
        $secretaried->id => 'assigned',
        $followed->id => 'followed',
        $duty->id => 'duty',
    ])->and(collect($records)->firstWhere('id', $duty->id)['href'])->toBe(route('duties.show', $duty, false));
});

describe('small admin records for the command palette', function (): void {
    test('returns no groups for a plain member without viewAny permissions', function (): void {
        $tenant = Tenant::query()->firstOrFail();
        $member = makeUser($tenant);

        Form::factory()->for($tenant)->create();
        MailingList::factory()->for($tenant)->create();
        Tag::factory()->create();

        asUser($member)->getJson(route('api.v1.admin.commandPalette.records'))
            ->assertOk()
            ->assertExactJson(['success' => true, 'data' => ['groups' => []]]);
    });

    test('gates each global and taxonomy group on its policy and distinguishes padalinys vs global permissions', function (string $group, array $deniedPermissions, array $allowedPermissions): void {
        $tenant = Tenant::query()->firstOrFail();
        $deniedUser = $deniedPermissions === []
            ? makeUser($tenant)
            : makeTenantUserWithPermissions($deniedPermissions, $tenant);
        $allowedUser = makeTenantUserWithPermissions($allowedPermissions, $tenant);

        $deniedGroups = collect(asUser($deniedUser)->getJson(route('api.v1.admin.commandPalette.records'))
            ->assertOk()->json('data.groups'))->pluck('key')->all();
        $allowedGroups = collect(asUser($allowedUser)->getJson(route('api.v1.admin.commandPalette.records'))
            ->assertOk()->json('data.groups'))->pluck('key')->all();

        expect($deniedGroups)->not->toContain($group)
            ->and($allowedGroups)->toContain($group);
    })->with([
        'institutionTypes' => ['institutionTypes', [], ['institutionTypes.read.*']],
        'dutyTypes' => ['dutyTypes', [], ['dutyTypes.read.*']],
        'eventTypes' => ['eventTypes', [], ['eventTypes.read.*']],
        'tags' => ['tags', [], ['tags.read.*']],
        'resourceCategories (padalinys)' => ['resourceCategories', [], ['resources.update.padalinys']],
        'resourceCategories (global)' => ['resourceCategories', [], ['resources.update.*']],
        'problemCategories (padalinys denied, global allowed)' => ['problemCategories', ['problems.update.padalinys'], ['problems.update.*']],
        'studyPrograms (padalinys)' => ['studyPrograms', [], ['studyPrograms.read.padalinys']],
        'studyPrograms (global)' => ['studyPrograms', [], ['studyPrograms.read.*']],
        'forms (padalinys)' => ['forms', [], ['forms.read.padalinys']],
        'forms (global)' => ['forms', [], ['forms.read.*']],
        'roles' => ['roles', [], ['roles.read.*']],
        'mailingLists (padalinys)' => ['mailingLists', [], ['mailingLists.read.padalinys']],
        'mailingLists (global)' => ['mailingLists', [], ['mailingLists.read.*']],
    ]);

    test('only super admins receive the tenants group', function (): void {
        $tenant = Tenant::query()->firstOrFail();
        $nonSuperAdmin = makeTenantUserWithPermissions(['roles.read.*', 'forms.read.*'], $tenant);
        $superAdmin = makeAdminUser($tenant);

        $nonSuperGroups = collect(asUser($nonSuperAdmin)->getJson(route('api.v1.admin.commandPalette.records'))
            ->assertOk()->json('data.groups'))->pluck('key')->all();
        $superGroups = collect(asUser($superAdmin)->getJson(route('api.v1.admin.commandPalette.records'))
            ->assertOk()->json('data.groups'))->keyBy('key');

        expect($nonSuperGroups)->not->toContain('tenants')
            ->and($superGroups->keys()->all())->toBe([
                'institutionTypes',
                'dutyTypes',
                'eventTypes',
                'tags',
                'resourceCategories',
                'problemCategories',
                'studyPrograms',
                'forms',
                'roles',
                'tenants',
                'mailingLists',
            ]);
    });

    test('scopes forms, mailing lists and study programmes to the caller’s padalinys and never leaks another tenant’s records', function (): void {
        $tenantA = Tenant::query()->firstOrFail();
        $tenantB = Tenant::query()->whereKeyNot($tenantA->id)->firstOrFail();

        $ownForm = Form::factory()->for($tenantA)->create(['name' => ['lt' => 'Mano forma', 'en' => 'My form']]);
        $otherForm = Form::factory()->for($tenantB)->create(['name' => ['lt' => 'Svetima forma', 'en' => 'Foreign form']]);

        $ownList = MailingList::factory()->for($tenantA)->create(['display_name' => 'Padalinio konferencija', 'address' => 'mano@konf.vusa.lt']);
        $otherList = MailingList::factory()->for($tenantB)->create(['display_name' => 'Svetima konferencija', 'address' => 'kitas@konf.vusa.lt']);

        $ownProgram = StudyProgram::factory()->forTenant($tenantA)->create(['name' => ['lt' => 'Informatika', 'en' => 'Informatics']]);
        $otherProgram = StudyProgram::factory()->forTenant($tenantB)->create(['name' => ['lt' => 'Fizika', 'en' => 'Physics']]);

        $unitReader = makeTenantUserWithPermissions([
            'forms.read.padalinys',
            'mailingLists.read.padalinys',
            'studyPrograms.read.padalinys',
        ], $tenantA);

        $unitGroups = collect(asUser($unitReader)->getJson(route('api.v1.admin.commandPalette.records'))
            ->assertOk()->json('data.groups'))->keyBy('key');

        expect(collect($unitGroups['forms']['items'])->pluck('id')->all())->toBe([$ownForm->id])
            ->and(collect($unitGroups['forms']['items'])->pluck('id')->all())->not->toContain($otherForm->id)
            ->and(collect($unitGroups['mailingLists']['items'])->pluck('id')->all())->toBe([$ownList->id])
            ->and(collect($unitGroups['mailingLists']['items'])->pluck('id')->all())->not->toContain($otherList->id)
            ->and(collect($unitGroups['studyPrograms']['items'])->pluck('id')->all())->toContain($ownProgram->id)
            ->and(collect($unitGroups['studyPrograms']['items'])->pluck('id')->all())->not->toContain($otherProgram->id)
            // Read-only study program reader gets the index URL so opening it never 403s.
            ->and(collect($unitGroups['studyPrograms']['items'])->firstWhere('id', $ownProgram->id)['url'])
            ->toBe(route('studyPrograms.index', absolute: false));

        $unitEditor = makeTenantUserWithPermissions([
            'studyPrograms.read.padalinys',
            'studyPrograms.update.padalinys',
        ], $tenantA);
        $editorProgram = collect(asUser($unitEditor)->getJson(route('api.v1.admin.commandPalette.records'))
            ->assertOk()->json('data.groups'))->firstWhere('key', 'studyPrograms')['items'];
        expect(collect($editorProgram)->firstWhere('id', $ownProgram->id)['url'])
            ->toBe(route('studyPrograms.edit', $ownProgram, false));

        $globalReader = makeTenantUserWithPermissions([
            'forms.read.*',
            'mailingLists.read.*',
            'studyPrograms.read.*',
        ], $tenantA);
        $globalGroups = collect(asUser($globalReader)->getJson(route('api.v1.admin.commandPalette.records'))
            ->assertOk()->json('data.groups'))->keyBy('key');

        expect(collect($globalGroups['forms']['items'])->pluck('id')->all())->toContain($ownForm->id, $otherForm->id)
            ->and(collect($globalGroups['mailingLists']['items'])->pluck('id')->all())->toContain($ownList->id, $otherList->id)
            ->and(collect($globalGroups['studyPrograms']['items'])->pluck('id')->all())->toContain($ownProgram->id, $otherProgram->id);
    });

    test('includes configured registration forms for responsible holders without exposing ordinary forms', function (): void {
        $tenantA = Tenant::query()->firstOrFail();
        $tenantB = Tenant::query()->whereKeyNot($tenantA->id)->firstOrFail();

        $registrationForm = Form::factory()->for($tenantB)->create(['name' => ['lt' => 'Narių registracija', 'en' => 'Member registration']]);
        $ordinaryForm = Form::factory()->for($tenantB)->create(['name' => ['lt' => 'Kita forma', 'en' => 'Other form']]);

        $settings = app(FormSettings::class);
        $settings->member_registration_form_id = $registrationForm->id;
        $settings->save();

        $hr = makeUser($tenantA);
        grantPurpose($hr->current_duties()->firstOrFail(), ResponsibilityPurpose::MemberRegistration, $tenantA);

        $groups = collect(asUser($hr)->getJson(route('api.v1.admin.commandPalette.records'))
            ->assertOk()->json('data.groups'))->keyBy('key');

        expect($groups->keys()->all())->toBe(['forms'])
            ->and(collect($groups['forms']['items'])->pluck('id')->all())->toBe([$registrationForm->id])
            ->and(collect($groups['forms']['items'])->pluck('id')->all())->not->toContain($ordinaryForm->id);
    });

    test('excludes archived and soft-deleted records and returns localized title with alt in both locales', function (): void {
        $tenant = Tenant::query()->firstOrFail();
        $admin = makeAdminUser($tenant);

        $liveInstType = InstitutionType::factory()->create(['title' => ['lt' => 'Senatas', 'en' => 'Senate']]);
        $archivedInstType = InstitutionType::factory()->create(['archived_at' => now()]);
        $trashedInstType = InstitutionType::factory()->create();
        $trashedInstType->delete();

        $liveDutyType = DutyType::factory()->create(['title' => ['lt' => 'Pirmininkas', 'en' => 'Chair']]);
        $archivedDutyType = DutyType::factory()->create(['archived_at' => now()]);
        $trashedDutyType = DutyType::factory()->create();
        $trashedDutyType->delete();

        $liveEventType = EventType::factory()->create(['name' => ['lt' => 'Mokymai', 'en' => 'Training']]);
        $trashedEventType = EventType::factory()->create();
        $trashedEventType->delete();

        $liveTag = Tag::factory()->create(['name' => ['lt' => 'Studijos', 'en' => 'Studies']]);
        $sameNameTag = Tag::factory()->create(['name' => ['lt' => 'VU SA', 'en' => 'VU SA']]);
        $trashedTag = Tag::factory()->create();
        $trashedTag->delete();

        $resourceCategory = ResourceCategory::factory()->create(['name' => ['lt' => 'Technika', 'en' => 'Equipment']]);
        $problemCategory = ProblemCategory::factory()->create(['name' => ['lt' => 'Tvarkaraščiai', 'en' => 'Schedules']]);

        $liveProgram = StudyProgram::factory()->forTenant($tenant)->create(['name' => ['lt' => 'Teisė', 'en' => 'Law']]);
        $archivedProgram = StudyProgram::factory()->forTenant($tenant)->archived()->create();
        $trashedProgram = StudyProgram::factory()->forTenant($tenant)->create();
        $trashedProgram->delete();

        $liveForm = Form::factory()->for($tenant)->create(['name' => ['lt' => 'Apklausa', 'en' => 'Survey']]);
        $trashedForm = Form::factory()->for($tenant)->create();
        $trashedForm->delete();

        $role = Role::factory()->create(['title' => ['lt' => 'Redaktorius', 'en' => 'Editor']]);
        $mailingList = MailingList::factory()->for($tenant)->create(['display_name' => 'Biuras', 'address' => 'biuras@konf.vusa.lt']);

        app()->setLocale('lt');
        $ltGroups = collect(asUser($admin)->getJson(route('api.v1.admin.commandPalette.records'))
            ->assertOk()->json('data.groups'))->keyBy('key');

        expect(collect($ltGroups['institutionTypes']['items'])->pluck('id')->all())
            ->toContain((string) $liveInstType->id)
            ->not->toContain((string) $archivedInstType->id, (string) $trashedInstType->id)
            ->and(collect($ltGroups['dutyTypes']['items'])->pluck('id')->all())
            ->toContain((string) $liveDutyType->id)
            ->not->toContain((string) $archivedDutyType->id, (string) $trashedDutyType->id)
            ->and(collect($ltGroups['eventTypes']['items'])->pluck('id')->all())
            ->toContain((string) $liveEventType->id)
            ->not->toContain((string) $trashedEventType->id)
            ->and(collect($ltGroups['tags']['items'])->pluck('id')->all())
            ->toContain((string) $liveTag->id)
            ->not->toContain((string) $trashedTag->id)
            ->and(collect($ltGroups['studyPrograms']['items'])->pluck('id')->all())
            ->toContain($liveProgram->id)
            ->not->toContain($archivedProgram->id, $trashedProgram->id)
            ->and(collect($ltGroups['forms']['items'])->pluck('id')->all())
            ->toContain($liveForm->id)
            ->not->toContain($trashedForm->id);

        expect(collect($ltGroups['tags']['items'])->firstWhere('id', (string) $liveTag->id))->toBe([
            'id' => (string) $liveTag->id,
            'title' => 'Studijos',
            'alt' => 'Studies',
            'url' => route('tags.index', ['edit' => $liveTag->id], false),
        ])->and(collect($ltGroups['tags']['items'])->firstWhere('id', (string) $sameNameTag->id)['alt'])->toBeNull()
            ->and(collect($ltGroups['resourceCategories']['items'])->firstWhere('id', (string) $resourceCategory->id))->toBe([
                'id' => (string) $resourceCategory->id,
                'title' => 'Technika',
                'alt' => 'Equipment',
                'url' => route('resourceCategories.index', absolute: false),
            ])->and(collect($ltGroups['problemCategories']['items'])->firstWhere('id', (string) $problemCategory->id))->toBe([
                'id' => (string) $problemCategory->id,
                'title' => 'Tvarkaraščiai',
                'alt' => 'Schedules',
                'url' => route('problemCategories.index', absolute: false),
            ])->and(collect($ltGroups['roles']['items'])->firstWhere('id', $role->id))->toBe([
                'id' => $role->id,
                'title' => 'Redaktorius',
                'alt' => 'Editor',
                'url' => route('responsibilities.show', $role, false),
            ])->and(collect($ltGroups['mailingLists']['items'])->firstWhere('id', $mailingList->id))->toBe([
                'id' => $mailingList->id,
                'title' => 'Biuras',
                'alt' => 'biuras@konf.vusa.lt',
                'url' => route('mailingLists.show', $mailingList, false),
            ])->and(collect($ltGroups['tenants']['items'])->firstWhere('id', (string) $tenant->id))->toBe([
                'id' => (string) $tenant->id,
                'title' => $tenant->fullname,
                'alt' => $tenant->shortname !== $tenant->fullname ? $tenant->shortname : null,
                'url' => route('tenants.edit', $tenant, false),
            ]);

        // In English, title flips to en and alt carries lt so both remain searchable.
        app()->setLocale('en');
        $enGroups = collect(asUser($admin)->getJson(route('api.v1.admin.commandPalette.records'))
            ->assertOk()->json('data.groups'))->keyBy('key');

        expect(collect($enGroups['institutionTypes']['items'])->firstWhere('id', (string) $liveInstType->id))
            ->toMatchArray(['title' => 'Senate', 'alt' => 'Senatas', 'url' => route('institutionTypes.show', $liveInstType, false)])
            ->and(collect($enGroups['dutyTypes']['items'])->firstWhere('id', (string) $liveDutyType->id))
            ->toMatchArray(['title' => 'Chair', 'alt' => 'Pirmininkas', 'url' => route('dutyTypes.show', $liveDutyType, false)])
            ->and(collect($enGroups['forms']['items'])->firstWhere('id', $liveForm->id))
            ->toMatchArray(['title' => 'Survey', 'alt' => 'Apklausa', 'url' => route('forms.show', $liveForm, false)]);

        // Every returned destination opens for the actor (never a 403 or 404).
        $sampleUrls = [
            collect($ltGroups['institutionTypes']['items'])->firstWhere('id', (string) $liveInstType->id)['url'],
            collect($ltGroups['dutyTypes']['items'])->firstWhere('id', (string) $liveDutyType->id)['url'],
            collect($ltGroups['eventTypes']['items'])->firstWhere('id', (string) $liveEventType->id)['url'],
            collect($ltGroups['tags']['items'])->firstWhere('id', (string) $liveTag->id)['url'],
            collect($ltGroups['resourceCategories']['items'])->firstWhere('id', (string) $resourceCategory->id)['url'],
            collect($ltGroups['problemCategories']['items'])->firstWhere('id', (string) $problemCategory->id)['url'],
            collect($ltGroups['studyPrograms']['items'])->firstWhere('id', $liveProgram->id)['url'],
            collect($ltGroups['forms']['items'])->firstWhere('id', $liveForm->id)['url'],
            collect($ltGroups['roles']['items'])->firstWhere('id', $role->id)['url'],
            collect($ltGroups['tenants']['items'])->firstWhere('id', (string) $tenant->id)['url'],
            collect($ltGroups['mailingLists']['items'])->firstWhere('id', $mailingList->id)['url'],
        ];

        foreach ($sampleUrls as $url) {
            asUser($admin)->get($url)->assertOk();
        }
    });

    test('read-only tag viewers get the tags index URL instead of an edit query link', function (): void {
        $tenant = Tenant::query()->firstOrFail();
        $tag = Tag::factory()->create(['name' => ['lt' => 'Naujienos', 'en' => 'News']]);
        $reader = makeTenantUserWithPermissions(['tags.read.*'], $tenant);

        $tags = collect(asUser($reader)->getJson(route('api.v1.admin.commandPalette.records'))
            ->assertOk()->json('data.groups'))->firstWhere('key', 'tags')['items'];

        expect(collect($tags)->firstWhere('id', (string) $tag->id)['url'])
            ->toBe(route('tags.index', absolute: false));
    });
});
