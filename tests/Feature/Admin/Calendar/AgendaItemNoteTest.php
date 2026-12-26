<?php

use App\Enums\MeetingType;
use App\Enums\ResponsibilityPurpose;
use App\Events\RecordUpdated;
use App\Models\AgendaItemNote;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->admin = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->tenant);

    $this->institution = Institution::factory()->for($this->tenant)->create();

    $startTime = Carbon::now()->addDay();
    $this->meeting = Meeting::create([
        'title' => 'Notes test meeting',
        'start_time' => $startTime->format('Y-m-d H:i'),
        'type' => MeetingType::InPerson,
    ]);
    $this->meeting->institutions()->attach($this->institution->id);

    $this->agendaItem = AgendaItem::factory()->create([
        'meeting_id' => $this->meeting->id,
    ]);
});

describe('agenda item notes API', function (): void {
    test('reading notes never creates a row', function (): void {
        expect($this->agendaItem->note()->exists())->toBeFalse();

        $response = asUser($this->admin)
            ->getJson(route('api.v1.admin.agendaItems.note.show', $this->agendaItem->id));

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.yjs_state', null);

        expect($this->agendaItem->note()->exists())->toBeFalse();
    });

    test('authorized user can persist the Y.js snapshot and HTML', function (): void {
        Event::fake([RecordUpdated::class]);

        $response = asUser($this->admin)
            ->putJson(route('api.v1.admin.agendaItems.note.update', $this->agendaItem->id), [
                'yjs_state' => base64_encode('binary-yjs-update'),
                'notes_html' => '<p>Bendros pastabos</p>',
                'base_version' => null,
            ]);

        $response->assertOk()->assertJsonPath('success', true);

        Event::assertNotDispatched(RecordUpdated::class);

        $note = $this->agendaItem->note()->first();
        expect($note->yjs_state)->toBe(base64_encode('binary-yjs-update'))
            ->and($note->notes_html)->toBe('<p>Bendros pastabos</p>')
            ->and($note->updated_by)->toBe($this->admin->id);
    });

    test('update requires a yjs_state', function (): void {
        asUser($this->admin)
            ->putJson(route('api.v1.admin.agendaItems.note.update', $this->agendaItem->id), [
                'notes_html' => '<p>No state</p>',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['yjs_state']);
    });

    test('unauthorized user cannot read notes (403)', function (): void {
        $outsider = makeUser(Tenant::query()->where('id', '!=', $this->tenant->id)->first() ?? $this->tenant);

        asUser($outsider)
            ->getJson(route('api.v1.admin.agendaItems.note.show', $this->agendaItem->id))
            ->assertStatus(403);
    });

    test('unauthorized user cannot persist notes (403)', function (): void {
        $outsider = makeUser(Tenant::query()->where('id', '!=', $this->tenant->id)->first() ?? $this->tenant);

        asUser($outsider)
            ->putJson(route('api.v1.admin.agendaItems.note.update', $this->agendaItem->id), [
                'yjs_state' => base64_encode('x'),
                'base_version' => null,
            ])
            ->assertStatus(403);

        expect($this->agendaItem->note()->exists())->toBeFalse();
    });

    test('show returns the meeting active student representatives for @mentions', function (): void {
        $duty = Duty::factory()->for($this->institution)->create();
        grantPurpose($duty, ResponsibilityPurpose::StudentRepresentation);

        $representative = User::factory()->create(['name' => 'Atstovė Ona']);
        $representative->duties()->attach($duty, [
            'start_date' => now()->subMonth(),
            'end_date' => null,
        ]);

        $response = asUser($this->admin)
            ->getJson(route('api.v1.admin.agendaItems.note.show', $this->agendaItem->id));

        $response->assertOk()
            ->assertJsonPath('data.representatives.0.id', (string) $representative->id)
            ->assertJsonPath('data.representatives.0.name', 'Atstovė Ona');
    });

    test('each save bumps the version the client saves against next', function (): void {
        $save = fn (?int $baseVersion) => asUser($this->admin)
            ->putJson(route('api.v1.admin.agendaItems.note.update', $this->agendaItem->id), [
                'yjs_state' => base64_encode('state'),
                'notes_html' => '<p>Pastabos</p>',
                'base_version' => $baseVersion,
            ]);

        $save(null)->assertOk()->assertJsonPath('data.version', 1);
        $save(1)->assertOk()->assertJsonPath('data.version', 2);

        asUser($this->admin)
            ->getJson(route('api.v1.admin.agendaItems.note.show', $this->agendaItem->id))
            ->assertJsonPath('data.version', 2);
    });

    test('a save based on an older version is refused with the stored state, leaving the notes intact', function (?int $baseVersion): void {
        AgendaItemNote::factory()->create([
            'agenda_item_id' => $this->agendaItem->id,
            'yjs_state' => base64_encode('stored-state'),
            'notes_html' => '<p>Kito atstovo pastabos</p>',
            'version' => 3,
        ]);

        asUser($this->admin)
            ->putJson(route('api.v1.admin.agendaItems.note.update', $this->agendaItem->id), [
                'yjs_state' => base64_encode('stale-state'),
                'notes_html' => '<p></p>',
                'base_version' => $baseVersion,
            ])
            ->assertStatus(409)
            ->assertJsonPath('data.yjs_state', base64_encode('stored-state'))
            ->assertJsonPath('data.version', 3);

        $note = $this->agendaItem->note()->first();
        expect($note->yjs_state)->toBe(base64_encode('stored-state'))
            ->and($note->notes_html)->toBe('<p>Kito atstovo pastabos</p>');
    })->with([
        'an older version' => [2],
        // A client whose load failed has never seen the stored notes.
        'never loaded' => [null],
    ]);

    test('raw yjs_state is never exposed via default model serialization', function (): void {
        $note = AgendaItemNote::factory()->create([
            'agenda_item_id' => $this->agendaItem->id,
            'yjs_state' => base64_encode('secret-state'),
        ]);

        expect($note->toArray())->not->toHaveKey('yjs_state');
    });
});

describe('agenda item notes presence channel auth', function (): void {
    // The presence channel (agenda-item-notes.{id}) gates membership entirely on the
    // AgendaItem "update" ability, so asserting the Gate documents the realtime
    // security contract directly (the /broadcasting/auth HTTP path is unreliable
    // under the test broadcaster).
    test('authorized user passes the update gate that guards the channel', function (): void {
        expect(Gate::forUser($this->admin)->allows('update', $this->agendaItem))->toBeTrue();
    });

    test('unauthorized user fails the update gate that guards the channel', function (): void {
        $outsider = makeUser(Tenant::query()->where('id', '!=', $this->tenant->id)->first() ?? $this->tenant);

        expect(Gate::forUser($outsider)->allows('update', $this->agendaItem))->toBeFalse();
    });
});

describe('html sanitization', function (): void {
    /**
     * Notes are authored by any representative on the meeting and re-served to
     * every other participant through `v-html`, so the rendered snapshot is
     * sanitized on write. `yjs_state` stays the untouched source of truth.
     */
    test('strips script from the rendered snapshot', function (): void {
        asUser($this->admin)
            ->putJson(route('api.v1.admin.agendaItems.note.update', $this->agendaItem->id), [
                'yjs_state' => base64_encode('state'),
                'base_version' => null,
                'notes_html' => '<p>Pastaba</p><script>alert(1)</script><img src=x onerror="alert(2)">',
            ])
            ->assertOk();

        $note = AgendaItemNote::query()->where('agenda_item_id', $this->agendaItem->id)->sole();

        expect($note->notes_html)
            ->toContain('Pastaba')
            ->not->toContain('<script')
            ->not->toContain('onerror');
    });

    test('keeps legitimate formatting', function (): void {
        asUser($this->admin)
            ->putJson(route('api.v1.admin.agendaItems.note.update', $this->agendaItem->id), [
                'yjs_state' => base64_encode('state'),
                'base_version' => null,
                'notes_html' => '<h2 id="a">Tema</h2><ul><li><strong>Punktas</strong></li></ul>',
            ])
            ->assertOk();

        $note = AgendaItemNote::query()->where('agenda_item_id', $this->agendaItem->id)->sole();

        expect($note->notes_html)
            ->toContain('<h2 id="a">Tema</h2>')
            ->toContain('<strong>Punktas</strong>');
    });

    /**
     * The editor autosaves its empty document as soon as it mounts. Storing that as
     * content made the agenda list mark every visited item as annotated.
     */
    test('an empty editor document is stored as no note at all', function (): void {
        asUser($this->admin)
            ->putJson(route('api.v1.admin.agendaItems.note.update', $this->agendaItem->id), [
                'yjs_state' => base64_encode('state'),
                'base_version' => null,
                'notes_html' => '<p></p>',
            ])
            ->assertOk();

        $note = AgendaItemNote::query()->where('agenda_item_id', $this->agendaItem->id)->sole();

        expect($note->notes_html)->toBeNull();
    });

    test('whitespace-only markup is stored as no note at all', function (): void {
        asUser($this->admin)
            ->putJson(route('api.v1.admin.agendaItems.note.update', $this->agendaItem->id), [
                'yjs_state' => base64_encode('state'),
                'base_version' => null,
                'notes_html' => '<p>&nbsp;</p><p><br></p>',
            ])
            ->assertOk();

        $note = AgendaItemNote::query()->where('agenda_item_id', $this->agendaItem->id)->sole();

        expect($note->notes_html)->toBeNull();
    });

    test('an image-only note keeps its content', function (): void {
        asUser($this->admin)
            ->putJson(route('api.v1.admin.agendaItems.note.update', $this->agendaItem->id), [
                'yjs_state' => base64_encode('state'),
                'base_version' => null,
                'notes_html' => '<p><img src="https://vusa.lt/a.png" alt=""></p>',
            ])
            ->assertOk();

        $note = AgendaItemNote::query()->where('agenda_item_id', $this->agendaItem->id)->sole();

        expect($note->notes_html)->toContain('<img');
    });

    test('a null snapshot stays null', function (): void {
        asUser($this->admin)
            ->putJson(route('api.v1.admin.agendaItems.note.update', $this->agendaItem->id), [
                'yjs_state' => base64_encode('state'),
                'base_version' => null,
            ])
            ->assertOk();

        $note = AgendaItemNote::query()->where('agenda_item_id', $this->agendaItem->id)->sole();

        expect($note->notes_html)->toBeNull();
    });
});
