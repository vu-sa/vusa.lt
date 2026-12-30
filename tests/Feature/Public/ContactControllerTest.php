<?php

use App\Actions\GenerateInstitutionAlias;
use App\Actions\Media\AddImageMedia;
use App\Enums\TenantType;
use App\Models\Duty;
use App\Models\DutyType;
use App\Models\Institution;
use App\Models\InstitutionType;
use App\Models\Pivots\Dutiable;
use App\Models\StudyProgram;
use App\Models\Tenant;
use App\Models\User;
use App\Services\SystemDutyTypes;
use App\Settings\AtstovavimasSettings;
use App\Settings\DutyTypeSettings;
use App\Support\LocalizedRouteSlugs;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

test('institution contact URLs follow deactivation and reactivation', function (string $routeName, string $locale): void {
    $institution = Institution::factory()->create([
        'tenant_id' => Tenant::main()->id,
        'alias' => 'visibility-test',
        'is_active' => true,
        'name' => ['lt' => 'Matoma institucija', 'en' => 'Visible institution'],
    ]);
    $url = LocalizedRouteSlugs::route($routeName, [
        'subdomain' => 'www', 'lang' => $locale,
        'institution' => $routeName === 'contacts.alias' ? $institution->alias : $institution->id,
    ], $locale);

    $this->get($url)->assertOk();

    $institution->forceFill(['archived_at' => now()])->save();
    $this->get($url)->assertNotFound();

    $institution->forceFill(['archived_at' => null])->save();
    $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Public/Contacts/ShowInstitution')
        ->where('institution.id', $institution->id)
    );
})->with(['id' => 'contacts.institution', 'alias' => 'contacts.alias'])->with(['lt', 'en']);

test('logging in does not expose inactive public institution pages', function (): void {
    $tenant = Tenant::main();
    $institution = Institution::factory()->archived()->create(['tenant_id' => $tenant->id]);

    asUser(makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $tenant))
        ->get(route('contacts.institution', ['subdomain' => 'www', 'lang' => 'lt', 'institution' => $institution->id]))
        ->assertNotFound();
});

test('duty type contact URLs follow the primary institution visibility', function (string $subdomain, string $locale): void {
    $tenant = $subdomain === 'www' ? Tenant::main() : Tenant::where('alias', $subdomain)->firstOrFail();
    $alias = $tenant->isMain() ? GenerateInstitutionAlias::CENTRAL_OFFICE_ALIAS : $tenant->alias;
    $institution = Institution::where('alias', $alias)->first()
        ?? Institution::factory()->create([
            'tenant_id' => $tenant->id,
            'alias' => $alias,
            'name' => ['lt' => 'Padalinio institucija', 'en' => 'Unit institution'],
        ]);
    $institution->forceFill(['archived_at' => null])->save();
    $type = DutyType::firstOrCreate(['id' => 6], ['title' => ['lt' => 'Koordinatoriai', 'en' => 'Coordinators']]);
    $settings = app(DutyTypeSettings::class);
    $settings->coordinator_type_id = $type->id;
    $settings->save();
    app(SystemDutyTypes::class)->flush();
    $url = LocalizedRouteSlugs::route('contacts.dutyType', ['subdomain' => $subdomain, 'lang' => $locale, 'type' => 'koordinatoriai'], $locale);

    $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Public/Contacts/ShowInstitution')
        ->where('institution.id', $institution->id)
    );
    $institution->forceFill(['archived_at' => now()])->save();
    $this->get($url)->assertNotFound();
    $institution->forceFill(['archived_at' => null])->save();
    $this->get($url)->assertOk();
})->with(['www', 'mif'])->with(['lt', 'en']);

