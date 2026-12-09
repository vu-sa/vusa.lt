<?php

use App\Enums\AgendaItemTemplate;
use App\Enums\AgendaItemType;
use App\Models\Calendar;
use App\Models\Institution;
use App\Models\InstitutionType;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\Tenant;
use App\Models\Vote;
use App\Services\MeetingCompletionService;
use App\Settings\MeetingSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Scout\EngineManager;
use Laravel\Scout\Engines\NullEngine;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->where('alias', 'vusa')->firstOrFail();
    $this->type = InstitutionType::factory()->create(['extra_attributes' => ['agenda_template' => 'pak']]);
    $this->institution = Institution::factory()->for($this->tenant)->create();
    $this->institution->types()->attach($this->type);
    $this->meeting = Meeting::factory()->create(['start_time' => now()->addDay()]);
    $this->meeting->institutions()->attach($this->institution);
    $this->editor = makeTenantUserWithRole('Komunikacijos koordinatorius', $this->tenant);
    $this->pakData = [
        'procedure' => 'attestation',
        'position' => 'associate_professor',
        'full_name' => 'Žydrūnė Šimkūnaitė-Ąžuolienė',
        'student_opinion' => 'Nevieša studentų nuomonė dėl kandidatūros',
        'student_grounds' => 'Nevieši studentų argumentai dėl kandidatūros',
        'evaluation_form_notes' => 'Neviešos vertinimo formos pastabos',
        'other_members_arguments' => 'Nevieši komisijos narių argumentai',
    ];
});

test('bulk creation templates rows with template data and keeps title-only rows plain', function (): void {
    asUser($this->editor)->post(route('agendaItems.store'), [
        'meeting_id' => $this->meeting->id,
        'agendaItemTitles' => [null, 'Darbotvarkės juodraštis'],
        'templateData' => [$this->pakData, null],
        'privateFlags' => [false, false],
    ])->assertRedirect()->assertSessionHasNoErrors();

    [$item, $draft] = $this->meeting->agendaItems()->orderBy('order')->get();
    expect($item->template)->toBe(AgendaItemTemplate::Pak)
        ->and($item->template_data)->toBe($this->pakData)
        ->and($item->is_private)->toBeTrue()
        ->and($draft->template)->toBeNull()
        ->and($draft->is_private)->toBeFalse()
        ->and($draft->getTranslation('title', 'lt'))->toBe('Darbotvarkės juodraštis');
});

test('bulk creation requires the template fields in the same row as the missing title', function (): void {
    asUser($this->editor)->post(route('agendaItems.store'), [
        'meeting_id' => $this->meeting->id,
        'agendaItemTitles' => [null, null],
        'templateData' => [$this->pakData, ['position' => 'professor']],
    ])->assertSessionHasErrors(['templateData.1.procedure', 'templateData.1.full_name'])
        ->assertSessionDoesntHaveErrors(['agendaItemTitles.0', 'templateData.0.full_name']);

    expect($this->meeting->agendaItems()->exists())->toBeFalse();
});

test('meeting creation assigns and validates the template for the selected institution', function (): void {
    $payload = [
        'institution_id' => $this->institution->id,
        'start_time' => now()->addDays(2)->toDateTimeString(),
        'agendaItems' => [['order' => 1, 'is_private' => false, 'template_data' => $this->pakData]],
    ];

    asUser($this->editor)->post(route('meetings.store'), array_replace_recursive($payload, [
        'agendaItems' => [['template_data' => ['position' => 'invalid']]],
    ]))->assertSessionHasErrors('agendaItems.0.template_data.position');

    asUser($this->editor)->post(route('meetings.store'), $payload)
        ->assertRedirect()->assertSessionHasNoErrors();

    $item = $this->institution->meetings()->whereKeyNot($this->meeting->id)->sole()->agendaItems()->sole();
    expect($item->template)->toBe(AgendaItemTemplate::Pak)
        ->and($item->template_data)->toBe($this->pakData)
        ->and($item->is_private)->toBeTrue();
});

