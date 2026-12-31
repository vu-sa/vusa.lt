<?php

use App\Enums\AgendaItemTemplate;
use App\Enums\AgendaItemType;
use App\Enums\StaffEvaluationProcedure;
use App\Enums\TemplateFieldKind;
use App\Http\Requests\UpdateAgendaItemRequest;
use App\Models\Calendar;
use App\Models\Institution;
use App\Models\InstitutionType;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Vote;
use App\Services\AgendaItemPresenter;
use App\Services\MeetingCompletionService;
use App\Settings\MeetingSettings;
use App\Support\AgendaTemplates\StaffEvaluationTemplate;
use App\Support\AgendaTemplates\TemplateField;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Scout\EngineManager;
use Laravel\Scout\Engines\NullEngine;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->where('alias', 'vusa')->firstOrFail();
    $this->type = InstitutionType::factory()->create(['extra_attributes' => ['agenda_templates' => ['staff_evaluation']]]);
    $this->institution = Institution::factory()->for($this->tenant)->create();
    $this->institution->types()->attach($this->type);
    $this->meeting = Meeting::factory()->create(['start_time' => now()->addDay()]);
    $this->meeting->institutions()->attach($this->institution);
    $this->editor = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->tenant);
    $this->evaluationData = [
        'procedure' => 'attestation',
        'position' => 'associate_professor',
        'full_name' => 'Žydrūnė Šimkūnaitė-Ąžuolienė',
        'student_opinion' => 'Nevieša studentų nuomonė dėl kandidatūros',
        'student_grounds' => 'Nevieši studentų argumentai dėl kandidatūros',
        'evaluation_form_notes' => 'Neviešos vertinimo formos pastabos',
        'other_members_arguments' => 'Nevieši komisijos narių argumentai',
    ];
});

test('bulk creation applies the selected template and keeps ordinary rows plain', function (): void {
    asUser($this->editor)->post(route('agendaItems.store'), [
        'meeting_id' => $this->meeting->id,
        'agendaItemTitles' => [null, 'Darbotvarkės juodraštis'],
        'templates' => ['staff_evaluation', null],
        'templateData' => [$this->evaluationData, null],
        'privateFlags' => [false, false],
    ])->assertRedirect()->assertSessionHasNoErrors();

    [$item, $draft] = $this->meeting->agendaItems()->orderBy('order')->get();
    expect($item->template)->toBe(AgendaItemTemplate::StaffEvaluation)
        ->and($item->template_data)->toBe($this->evaluationData)
        ->and($item->is_private)->toBeTrue()
        ->and($draft->template)->toBeNull()
        ->and($draft->is_private)->toBeFalse()
        ->and($draft->getTranslation('title', 'lt'))->toBe('Darbotvarkės juodraštis');
});

test('bulk creation requires the template fields in the same row as the missing title', function (): void {
    asUser($this->editor)->post(route('agendaItems.store'), [
        'meeting_id' => $this->meeting->id,
        'agendaItemTitles' => [null, null],
        'templates' => ['staff_evaluation', 'staff_evaluation'],
        'templateData' => [$this->evaluationData, ['position' => 'professor']],
    ])->assertSessionHasErrors(['templateData.1.procedure', 'templateData.1.full_name'])
        ->assertSessionDoesntHaveErrors(['agendaItemTitles.0', 'templateData.0.full_name']);

    expect($this->meeting->agendaItems()->exists())->toBeFalse();
});

test('meeting creation assigns and validates the template for the selected institution', function (): void {
    $payload = [
        'institution_id' => $this->institution->id,
        'start_time' => now()->addDays(2)->toDateTimeString(),
        'agendaItems' => [
            ['order' => 1, 'is_private' => false, 'template' => 'staff_evaluation', 'template_data' => $this->evaluationData],
            ['order' => 2, 'title' => 'Kiti klausimai', 'description' => 'Posėdžio pabaiga', 'start_time' => '10:15', 'is_private' => false],
        ],
    ];

    asUser($this->editor)->post(route('meetings.store'), array_replace_recursive($payload, [
        'agendaItems' => [['template_data' => ['position' => 'invalid']]],
    ]))->assertSessionHasErrors('agendaItems.0.template_data.position');

    asUser($this->editor)->post(route('meetings.store'), $payload)
        ->assertRedirect()->assertSessionHasNoErrors();

    [$item, $plain] = $this->institution->meetings()->whereKeyNot($this->meeting->id)->sole()->agendaItems()->orderBy('order')->get();
    expect($item->template)->toBe(AgendaItemTemplate::StaffEvaluation)
        ->and($item->template_data)->toBe($this->evaluationData)
        ->and($item->is_private)->toBeTrue()
        ->and($plain->template)->toBeNull()
        ->and($plain->getTranslation('title', 'lt'))->toBe('Kiti klausimai')
        ->and($plain->getTranslation('description', 'lt'))->toBe('Posėdžio pabaiga')
        ->and($plain->is_private)->toBeFalse();
});