test('padaliniai category lists only active institutions and reflects reactivation', function (): void {
    $tenant = Tenant::where('type', TenantType::Padalinys)->firstOrFail();
    $type = InstitutionType::where('slug', 'padaliniai')->firstOrFail();
    $active = Institution::factory()->create(['tenant_id' => $tenant->id]);
    $inactive = Institution::factory()->archived()->create(['tenant_id' => $tenant->id]);
    $active->types()->attach($type);
    $inactive->types()->attach($type);
    $url = route('contacts.category', ['subdomain' => 'www', 'lang' => 'lt', 'type' => $type->slug]);

    $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Public/Contacts/ShowContactCategory')
        ->where('institutions', fn ($institutions) => collect($institutions)->pluck('id')->contains($active->id)
            && ! collect($institutions)->pluck('id')->contains($inactive->id))
    );

    $inactive->forceFill(['archived_at' => null])->save();
    $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('institutions', fn ($institutions) => collect($institutions)->pluck('id')->contains($inactive->id))
    );
});

test('padaliniai category provides institution photos and preserves the logo fallback', function (string $locale): void {
    Storage::fake('spatieMediaLibrary');
    $tenant = Tenant::where('type', TenantType::Padalinys)->firstOrFail();
    $type = InstitutionType::where('slug', 'padaliniai')->firstOrFail();
    $institution = Institution::factory()->for($tenant)->create();
    $institution->types()->attach($type);
    app(AddImageMedia::class)->execute($institution, UploadedFile::fake()->image('team.jpg'), 'image');
    $institution->getFirstMedia('image')->setCustomProperty('focal_point', '40% 60%')->save();
    $photo = $institution->fresh()->imageData('image');

    $withoutPhoto = Institution::factory()->for($tenant)->create([
        'is_active' => true,
        'logo_url' => '/images/unit-logo.svg',
    ]);
    $withoutPhoto->types()->attach($type);

    $url = LocalizedRouteSlugs::route('contacts.category', [
        'subdomain' => 'www', 'lang' => $locale, 'type' => $type->slug,
    ], $locale);

    $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Public/Contacts/ShowContactCategory')
        ->where('institutions', function ($institutions) use ($institution, $withoutPhoto, $photo): bool {
            $withPhoto = collect($institutions)->firstWhere('id', $institution->id);
            $fallback = collect($institutions)->firstWhere('id', $withoutPhoto->id);

            expect($withPhoto)->toHaveKey('image_url', $photo['url'])
                ->toHaveKey('image_media', $photo)
                ->not->toHaveKey('media')
                ->and($fallback)->toHaveKey('image_url', null)
                ->toHaveKey('image_media', null)
                ->toHaveKey('logo_url', '/images/unit-logo.svg');

            return true;
        })
    );
})->with(['lt', 'en']);