test('both creation routes keep ordinary items and their privacy flags in a body with no direct template', function (): void {
    $other = Institution::factory()->for($this->tenant)->create();
    $childType = InstitutionType::factory()->create(['parent_id' => $this->type->id, 'extra_attributes' => null]);
    $other->types()->attach($childType);
    $meeting = Meeting::factory()->create();
    $meeting->institutions()->attach($other);

    asUser($this->editor)->post(route('agendaItems.store'), [
        'meeting_id' => $meeting->id, 'agendaItemTitles' => ['Vidaus klausimas'], 'privateFlags' => [true],
    ])->assertRedirect()->assertSessionHasNoErrors();

    asUser($this->editor)->post(route('meetings.store'), [
        'institution_id' => $other->id,
        'start_time' => now()->addDay()->toDateTimeString(),
        'agendaItems' => [['title' => 'Viešas klausimas', 'order' => 1, 'is_private' => false]],
    ])->assertRedirect()->assertSessionHasNoErrors();

    $bulkItem = $meeting->agendaItems()->sole();
    $wizardItem = $other->meetings()->whereKeyNot($meeting->id)->sole()->agendaItems()->sole();
    expect($bulkItem->template)->toBeNull()
        ->and($bulkItem->is_private)->toBeTrue()
        ->and($wizardItem->template)->toBeNull()
        ->and($wizardItem->is_private)->toBeFalse();
});

test('saving a templated item forces privacy and generates its titles', function (): void {
    $item = AgendaItem::factory()->for($this->meeting)->create([
        'template' => AgendaItemTemplate::Pak, 'template_data' => $this->pakData, 'is_private' => false,
    ]);

    expect($item->is_private)->toBeTrue()
        ->and($item->getTranslations('title'))->toBe(['lt' => 'Žydrūnė Šimkūnaitė-Ąžuolienė — docentas (atestacija)'])
        ->and($item->getTranslations('public_title'))->toMatchArray([
            'lt' => 'Uždaras klausimas', 'en' => 'Closed item',
        ])
        ->and($item->toArray())->not->toHaveKey('template_data')
        ->and($item->toInternalArray())->not->toHaveKey('template_data')
        ->and($item->toFullArray())->not->toHaveKey('template_data')
        ->and($item->fresh()->toSearchableArray())->not->toHaveKey('template_data');
});

test('converting a public item evicts search before persisting the privacy change', function (): void {
    $item = AgendaItem::factory()->for($this->meeting)->create(['is_private' => false]);
    $engine = Mockery::mock(NullEngine::class)->makePartial();
    $engine->shouldReceive('delete')->once()->andThrow(new RuntimeException('Search unavailable'));
    app(EngineManager::class)->extend('typesense', fn () => $engine);
    app(EngineManager::class)->forgetDrivers();

    expect(fn () => $item->update(['template' => AgendaItemTemplate::Pak, 'template_data' => $this->pakData]))
        ->toThrow(RuntimeException::class, 'Search unavailable');

    expect($item->fresh()->is_private)->toBeFalse()
        ->and($item->fresh()->template)->toBeNull();
});

test('updating template data refuses invalid fields', function (string $key, string $value, string $error): void {
    $item = AgendaItem::factory()->for($this->meeting)->create([
        'template' => AgendaItemTemplate::Pak, 'template_data' => $this->pakData,
    ]);

    asUser($this->editor)->patch(route('agendaItems.update', $item), [
        'template_data' => array_replace($this->pakData, [$key => $value]),
    ])->assertSessionHasErrors($error);

    expect($item->fresh()->template_data)->toBe($this->pakData);
})->with([
    'position' => ['position', 'invalid', 'template_data.position'],
    'single word' => ['full_name', 'Jonaitis', 'template_data.full_name'],
    'initials' => ['full_name', 'J. Jonaitis', 'template_data.full_name'],
    'unknown key' => ['extra', 'value', 'template_data'],
]);