test('a selected template can be saved before its fields are filled', function (): void {
    asUser($this->editor)->post(route('agendaItems.store'), [
        'meeting_id' => $this->meeting->id,
        'templates' => ['staff_evaluation'],
        'templateData' => [null],
    ])->assertRedirect()->assertSessionHasNoErrors();

    $item = $this->meeting->agendaItems()->sole();
    expect($item->template)->toBe(AgendaItemTemplate::StaffEvaluation)
        ->and($item->template_data)->toBeNull()
        ->and($item->getTranslation('title', 'lt'))->toBe('Uždaras klausimas')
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
        'startTimes' => ['09:00'], 'endTimes' => ['09:20'],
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
        ->and(substr($bulkItem->start_time, 0, 5))->toBe('09:00')
        ->and(substr($bulkItem->end_time, 0, 5))->toBe('09:20')
        ->and($wizardItem->template)->toBeNull()
        ->and($wizardItem->is_private)->toBeFalse();
});

test('saving a templated item forces privacy and generates its titles', function (): void {
    $item = AgendaItem::factory()->for($this->meeting)->create([
        'template' => AgendaItemTemplate::StaffEvaluation, 'template_data' => $this->evaluationData, 'is_private' => false,
    ]);

    expect($item->is_private)->toBeTrue()
        ->and($item->getTranslations('title'))->toBe(['lt' => 'Žydrūnė Šimkūnaitė-Ąžuolienė — docentas (atestacija)'])
        ->and($item->getTranslations('public_title'))->toMatchArray([
            'lt' => 'Uždaras klausimas', 'en' => 'Closed item',
        ])
        ->and($item->toArray())->not->toHaveKey('template_data')
        ->and($item->toInternalArray())->not->toHaveKey('template_data')
        ->and($item->toFullArray())->not->toHaveKey('template_data')
        ->and($item->fresh()->toSearchableArray())->not->toHaveKey('template_data')
        ->and($item->activitiesAsSubject()->get()->pluck('attribute_changes')->toJson(JSON_UNESCAPED_UNICODE))
        ->not->toContain($this->evaluationData['full_name']);
});

test('the template starts the type and answers its fixed flags on both creation routes', function (): void {
    asUser($this->editor)->post(route('agendaItems.store'), [
        'meeting_id' => $this->meeting->id,
        'agendaItemTitles' => [null, 'Kiti klausimai'],
        'templates' => ['staff_evaluation', null],
        'templateData' => [$this->evaluationData, null],
        'broughtByStudentsFlags' => [true, true],
    ])->assertSessionHasNoErrors();

    [$templated, $plain] = $this->meeting->agendaItems()->orderBy('order')->get()->all();
    expect($templated->type)->toBe(AgendaItemType::Voting)
        ->and($templated->brought_by_students)->toBeFalse()
        ->and($plain->type)->toBeNull()
        ->and($plain->brought_by_students)->toBeTrue();

    asUser($this->editor)->post(route('meetings.store'), [
        'start_time' => now()->addDays(2)->format('Y-m-d H:i'),
        'institution_id' => $this->institution->id,
        'type' => 'in-person',
        'agendaItems' => [['order' => 1, 'template' => 'staff_evaluation', 'template_data' => $this->evaluationData, 'brought_by_students' => true]],
    ])->assertSessionHasNoErrors();

    $created = AgendaItem::query()->where('meeting_id', '!=', $this->meeting->id)->sole();
    expect($created->type)->toBe(AgendaItemType::Voting)
        ->and($created->brought_by_students)->toBeFalse();
});

test('a templated item refuses a break and ignores a posted fixed flag', function (): void {
    $item = AgendaItem::factory()->for($this->meeting)->create([
        'template' => AgendaItemTemplate::StaffEvaluation, 'template_data' => $this->evaluationData, 'type' => AgendaItemType::Deferred,
    ]);

    asUser($this->editor)->patch(route('agendaItems.update', $item), ['type' => 'break'])->assertSessionHasErrors('type');
    asUser($this->editor)->patch(route('agendaItems.update', $item), ['type' => 'withdrawn', 'brought_by_students' => true])->assertSessionHasNoErrors();

    expect($item->refresh()->type)->toBe(AgendaItemType::Withdrawn)
        ->and($item->brought_by_students)->toBeFalse();
});

test('applying a template replaces a type it does not offer and keeps one it does', function (AgendaItemType $before, AgendaItemType $after): void {
    $item = AgendaItem::factory()->for($this->meeting)->create(['type' => $before, 'brought_by_students' => true]);

    $item->update(['template' => AgendaItemTemplate::StaffEvaluation, 'template_data' => $this->evaluationData]);

    expect($item->refresh()->type)->toBe($after)
        ->and($item->brought_by_students)->toBeFalse();
})->with([
    'break' => [AgendaItemType::Break, AgendaItemType::Voting],
    'deferred' => [AgendaItemType::Deferred, AgendaItemType::Deferred],
]);