test('an institution provides its image in public props', function (): void {
    Storage::fake('spatieMediaLibrary');
    $tenant = Tenant::main();
    $institution = Institution::factory()->create([
        'tenant_id' => $tenant->id,
        'is_active' => true,
    ]);
    app(AddImageMedia::class)->execute($institution, UploadedFile::fake()->image('sabas.jpg'), 'image');
    $institution->getFirstMedia('image')->setCustomProperty('focal_point', '40% 60%')->save();
    $tenant->update(['primary_institution_id' => $institution->id]);

    $fullUrl = $institution->fresh()->imageData('image')['url'];
    $thumbUrl = $institution->fresh()->imageData('image')['thumb'];

    $this->get(route('contacts.institution', ['subdomain' => 'www', 'lang' => 'lt', 'institution' => $institution->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('institution.image_url', $fullUrl)
            ->missing('institution.media')
            ->where('tenants', fn ($tenants) => collect($tenants)->firstWhere('id', $tenant->id)['primary_institution']['image_url'] === $thumbUrl)
        );
});

test('an institution’s old alias redirects to its current address in the visitor’s language', function (string $locale): void {
    $tenant = Tenant::query()->where('alias', 'mif')->firstOrFail();
    $institution = Institution::factory()->for($tenant)->create(['alias' => 'senas-adresas']);
    $institution->update(['alias' => 'naujas-adresas']);

    $oldUrl = LocalizedRouteSlugs::route('contacts.alias', ['subdomain' => 'www', 'institution' => 'senas-adresas'], $locale);

    $this->get($oldUrl)->assertMovedPermanently()->assertRedirect($institution->publicUrl($locale));
    $this->get($institution->publicUrl($locale))->assertOk();
})->with(['lt', 'en']);

test('an old alias opened from another unit’s menu leaves for the new address with a full page load', function (): void {
    $institution = Institution::factory()->for(Tenant::main())->create(['alias' => 'senas-adresas']);
    $institution->update(['alias' => 'naujas-adresas']);

    $url = LocalizedRouteSlugs::route('contacts.alias', ['subdomain' => 'mif', 'institution' => 'senas-adresas'], 'lt');

    // A 301 to another subdomain is blocked by the browser when the visit is a fetch.
    $this->withHeaders(['X-Inertia' => 'true'])->get($url)
        ->assertConflict()
        ->assertHeader('X-Inertia-Location', $institution->publicUrl('lt'));
});

test('an alias no institution ever held alone is not found', function (): void {
    $url = LocalizedRouteSlugs::route('contacts.alias', ['subdomain' => 'www', 'institution' => 'padalinio-studentu-atstovai-8'], 'lt');

    $this->get($url)->assertNotFound();
});

test('an institution id in the alias position still opens the institution', function (): void {
    $institution = Institution::factory()->create(['tenant_id' => Tenant::main()->id]);
    $url = LocalizedRouteSlugs::route('contacts.alias', ['subdomain' => 'www', 'institution' => $institution->id], 'lt');

    $this->get($url)->assertRedirect(LocalizedRouteSlugs::route('contacts.institution', ['subdomain' => 'www', 'institution' => $institution->id], 'lt'));
});

test('public contacts omit internal tenant and source-term ids from duty pivots', function (): void {
    $institution = Institution::factory()->for(Tenant::main())->create();
    $sourceDuty = Duty::factory()->for($institution)->create();
    $targetDuty = Duty::factory()->for($institution)->create();
    $sourceDuty->exOfficioTargetDuties()->attach($targetDuty);
    $holder = User::factory()->create();
    $source = Dutiable::factory()->forDuty($sourceDuty)->forUser($holder)->create([
        'start_date' => today()->subMonth()->toDateString(), 'end_date' => null,
    ]);
    $source->derivedDutiables()->sole()->update(['tenant_id' => $institution->tenant_id]);

    $this->get(route('contacts.institution', ['subdomain' => 'www', 'lang' => 'lt', 'institution' => $institution->id]))
        ->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('contacts', 1)
        ->has('contacts.0.duties', 2)
        ->missing('contacts.0.duties.0.pivot.tenant_id')
        ->missing('contacts.0.duties.0.pivot.via_dutiable_id')
        ->missing('contacts.0.duties.1.pivot.tenant_id')
        ->missing('contacts.0.duties.1.pivot.via_dutiable_id'));
});

test('programmes, clubs and projects are shown as full institutions with their descriptions', function (): void {
    $type = InstitutionType::query()->where('slug', 'pkp')->firstOrFail();
    $tenant = Tenant::factory()->create(['type' => TenantType::Pkp]);
    $institution = Institution::factory()->for($tenant)->create(['description' => ['lt' => '<p>Klubo aprašymas</p>', 'en' => '<p>About the club</p>']]);
    $institution->types()->attach($type);

    $this->get(route('contacts.category', ['subdomain' => 'www', 'lang' => 'lt', 'type' => 'pkp']))
        ->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Public/Contacts/ShowContactCategory')
        ->where('activeTab', 'pkp')
        ->where('institutions', function ($institutions) use ($institution, $tenant): bool {
            $row = collect($institutions)->firstWhere('id', $institution->id);

            return $row['description'] === '<p>Klubo aprašymas</p>' && $row['tenant']['id'] === $tenant->id;
        }));
});