test('applying a template ignores the posted title and privacy and clearing removes its data', function (): void {
    $item = AgendaItem::factory()->for($this->meeting)->create(['is_private' => false]);

    asUser($this->editor)->patch(route('agendaItems.update', $item), [
        'template' => 'pak', 'template_data' => $this->pakData, 'title' => 'Rankinis pavadinimas', 'is_private' => false,
    ])->assertRedirect()->assertSessionHasNoErrors();

    $item->refresh();
    expect($item->template)->toBe(AgendaItemTemplate::Pak)
        ->and($item->is_private)->toBeTrue()
        ->and($item->getTranslation('title', 'lt'))->toBe('Žydrūnė Šimkūnaitė-Ąžuolienė — docentas (atestacija)');

    asUser($this->editor)->patch(route('agendaItems.update', $item), ['public_title' => ['lt' => 'Žydrūnės atestacija']])
        ->assertRedirect()->assertSessionHasNoErrors();
    expect($item->fresh()->getTranslation('public_title', 'lt'))->toBe('Uždaras klausimas');

    asUser($this->editor)->patch(route('agendaItems.update', $item), ['template' => null])
        ->assertRedirect()->assertSessionHasNoErrors();

    // A plain item may be published later, so it keeps nothing that names the person.
    $item->refresh();
    expect($item->template)->toBeNull()
        ->and($item->template_data)->toBeNull()
        ->and($item->is_private)->toBeTrue()
        ->and($item->getTranslation('title', 'lt'))->toBe('Uždaras klausimas')
        ->and($item->activitiesAsSubject()->count())->toBeGreaterThan(0)
        ->and($item->activitiesAsSubject()->get()->pluck('properties')->toJson())
        ->not->toContain('Nevieša studentų nuomonė');
});

test('a malformed template value is a validation error', function (): void {
    $item = AgendaItem::factory()->for($this->meeting)->create();

    asUser($this->editor)->patch(route('agendaItems.update', $item), ['template' => ['pak']])
        ->assertSessionHasErrors('template');
});

test('an agenda item cannot be assigned a template its institution does not use', function (): void {
    $this->institution->types()->detach($this->type);
    $item = AgendaItem::factory()->for($this->meeting)->create();

    asUser($this->editor)->patch(route('agendaItems.update', $item), [
        'template' => 'pak', 'template_data' => $this->pakData,
    ])->assertSessionHasErrors('template');

    expect($item->fresh()->template)->toBeNull();
});