test('the agenda list counts the template’s position texts and sends neither them nor the text they hide', function (array $data, int $written): void {
    $item = AgendaItem::factory()->for($this->meeting)->create([
        'template' => AgendaItemTemplate::StaffEvaluation,
        'template_data' => $data,
        'description' => ['lt' => 'Ankstesnis aprašymas'],
        'student_position' => ['lt' => 'Ankstesnė pozicija'],
    ]);

    expect(AgendaItemPresenter::forMeetingList($item->load('votes'), $this->editor))
        ->toMatchArray(['description' => null, 'student_position' => null, 'position_progress' => ['written' => $written, 'total' => 4]])
        ->not->toContain('Pritariame');
})->with([
    'answered' => [['full_name' => 'Žydrūnė Šimkūnaitė', 'student_opinion' => 'Pritariame'], 1],
    'unanswered' => [['full_name' => 'Žydrūnė Šimkūnaitė'], 0],
]);

test('the agenda list sends the texts of an item to those who may read it', function (): void {
    $item = AgendaItem::factory()->for($this->meeting)->create([
        'is_private' => true,
        'description' => ['lt' => 'Diskutuota dėl praktikos'],
        'student_position' => ['lt' => 'Pritariame'],
    ])->load('votes');

    expect(AgendaItemPresenter::forMeetingList($item, $this->editor))
        ->toMatchArray(['description' => 'Diskutuota dėl praktikos', 'student_position' => 'Pritariame', 'position_progress' => null, 'confirmed' => false])
        ->and(json_encode(AgendaItemPresenter::forMeetingList($item, User::factory()->create())))
        ->not->toContain('Diskutuota')->not->toContain('Pritariame');
});

test('converting a public item evicts search before persisting the privacy change', function (): void {
    $item = AgendaItem::factory()->for($this->meeting)->create(['is_private' => false]);
    $engine = Mockery::mock(NullEngine::class)->makePartial();
    $engine->shouldReceive('delete')->once()->andThrow(new RuntimeException('Search unavailable'));
    app(EngineManager::class)->extend('typesense', fn () => $engine);
    app(EngineManager::class)->forgetDrivers();

    expect(fn () => $item->update(['template' => AgendaItemTemplate::StaffEvaluation, 'template_data' => $this->evaluationData]))
        ->toThrow(RuntimeException::class, 'Search unavailable')
        ->and($item->fresh()->is_private)->toBeFalse()
        ->and($item->fresh()->template)->toBeNull();
});

test('updating template data refuses invalid fields', function (string $key, string $value, string $error): void {
    $item = AgendaItem::factory()->for($this->meeting)->create([
        'template' => AgendaItemTemplate::StaffEvaluation, 'template_data' => $this->evaluationData,
    ]);

    asUser($this->editor)->patch(route('agendaItems.update', $item), [
        'template_data' => array_replace($this->evaluationData, [$key => $value]),
    ])->assertSessionHasErrors($error);

    expect($item->fresh()->template_data)->toBe($this->evaluationData);
})->with([
    'position' => ['position', 'invalid', 'template_data.position'],
    'single word' => ['full_name', 'Jonaitis', 'template_data.full_name'],
    'initials' => ['full_name', 'J. Jonaitis', 'template_data.full_name'],
    'unknown key' => ['extra', 'value', 'template_data'],
]);

test('saving one template field keeps what others wrote in the rest', function (): void {
    $item = AgendaItem::factory()->for($this->meeting)->create([
        'template' => AgendaItemTemplate::StaffEvaluation, 'template_data' => $this->evaluationData,
    ]);
    $save = fn (array $data) => asUser($this->editor)->patch(route('agendaItems.update', $item), ['template_data' => $data]);

    $save(['student_opinion' => 'Pirmo atstovo tekstas'])->assertSessionHasNoErrors();
    $save(['student_grounds' => null])->assertSessionHasNoErrors();

    expect($item->fresh()->template_data)->toBe([
        ...$this->evaluationData, 'student_opinion' => 'Pirmo atstovo tekstas', 'student_grounds' => null,
    ]);

    $save(['full_name' => ''])->assertSessionHasErrors('template_data.full_name');
    expect($item->fresh()->template_data['full_name'])->toBe($this->evaluationData['full_name']);
});

test('a position can be written before the details, which are still asked for together', function (): void {
    $item = AgendaItem::factory()->for($this->meeting)->create(['template' => AgendaItemTemplate::StaffEvaluation]);
    $save = fn (array $data) => asUser($this->editor)->patch(route('agendaItems.update', $item), ['template_data' => $data]);

    $save(['student_opinion' => 'Aiškios paskaitos'])->assertSessionHasNoErrors();
    expect($item->fresh()->template_data)->toBe(['student_opinion' => 'Aiškios paskaitos']);

    $save(['full_name' => 'Minerva Makgonagal'])->assertSessionHasErrors(['template_data.position', 'template_data.procedure']);
});