test('student representative listings send only the card fields of current holders', function (): void {
    $type = InstitutionType::factory()->create(['slug' => 'atstovu-organas']);
    $institution = Institution::factory()->for(Tenant::main())->create();
    $institution->types()->attach($type);
    $duty = Duty::factory()->for($institution)->create(['email' => null]);
    $holder = User::factory()->create(['email' => 'holder@example.com', 'phone' => '+37060000000', 'facebook_url' => 'https://facebook.com/holder']);
    Dutiable::factory()->forDuty($duty)->forUser($holder)->create([
        'start_date' => today()->subMonth()->toDateString(),
        'end_date' => null,
        'additional_email' => 'term@example.com',
        'study_program_note' => 'Vidinė pastaba',
    ]);
    $former = User::factory()->create(['name' => 'Former Holder']);
    Dutiable::factory()->forDuty($duty)->forUser($former)->create([
        'start_date' => today()->subYears(2)->toDateString(),
        'end_date' => today()->subYear()->toDateString(),
    ]);

    $this->get(route('contacts.category', ['subdomain' => 'www', 'lang' => 'lt', 'type' => $type->slug]))
        ->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Public/Contacts/ShowStudentReps')
        ->has('types.0.institutions.0', fn (Assert $row) => $row->where('governance_scope', 'vu')->hasAll(['id', 'name', 'alias', 'tenant', 'representatives']))
        ->has('types.0.institutions.0.representatives', 1, fn (Assert $person) => $person
            ->where('id', (string) $holder->id)
            ->where('name', $holder->name)
            ->where('email', 'term@example.com')
            ->whereType('photo', 'string|null')
            ->whereType('focal_point', 'string|null')));
});

test('VU SA\'s own bodies carry their scope to the listing and the directory', function (): void {
    $type = InstitutionType::factory()->create(['slug' => 'savas-organas', 'extra_attributes' => ['governance_scope' => 'vusa']]);
    Institution::factory()->for(Tenant::main())->create()->types()->attach($type);

    $this->get(route('contacts.category', ['subdomain' => 'www', 'lang' => 'lt', 'type' => $type->slug]))
        ->assertOk()->assertInertia(fn (Assert $page) => $page->where('types.0.institutions.0.governance_scope', 'vusa'));

    $this->get(route('contacts', ['subdomain' => 'www', 'lang' => 'lt']))
        ->assertOk()->assertInertia(fn (Assert $page) => $page->where('institutionTypes', fn ($types): bool => collect($types)->firstWhere('slug', 'savas-organas')['governance_scope'] === 'vusa'));
});