test('a templated item stays editable after its institution type drops the template', function (): void {
    $item = AgendaItem::factory()->for($this->meeting)->create(['template' => 'pak', 'template_data' => $this->pakData]);
    $this->type->update(['extra_attributes' => []]);

    asUser($this->editor)->patch(route('agendaItems.update', $item), [
        'template' => 'pak', 'template_data' => [...$this->pakData, 'position' => 'professor'],
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect($item->fresh()->template_data['position'])->toBe('professor');
});

test('public meeting and calendar pages conceal the candidate name and all reasoning', function (): void {
    app(MeetingSettings::class)->fill(['public_meeting_institution_type_ids' => [$this->type->id]])->save();
    AgendaItem::factory()->for($this->meeting)->create([
        'template' => AgendaItemTemplate::Pak, 'template_data' => $this->pakData,
    ]);
    $event = Calendar::factory()->for($this->tenant)->create(['meeting_id' => $this->meeting->id, 'is_draft' => false]);

    foreach ([
        route('publicMeetings.show', ['subdomain' => 'www', 'lang' => 'lt', 'meeting' => $this->meeting]),
        route('calendar.show', [
            'subdomain' => 'www', 'lang' => 'lt', 'year' => $event->date->format('Y'), 'permalink' => $event->getTranslation('permalink', 'lt'),
        ]),
    ] as $url) {
        $this->get($url)->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('meeting.agenda_items.0.title', 'Uždaras klausimas')
                ->missing('meeting.agenda_items.0.template_data')
            )
            ->assertDontSee(array_values(array_diff_key($this->pakData, ['procedure' => true, 'position' => true])));
    }
});

test('the record and edit sheet expose structured data only to authorized readers', function (): void {
    app(MeetingSettings::class)->fill(['public_meeting_institution_type_ids' => [$this->type->id]])->save();
    $item = AgendaItem::factory()->for($this->meeting)->create([
        'template' => AgendaItemTemplate::Pak, 'template_data' => $this->pakData,
    ]);
    $reader = makeUser(Tenant::factory()->create());

    asUser($reader)->get(route('agendaItems.show', $item))
        ->assertInertia(fn (Assert $page) => $page
            ->where('isRedacted', true)
            ->where('agendaItem.is_redacted', true)
            ->where('agendaItem.title', 'Uždaras klausimas')
            ->missing('agendaItem.template')
            ->missing('agendaItem.template_schema')
            ->missing('agendaItem.template_data')
        );

    asUser($this->editor)->get(route('agendaItems.show', $item))
        ->assertInertia(fn (Assert $page) => $page
            ->where('agendaItem.template', 'pak')
            ->where('agendaItem.template_data', $this->pakData)
            ->where('agendaItem.template_schema.key', 'pak')
        );

    asUser($this->editor)->getJson(route('api.v1.admin.agendaItems.editable', $item))
        ->assertOk()->assertJsonPath('data.template_data', $this->pakData);
});

test('an item needs the required template fields as well as a complete vote', function (): void {
    $item = AgendaItem::factory()->for($this->meeting)->create([
        'type' => AgendaItemType::Voting,
        'template' => AgendaItemTemplate::Pak,
        'template_data' => ['procedure' => 'attestation', 'position' => 'associate_professor'],
    ]);
    Vote::factory()->for($item, 'agendaItem')->create([
        'is_main' => true, 'decision' => 'positive', 'student_vote' => 'positive', 'student_benefit' => 'positive',
    ]);

    $service = app(MeetingCompletionService::class);
    expect($service->itemIsComplete($item->fresh(), true))->toBeFalse();

    asUser($this->editor)->get(route('meetings.show', $this->meeting))
        ->assertInertia(fn (Assert $page) => $page
            ->where('meeting.agenda_template_schema.key', 'pak')
            ->where('meeting.agenda_template_schema.replaces', ['description', 'student_position'])
            ->where('meeting.agenda_items.0.template', 'pak')
            ->where('meeting.agenda_items.0.template_complete', false)
            ->missing('meeting.agenda_items.0.template_data')
            ->where('completion.status', 'incomplete')
            ->where('completion.missingActions.0.type', 'agenda_item_details_missing')
            ->where('completion.missingActions.0.agenda_item_id', $item->id)
        );

    $item->update(['template_data' => $this->pakData]);
    expect($service->itemIsComplete($item->fresh(), true))->toBeTrue();
});

test('the institution type form accepts PAK and refuses unknown templates', function (): void {
    $type = InstitutionType::factory()->create();
    $editor = makeUser($this->tenant);
    $editor->givePermissionTo('institutionTypes.update.*');
    $url = route('institutionTypes.update', $type);
    $payload = ['title' => ['lt' => 'Komisija', 'en' => 'Commission']];

    asUser($editor)->patch($url, $payload + ['extra_attributes' => ['agenda_template' => 'pak']])
        ->assertRedirect()->assertSessionHasNoErrors();

    asUser($editor)->patch($url, $payload + ['extra_attributes' => ['agenda_template' => 'unknown']])
        ->assertSessionHasErrors('extra_attributes.agenda_template');

    expect($type->fresh()->extra_attributes['agenda_template'])->toBe('pak');
});