test('applying a template ignores the posted title and privacy and clearing removes its data', function (): void {
    $item = AgendaItem::factory()->for($this->meeting)->create(['is_private' => false]);

    asUser($this->editor)->patch(route('agendaItems.update', $item), [
        'template' => 'staff_evaluation', 'template_data' => $this->evaluationData, 'title' => 'Rankinis pavadinimas', 'is_private' => false,
    ])->assertRedirect()->assertSessionHasNoErrors();

    $item->refresh();
    expect($item->template)->toBe(AgendaItemTemplate::StaffEvaluation)
        ->and($item->is_private)->toBeTrue()
        ->and($item->getTranslation('title', 'lt'))->toBe('Žydrūnė Šimkūnaitė-Ąžuolienė — docentas (atestacija)');

    asUser($this->editor)->patch(route('agendaItems.update', $item), ['public_title' => ['lt' => 'Žydrūnės atestacija']])
        ->assertRedirect()->assertSessionHasNoErrors();
    expect($item->fresh()->getTranslation('public_title', 'lt'))->toBe('Uždaras klausimas');

    asUser($this->editor)->patch(route('agendaItems.update', $item), ['template' => null, 'is_private' => false])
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

    asUser($this->editor)->patch(route('agendaItems.update', $item), ['is_private' => false])
        ->assertRedirect()->assertSessionHasNoErrors();

    expect($item->fresh()->is_private)->toBeFalse()
        ->and($item->fresh()->getTranslation('title', 'lt'))->toBe('Uždaras klausimas');
});

test('clearing answers on an active template replaces its named title with the generic title', function (): void {
    $item = AgendaItem::factory()->for($this->meeting)->create([
        'template' => AgendaItemTemplate::StaffEvaluation, 'template_data' => $this->evaluationData,
    ]);

    asUser($this->editor)->patch(route('agendaItems.update', $item), ['template_data' => null])
        ->assertRedirect()->assertSessionHasNoErrors();

    expect($item->fresh()->template_data)->toBeNull()
        ->and($item->fresh()->getTranslations('title'))->toBe(['lt' => 'Uždaras klausimas']);
});

test('a malformed template value is a validation error', function (): void {
    $item = AgendaItem::factory()->for($this->meeting)->create();

    asUser($this->editor)->patch(route('agendaItems.update', $item), ['template' => ['staff_evaluation']])
        ->assertSessionHasErrors('template');
});

test('an agenda item cannot be assigned a template its institution does not use', function (): void {
    $this->institution->types()->detach($this->type);
    $item = AgendaItem::factory()->for($this->meeting)->create();

    asUser($this->editor)->patch(route('agendaItems.update', $item), [
        'template' => 'staff_evaluation', 'template_data' => $this->evaluationData,
    ])->assertSessionHasErrors('template');

    expect($item->fresh()->template)->toBeNull();
});