describe('unit filter of representative bodies', function (): void {
    beforeEach(function (): void {
        $this->type = InstitutionType::factory()->create(['slug' => 'atstovu-organas']);
        $this->unit = Tenant::where('alias', 'mif')->firstOrFail();

        foreach (['Centrinis organas' => Tenant::main(), 'MIF organas' => $this->unit] as $name => $tenant) {
            Institution::factory()->for($tenant)->create(['name' => ['lt' => $name, 'en' => $name]])
                ->types()->attach($this->type);
        }
    });

    test('opens on the site\'s own default and follows the chosen unit', function (string $subdomain, array $query, ?string $unit, array $names): void {
        $this->get(route('contacts.category', ['subdomain' => $subdomain, 'lang' => 'lt', 'type' => $this->type->slug, ...$query]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('unit', $unit)
                ->where('types.0.institutions', fn ($institutions): bool => collect($institutions)->pluck('name')->all() === $names));
    })->with([
        'www lists every unit' => ['www', [], null, ['Centrinis organas', 'MIF organas']],
        'a unit site lists its own' => ['mif', [], 'mif', ['MIF organas']],
        'one unit chosen on www' => ['www', ['padalinys' => 'mif'], 'mif', ['MIF organas']],
        'every unit chosen on a unit site' => ['mif', ['padalinys' => 'visi'], null, ['Centrinis organas', 'MIF organas']],
        'an unknown unit falls back to the default' => ['mif', ['padalinys' => 'nera-tokio'], 'mif', ['MIF organas']],
        'an old link to every unit' => ['mif', ['all' => '1'], null, ['Centrinis organas', 'MIF organas']],
        'an old link to the central bodies' => ['www', ['all' => '0'], 'vusa', ['Centrinis organas']],
    ]);

    test('the student representatives page filters the same way', function (): void {
        app(AtstovavimasSettings::class)->fill(['student_rep_root_type_id' => $this->type->id])->save();
        AtstovavimasSettings::clearStudentRepTypeCache();

        $this->get(route('contacts.studentRepresentatives', ['subdomain' => 'www', 'lang' => 'lt', 'padalinys' => 'mif']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('activeTab', 'student-representatives')
                ->where('unit', 'mif')
                ->has('types.0.institutions', 1));
    });

    test('a tab leads to every root type with more than one body and stays on the site', function (): void {
        $single = InstitutionType::factory()->create(['slug' => 'vienintelis']);
        Institution::factory()->for(Tenant::main())->create()->types()->attach($single);

        $this->get(route('contacts', ['subdomain' => 'mif', 'lang' => 'lt']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('activeTab', 'all')
                ->where('tabs.0.key', 'all')
                ->where('tabs', function ($tabs): bool {
                    $tab = collect($tabs)->firstWhere('key', 'atstovu-organas');

                    return $tab !== null
                        && str_contains((string) $tab['href'], '//mif.')
                        && ! collect($tabs)->contains('key', 'vienintelis');
                }));
    });
});

describe('board tab', function (): void {
    beforeEach(function (): void {
        $this->unit = Tenant::where('alias', 'mif')->firstOrFail();
        $this->office = Institution::where('alias', 'mif')->first()
            ?? Institution::factory()->create(['tenant_id' => $this->unit->id, 'alias' => 'mif']);
        $this->office->forceFill(['archived_at' => null])->save();
        $this->boardType = InstitutionType::factory()->create();
        app(DutyTypeSettings::class)->fill(['board_institution_type_id' => $this->boardType->id])->save();
        $this->boardUrl = route('contacts.board', ['subdomain' => 'mif', 'lang' => 'lt']);
    });

    test('lists the board on the padalinys page and links to its own page', function (): void {
        $subtype = InstitutionType::factory()->create(['parent_id' => $this->boardType->id]);
        $board = Institution::factory()->create(['tenant_id' => $this->unit->id, 'alias' => 'mif-taryba']);
        $board->types()->attach($subtype);
        $member = User::factory()->create();
        Duty::factory()->create(['institution_id' => $board->id])->users()->attach($member, ['start_date' => now()->subDay()]);

        $this->get($this->boardUrl)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Public/Contacts/ShowInstitution')
            ->where('institution.id', $this->office->id)
            ->where('activeDutyTypeTab', 'valdyba')
            ->where('dutyTypeTabs', fn ($tabs) => collect($tabs)->last()['slug'] === 'valdyba')
            ->has('contacts', 1)
            ->where('contacts.0.id', $member->id)
            ->where('board.url', $board->publicUrl('lt'))
        );

        $this->get(route('contacts.alias', ['subdomain' => 'mif', 'lang' => 'lt', 'institution' => 'mif-taryba']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('dutyTypeTabs', [])->where('board', null));
    });

    test('is missing without an active board', function (): void {
        Institution::factory()->archived()->create(['tenant_id' => $this->unit->id])->types()->attach($this->boardType);

        $this->get($this->boardUrl)->assertNotFound();
        $this->get(route('contacts.alias', ['subdomain' => 'mif', 'lang' => 'lt', 'institution' => 'mif']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('dutyTypeTabs', fn ($tabs) => collect($tabs)->pluck('slug')->doesntContain('valdyba')));
    });
});

test('the curator page lists both mentoring languages in every locale', function (string $locale): void {
    $tenant = Tenant::where('alias', 'mif')->firstOrFail();
    $institution = Institution::firstOrCreate(['alias' => $tenant->alias], [
        'tenant_id' => $tenant->id,
        'name' => ['lt' => 'Padalinys', 'en' => 'Unit'],
        'is_active' => true,
    ]);
    $institution->forceFill(['archived_at' => null])->save();
    $curator = DutyType::factory()->create();
    $child = DutyType::factory()->create(['parent_id' => $curator->id]);
    $settings = app(DutyTypeSettings::class);
    $settings->curator_type_id = $curator->id;
    $settings->save();
    app(SystemDutyTypes::class)->flush();

    $programme = StudyProgram::factory()->for($tenant)->create(['degree' => 'BA', 'languages' => ['lt']]);
    $duty = Duty::factory()->for($institution)->create();
    $duty->types()->attach($child);
    $lithuanian = Dutiable::factory()->forDuty($duty)->active()->withStudyProgram($programme)->create();
    $english = Dutiable::factory()->forDuty($duty)->active()->withStudyProgram($programme)->create(['languages' => ['en']]);

    Dutiable::factory()->forDuty($duty)->forUser($lithuanian->user)->create([
        'start_date' => today(), 'end_date' => null, 'study_program_ids' => [],
        'study_degrees' => ['MA'], 'languages' => ['en'],
    ]);

    $parameters = ['subdomain' => 'mif', 'type' => 'kuratoriai'];
    $this->get(LocalizedRouteSlugs::route('contacts.dutyType', $parameters, $locale))
        ->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('otherLangURL', LocalizedRouteSlugs::route('contacts.dutyType', $parameters, $locale === 'lt' ? 'en' : 'lt'))
        ->has('curatorSections', 2)
        ->where('curatorSections.0.key', 'program:'.$programme->id)
        ->where('curatorSections.1.people', [['contact_id' => $lithuanian->dutiable_id, 'languages' => ['en']]])
        ->where('contacts', function ($contacts) use ($lithuanian, $english): bool {
            $byId = collect($contacts)->keyBy('id');

            return data_get($byId, $lithuanian->dutiable_id.'.duties.0.languages') === ['lt', 'en']
                && data_get($byId, $lithuanian->dutiable_id.'.duties.0.pivot.study_degrees') === ['MA']
                && count(data_get($byId, $lithuanian->dutiable_id.'.duties')) === 1
                && data_get($byId, $english->dutiable_id.'.duties.0.languages') === ['en'];
        }));
})->with(['lt', 'en']);

describe('integration coordinators and English mentors', function (): void {
    beforeEach(function (): void {
        $tenant = Tenant::where('alias', 'mif')->firstOrFail();
        $this->institution = Institution::firstOrCreate(['alias' => $tenant->alias], [
            'tenant_id' => $tenant->id, 'name' => ['lt' => 'Padalinys', 'en' => 'Unit'], 'is_active' => true,
        ]);
        $this->institution->forceFill(['archived_at' => null])->save();
        $this->institution->duties()->get()->each->delete();

        $this->coordinator = DutyType::factory()->create();
        $this->leader = DutyType::factory()->create(['parent_id' => $this->coordinator->id]);
        $this->integration = DutyType::factory()->create(['parent_id' => $this->coordinator->id]);
        $this->curator = DutyType::factory()->create();
        app(DutyTypeSettings::class)->fill([
            'coordinator_type_id' => $this->coordinator->id,
            'curator_type_id' => $this->curator->id,
            'integration_coordinator_type_id' => $this->integration->id,
        ])->save();
        app(SystemDutyTypes::class)->flush();

        $this->holder = function (DutyType $type, int $order, array $name, ?array $languages = null): string {
            $duty = Duty::factory()->for($this->institution)->create(['name' => $name, 'order' => $order]);
            $duty->types()->attach($type);

            return Dutiable::factory()->forDuty($duty)->active()->create(['languages' => $languages, 'study_program_ids' => []])->dutiable_id;
        };
    });

    test('the integration coordinator leads the curators page and the leader still opens the full list', function (): void {
        $english = ($this->holder)($this->curator, 0, ['lt' => 'Mentorius', 'en' => 'VU SR Mentor'], ['en']);
        $curator = ($this->holder)($this->curator, 1, ['lt' => 'Kuratorius', 'en' => 'Curator'], ['lt']);
        $both = ($this->holder)($this->curator, 2, ['lt' => 'Kuratorius', 'en' => 'Curator'], ['lt', 'en']);
        $coordinator = ($this->holder)($this->coordinator, 3, ['lt' => 'Koordinatorius', 'en' => 'Coordinator']);
        $lead = ($this->holder)($this->integration, 4, ['lt' => 'Integracijos koordinatorius', 'en' => 'Integration coordinator']);
        $leader = ($this->holder)($this->leader, 5, ['lt' => 'Pirmininkas', 'en' => 'Chair']);
        Storage::fake('spatieMediaLibrary');
        $term = Dutiable::query()->where('dutiable_id', $lead)->sole();
        $termPhoto = setPersonPhoto($term, 'photo');
        $curatorLeadPhoto = setPersonPhoto($term, 'curator_lead_photo');

        $this->get(LocalizedRouteSlugs::route('contacts.dutyType', ['subdomain' => 'mif', 'type' => 'kuratoriai'], 'lt'))
            ->assertOk()->assertInertia(fn (Assert $page) => $page
            ->has('curatorLeads', 1)
            ->where('curatorLeads.0.id', $lead)
            ->where('curatorLeads.0.duties.0.pivot.photo_media.id', $curatorLeadPhoto->id)
            ->where('curatorLeads.0.duties.0.pivot.additional_photo', $term->fresh()->imageData('curator_lead_photo')['thumb'])
            ->has('contacts', 3)
            ->where('activeDutyTypeTab', 'kuratoriai'));

        $this->get(LocalizedRouteSlugs::route('contacts.dutyType', ['subdomain' => 'mif', 'type' => 'koordinatoriai'], 'lt'))
            ->assertInertia(fn (Assert $page) => $page->where('curatorLeads', [])->has('contacts', 3));

        $this->get(route('contacts.institution', ['subdomain' => 'www', 'lang' => 'lt', 'institution' => $this->institution->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('contacts', fn ($contacts): bool => collect($contacts)->pluck('id')->all() === [$leader, $lead, $coordinator, $curator, $both, $english])
                ->where('contacts.1.duties.0.pivot.photo_media.id', $termPhoto->id)
                ->where('contacts.3.duties.0.name', 'Kuratorius')
                ->where('contacts.5.duties.0.name', 'VU SR Mentor')
                ->where('contacts.5.duties.0.name_locale', 'en'));
    });

    test('an English mentor without an English duty name keeps the stored one', function (): void {
        ($this->holder)($this->curator, 0, ['lt' => 'Kuratorius'], ['en']);

        $this->get(route('contacts.institution', ['subdomain' => 'www', 'lang' => 'lt', 'institution' => $this->institution->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('contacts.0.duties.0.name', 'Kuratorius')
                ->where('contacts.0.duties.0.name_locale', null));
    });

    test('an integration coordinator alone opens no curators tab or page of their own', function (): void {
        ($this->holder)($this->integration, 0, ['lt' => 'Integracijos koordinatorius']);

        $this->get(route('contacts.institution', ['subdomain' => 'www', 'lang' => 'lt', 'institution' => $this->institution->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('dutyTypeTabs', fn ($tabs): bool => ! collect($tabs)->pluck('slug')->contains('kuratoriai')));
        $this->get('https://mif.'.config('vusa.domain', 'vusa.test').'/lt/kontaktai/integration_coordinator')->assertNotFound();
    });
});

test('legacy mentor contact links permanently redirect to curators', function (string $subdomain, string $locale, string $segment): void {
    $canonical = LocalizedRouteSlugs::route('contacts.dutyType', ['subdomain' => $subdomain, 'type' => 'kuratoriai'], $locale);
    $path = '/'.LocalizedRouteSlugs::slug('contactsString', $locale).'/kuratoriai';
    $legacy = str_replace($path, '/'.$segment.'/mentors', $canonical);

    $this->get($legacy.'?q=test')->assertStatus(301)->assertRedirect($canonical.'?q=test');
})->with(['www', 'mif'])->with(['lt', 'en'])->with(['kontaktai', 'contacts']);