test('a templated item stays editable after its institution type drops the template', function (): void {
    $item = AgendaItem::factory()->for($this->meeting)->create(['template' => 'staff_evaluation', 'template_data' => $this->evaluationData]);
    $this->type->update(['extra_attributes' => []]);

    asUser($this->editor)->patch(route('agendaItems.update', $item), [
        'template' => 'staff_evaluation', 'template_data' => [...$this->evaluationData, 'position' => 'professor'],
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect($item->fresh()->template_data['position'])->toBe('professor');
});

test('public meeting and calendar pages conceal the candidate name and all reasoning', function (): void {
    app(MeetingSettings::class)->fill(['public_meeting_institution_type_ids' => [$this->type->id]])->save();
    AgendaItem::factory()->for($this->meeting)->create([
        'template' => AgendaItemTemplate::StaffEvaluation, 'template_data' => $this->evaluationData,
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
            ->assertDontSee(array_values(array_diff_key($this->evaluationData, ['procedure' => true, 'position' => true])));
    }
});

test('the record and edit sheet expose structured data only to authorized readers', function (): void {
    app(MeetingSettings::class)->fill(['public_meeting_institution_type_ids' => [$this->type->id]])->save();
    $item = AgendaItem::factory()->for($this->meeting)->create([
        'template' => AgendaItemTemplate::StaffEvaluation, 'template_data' => $this->evaluationData,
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
            ->where('agendaItem.template', 'staff_evaluation')
            ->where('agendaItem.template_data', $this->evaluationData)
            ->where('agendaItem.template_schema.key', 'staff_evaluation')
            ->where('meetingAgendaTemplateSchemas.0.always_private', true)
        );

    asUser($this->editor)->getJson(route('api.v1.admin.agendaItems.editable', $item))
        ->assertOk()->assertJsonPath('data.template_data', $this->evaluationData);
});

test('a templated item needs the required answers, a complete vote and confirmation', function (): void {
    $item = AgendaItem::factory()->for($this->meeting)->create([
        'type' => AgendaItemType::Voting,
        'template' => AgendaItemTemplate::StaffEvaluation,
        'template_data' => ['procedure' => 'attestation', 'position' => 'associate_professor'],
    ]);
    Vote::factory()->for($item, 'agendaItem')->create([
        'is_main' => true, 'decision' => 'positive', 'student_vote' => 'positive', 'student_benefit' => 'positive',
    ]);

    $service = app(MeetingCompletionService::class);
    expect($service->itemIsComplete($item->fresh(), true))->toBeFalse();

    asUser($this->editor)->get(route('meetings.show', $this->meeting))
        ->assertInertia(fn (Assert $page) => $page
            ->where('meeting.agenda_template_schemas.0.key', 'staff_evaluation')
            ->where('meeting.agenda_template_schemas.0.requires_confirmation', true)
            ->where('meeting.agenda_template_schemas.0.replaces', ['description', 'student_position'])
            ->where('meeting.agenda_items.0.template', 'staff_evaluation')
            ->where('meeting.agenda_items.0.template_complete', false)
            ->missing('meeting.agenda_items.0.template_data')
            ->where('completion.status', 'incomplete')
            ->where('completion.missingActions.0.type', 'agenda_item_details_missing')
            ->where('completion.missingActions.0.agenda_item_id', $item->id)
        );

    $item->update(['template_data' => $this->evaluationData]);
    expect($service->itemIsFilled($item->fresh(), true))->toBeTrue()
        ->and($service->itemIsComplete($item->fresh(), true))->toBeFalse()
        ->and($service->missingActions($this->meeting->fresh())[0]['type'])->toBe('agenda_item_confirmation_missing');

    asUser($this->editor)->post(route('agendaItems.confirmation.store', $item))->assertRedirect();
    expect($service->itemIsComplete($item->fresh(), true))->toBeTrue();
});

test('the institution type form accepts a list and refuses unknown or duplicate templates', function (): void {
    $type = InstitutionType::factory()->create();
    $editor = makeUser($this->tenant);
    $editor->givePermissionTo('institutionTypes.update.*');
    $url = route('institutionTypes.update', $type);
    $payload = ['title' => ['lt' => 'Komisija', 'en' => 'Commission']];

    asUser($editor)->patch($url, $payload + ['extra_attributes' => ['agenda_templates' => ['staff_evaluation']]])
        ->assertRedirect()->assertSessionHasNoErrors();

    asUser($editor)->patch($url, $payload + ['extra_attributes' => ['agenda_templates' => ['unknown']]])
        ->assertSessionHasErrors('extra_attributes.agenda_templates.0');

    asUser($editor)->patch($url, $payload + ['extra_attributes' => ['agenda_templates' => ['staff_evaluation', 'staff_evaluation']]])
        ->assertSessionHasErrors(['extra_attributes.agenda_templates.0', 'extra_attributes.agenda_templates.1']);

    expect($type->fresh()->extra_attributes['agenda_templates'])->toBe(['staff_evaluation']);
});

test('both creation routes reject invalid template input for the affected row', function (mixed $template, mixed $templateData, bool $offered, string $field): void {
    if (! $offered) {
        $this->institution->types()->detach($this->type);
    }

    $bulkField = $field === 'template' ? 'templates' : 'templateData';

    asUser($this->editor)->post(route('agendaItems.store'), [
        'meeting_id' => $this->meeting->id,
        'agendaItemTitles' => ['Pirmas klausimas', 'Antras klausimas'],
        'templates' => [null, $template],
        'templateData' => [null, $templateData],
    ])->assertSessionHasErrors("{$bulkField}.1")
        ->assertSessionDoesntHaveErrors(['templates.0', 'templateData.0']);

    asUser($this->editor)->post(route('meetings.store'), [
        'institution_id' => $this->institution->id,
        'start_time' => now()->addDays(2)->toDateTimeString(),
        'agendaItems' => [
            ['title' => 'Pirmas klausimas', 'order' => 1],
            ['title' => 'Antras klausimas', 'order' => 2, 'template' => $template, 'template_data' => $templateData],
        ],
    ])->assertSessionHasErrors("agendaItems.1.{$field}")
        ->assertSessionDoesntHaveErrors(['agendaItems.0.template', 'agendaItems.0.template_data']);

    expect($this->meeting->agendaItems()->exists())->toBeFalse()
        ->and($this->institution->meetings()->count())->toBe(1);
})->with([
    'not offered' => ['staff_evaluation', null, false, 'template'],
    'data without a template' => [null, ['full_name' => 'Asmens Vardas'], true, 'template_data'],
    'empty object without a template' => [null, [], true, 'template_data'],
    'template sent as an array' => [['staff_evaluation'], null, true, 'template'],
    'data sent as a string' => ['staff_evaluation', 'invalid', true, 'template_data'],
]);

test('an institution offers the union of its types’ templates once', function (): void {
    $secondType = InstitutionType::factory()->create([
        'extra_attributes' => ['agenda_templates' => [['staff_evaluation'], 'unknown', 'staff_evaluation']],
    ]);
    $this->institution->types()->attach($secondType);

    expect($this->institution->agendaTemplates())->toBe([AgendaItemTemplate::StaffEvaluation])
        ->and($this->meeting->agendaTemplates())->toBe([AgendaItemTemplate::StaffEvaluation]);
});

test('a joint meeting offers templates from secondary institutions once', function (): void {
    $meeting = $this->meeting;
    $institutions = Institution::factory()->for($this->tenant)->count(2)->create();
    $meeting->institutions()->attach($institutions->modelKeys());
    $meeting->load('institutions.types');
    $first = $meeting->institutions->first();
    $first->types()->detach($this->type);
    foreach ($meeting->institutions->skip(1) as $institution) {
        $institution->types()->syncWithoutDetaching([$this->type->id]);
    }

    expect($meeting->fresh()->agendaTemplates())->toBe([AgendaItemTemplate::StaffEvaluation]);
});

function usePublishableAgendaTemplate(): void
{
    app()->instance(StaffEvaluationTemplate::class, new class extends StaffEvaluationTemplate
    {
        public function alwaysPrivate(): bool
        {
            return false;
        }

        public function title(array $data): ?string
        {
            return $data['topic'] ?? null;
        }

        public function fields(): array
        {
            return [
                new TemplateField('topic', TemplateFieldKind::Text, required: true),
                new TemplateField('procedure', TemplateFieldKind::Select, StaffEvaluationProcedure::class, group: 'details'),
            ];
        }

        public function rules(string $prefix = 'template_data'): array
        {
            $rules = parent::rules($prefix);
            unset($rules["{$prefix}.full_name"]);

            return $rules;
        }

        public function replacesStandardFields(): array
        {
            return ['description'];
        }
    });
}

test('a publishable template keeps replaced text and structured data out of public payloads and search', function (): void {
    app(MeetingSettings::class)->fill(['public_meeting_institution_type_ids' => [$this->type->id]])->save();
    usePublishableAgendaTemplate();
    $description = ['lt' => 'Ankstesnis aprašymas', 'en' => 'Former description'];
    $item = AgendaItem::factory()->for($this->meeting)->create([
        'template' => AgendaItemTemplate::StaffEvaluation,
        'template_data' => ['topic' => 'Rezultatų aptarimas', 'procedure' => 'competition'],
        'description' => $description,
        'student_position' => ['lt' => 'Studentų pozicija', 'en' => 'Student position'],
        'is_private' => true,
    ]);

    asUser($this->editor)->patch(route('agendaItems.update', $item), [
        'title' => 'Rankinis pavadinimas', 'public_title' => ['lt' => 'Viešas pavadinimas'], 'is_private' => false,
    ])->assertRedirect()->assertSessionHasNoErrors();

    $item->refresh();
    expect($item->is_private)->toBeFalse()
        ->and($item->getTranslation('title', 'lt'))->toBe('Rezultatų aptarimas')
        ->and($item->getTranslation('public_title', 'lt'))->toBe('Viešas pavadinimas')
        ->and($item->getTranslations('description'))->toBe($description)
        ->and($item->activitiesAsSubject()->get()->pluck('attribute_changes')->toJson(JSON_UNESCAPED_UNICODE))
        ->not->toContain('competition');

    $search = $item->toSearchableArray();
    expect($search)->not->toHaveKey('description')
        ->not->toHaveKey('template_data')
        ->and($search['search_text_lt'])->not->toContain($description['lt'])
        ->and($search['search_text_en'])->not->toContain($description['en'])
        ->and($search['student_position'])->toBe('Studentų pozicija');

    $this->get(route('publicMeetings.show', ['subdomain' => 'www', 'lang' => 'lt', 'meeting' => $this->meeting]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('meeting.agenda_items.0.title', 'Rezultatų aptarimas')
            ->where('meeting.agenda_items.0.student_position', 'Studentų pozicija')
            ->missing('meeting.agenda_items.0.description')
            ->missing('meeting.agenda_items.0.template_data')
        )
        ->assertDontSee($description['lt']);
});

test('the model preserves stored retired answers and rejects new undeclared answers', function (): void {
    $stored = [...$this->evaluationData, 'position' => 'retired_position'];
    $item = AgendaItem::factory()->for($this->meeting)->create([
        'template' => AgendaItemTemplate::StaffEvaluation, 'template_data' => $stored,
    ]);
    app()->instance(StaffEvaluationTemplate::class, new class extends StaffEvaluationTemplate
    {
        public function fields(): array
        {
            return [
                ...array_values(array_filter(parent::fields(), fn (TemplateField $field): bool => $field->key !== 'student_opinion')),
                new TemplateField('new_required_answer', TemplateFieldKind::Text, required: true),
            ];
        }
    });

    asUser($this->editor)->patch(route('agendaItems.update', $item), ['order' => 20])
        ->assertRedirect()->assertSessionHasNoErrors();

    $item->refresh();
    expect($item->order)->toBe(20)
        ->and($item->template_data)->toBe($stored);

    $item->update(['template_data' => [...$stored, 'position' => 'professor', 'student_opinion' => 'Overwrite', 'unknown' => 'Inject']]);

    expect($item->fresh()->template_data)->toMatchArray([...$stored, 'position' => 'professor'])
        ->not->toHaveKey('unknown');
});

test('a stale tab sending data for a removed template still saves its other changes', function (bool $clearedAnswers): void {
    $item = AgendaItem::factory()->for($this->meeting)->create([
        'template' => AgendaItemTemplate::StaffEvaluation, 'template_data' => $this->evaluationData,
    ]);
    $item->update(['template' => null]);

    asUser($this->editor)->patch(route('agendaItems.update', $item), [
        'type' => 'informational',
        'template_data' => $clearedAnswers ? null : $this->evaluationData,
        'title' => $this->evaluationData['full_name'],
        'public_title' => $this->evaluationData['full_name'],
        'is_private' => false,
    ])->assertRedirect()->assertSessionHasNoErrors();

    $item->refresh();
    expect($item->type)->toBe(AgendaItemType::Informational)
        ->and($item->template_data)->toBeNull()
        ->and($item->is_private)->toBeTrue()
        ->and($item->getTranslation('title', 'lt'))->toBe('Uždaras klausimas')
        ->and($item->getTranslation('public_title', 'lt'))->toBe('Uždaras klausimas');
})->with([false, true]);

test('a template removed after validation still protects the refreshed item from stale fields', function (array $templateInput): void {
    usePublishableAgendaTemplate();
    $item = AgendaItem::factory()->for($this->meeting)->create([
        'template' => AgendaItemTemplate::StaffEvaluation,
        'template_data' => ['topic' => 'Senas pavadinimas'],
        'is_private' => true,
    ]);
    app()->afterResolving(UpdateAgendaItemRequest::class, fn () => $item->update(['template' => null]));

    asUser($this->editor)->patch(route('agendaItems.update', $item), $templateInput + [
        'template_data' => ['topic' => 'Senas pavadinimas'],
        'public_title' => 'Senas pavadinimas',
        'is_private' => false,
        'type' => 'informational',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $item->refresh();
    expect($item->type)->toBe(AgendaItemType::Informational)
        ->and($item->template)->toBeNull()
        ->and($item->is_private)->toBeTrue()
        ->and($item->getTranslation('public_title', 'lt'))->toBe('Uždaras klausimas');
})->with([
    'answers only' => [[]],
    'answers and old template' => [['template' => 'staff_evaluation']],
]);

test('template option aliases include the Lithuanian label in an English schema', function (): void {
    app()->setLocale('en');

    $schema = AgendaItemTemplate::StaffEvaluation->definition()->schema();
    $procedure = collect($schema['fields'])->firstWhere('key', 'procedure');
    $competition = collect($procedure['options'])->firstWhere('value', 'competition');

    expect($competition['label'])->toBe('Competition for a position')
        ->and($competition['aliases'])->toContain('konkursas pareigoms eiti', 'konkursas');
});

test('the Storybook template asks for the same fields', function (string $mockName, AgendaItemTemplate $template): void {
    $mock = str(file_get_contents(resource_path('js/mocks/agendaTemplates.ts')))->after("export const {$mockName}")->before("\n};");
    $mocked = $mock->matchAll("/field\\('(\\w+)'/")->all();
    $shared = $mock->matchAll("/field\\('(\\w+)'(?:(?!field\\().)*?shared: true/s")->all();
    $examples = $mock->matchAll("/field\\('(\\w+)'(?:(?!field\\().)*?example: /s")->all();
    $fields = collect($template->definition()->schema()['fields']);

    expect($mocked)->toEqualCanonicalizing($fields->pluck('key')->all())
        ->and($shared)->toEqualCanonicalizing($fields->where('shared', true)->pluck('key')->all())
        ->and($examples)->toEqualCanonicalizing($fields->whereNotNull('example')->pluck('key')->all());
})->with([
    ['staffEvaluationTemplate', AgendaItemTemplate::StaffEvaluation],
    ['studentRequestTemplate', AgendaItemTemplate::StudentRequest],
]);

describe('student request template', function (): void {
    beforeEach(function (): void {
        $this->type->update(['extra_attributes' => ['agenda_templates' => ['student_request']]]);
        $this->item = AgendaItem::factory()->for($this->meeting)->create(['title' => ['lt' => 'Dėl anglų kalbos'], 'is_private' => false, 'type' => null]);
        $this->apply = fn (array $data) => asUser($this->editor)->patchJson(route('agendaItems.update', $this->item), [
            'template' => 'student_request',
            'template_data' => $data,
        ]);
    });

    test('names the kind of request and stays public without a confirmation', function (array $data, string $title): void {
        ($this->apply)($data)->assertNoContent();

        $this->item->refresh();
        expect($this->item->getTranslations('title'))->toBe(['lt' => $title])
            ->and($this->item->is_private)->toBeFalse()
            ->and($this->item->type)->toBe(AgendaItemType::Voting)
            ->and($this->item->template->definition()->requiresConfirmation())->toBeFalse()
            ->and($this->item->toSearchableArray()['template'])->toBe('student_request');
    })->with([
        'with a subject' => [['category' => 'course_credit', 'subject' => 'Anglų kalba'], 'Studento prašymas — dalyko įskaitymas: Anglų kalba'],
        'without a subject' => [['category' => 'individual_plan'], 'Studento prašymas — individualus studijų planas'],
        'another request' => [['category' => 'other', 'subject' => 'Nuotolinės studijos'], 'Studento prašymas: Nuotolinės studijos'],
    ]);

    test('keeps a private item private', function (): void {
        $this->item->update(['is_private' => true]);

        ($this->apply)(['category' => 'course_credit'])->assertNoContent();

        expect($this->item->refresh()->is_private)->toBeTrue();
    });

    test('refuses a student number but accepts other numbers', function (string $subject, bool $accepted): void {
        $response = ($this->apply)(['category' => 'course_credit', 'subject' => $subject]);

        $accepted ? $response->assertNoContent() : $response->assertJsonValidationErrorFor('template_data.subject');
    })->with([
        'student number' => ['Anglų kalba, 2099999', false],
        'student number in brackets' => ['Fizika (1999999)', false],
        'decision number' => ['Pagal nutarimą 150000-TP-7-1', true],
        'date' => ['Kursas 20250901', true],
        'postal code' => ['LT-10222', true],
        'phone number' => ['+37060000000', true],
    ]);

    test('leaving the template keeps the item public under a general title', function (): void {
        ($this->apply)(['category' => 'course_credit', 'subject' => 'Fizika'])->assertNoContent();

        asUser($this->editor)->patchJson(route('agendaItems.update', $this->item), ['template' => null])->assertNoContent();

        $this->item->refresh();
        expect($this->item->template)->toBeNull()
            ->and($this->item->is_private)->toBeFalse()
            ->and($this->item->getTranslation('title', 'lt'))->toBe('Studento prašymas')
            ->and($this->item->toSearchableArray()['template'])->toBe('none');
    });

    test('leaving the template keeps a private item\'s own public title', function (): void {
        ($this->apply)(['category' => 'course_credit'])->assertNoContent();
        $this->item->refresh()->update(['is_private' => true, 'public_title' => ['lt' => 'Vidinis klausimas']]);

        asUser($this->editor)->patchJson(route('agendaItems.update', $this->item), ['template' => null])->assertNoContent();

        expect($this->item->refresh()->is_private)->toBeTrue()
            ->and($this->item->getTranslation('public_title', 'lt'))->toBe('Vidinis klausimas');
    });

    test('the list does not replace a template a colleague has chosen meanwhile', function (): void {
        ($this->apply)(['category' => 'course_credit', 'subject' => 'Fizika'])->assertNoContent();

        asUser($this->editor)->patchJson(route('agendaItems.update', $this->item), [
            'template' => 'student_request', 'template_data' => ['category' => 'other'], 'only_plain' => true,
        ])->assertConflict();

        expect($this->item->refresh()->template_data)->toBe(['category' => 'course_credit', 'subject' => 'Fizika']);
    });

    test('the agenda item list knows which institution types offer it', function (): void {
        asUser($this->editor)->get(route('agendaItems.index'))->assertInertia(fn (Assert $page) => $page
            ->where('agendaTemplates.1.key', 'student_request')
            ->where('institutionTypes', fn ($types): bool => collect($types)->firstWhere('id', $this->type->id)['templates'] === ['student_request']));
    });
});

test('the words that point to a kind of request are not shared by two kinds', function (): void {
    foreach (['student_request', 'staff_evaluation'] as $template) {
        foreach (AgendaItemTemplate::from($template)->definition()->schema()['fields'] as $field) {
            $words = collect($field['options'])->flatMap(fn (array $option): array => $option['aliases']);

            expect($words->duplicates()->all())->toBe([]);
        }
    }
});
