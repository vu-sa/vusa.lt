<?php

use App\Actions\Media\AddImageMedia;
use App\Models\Calendar;
use App\Models\EventType;
use App\Models\PublicUrl;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->regularUser = makeUser($this->tenant);
    $this->calendarManager = makeCalendarManager($this->tenant);
    $this->calendarReader = makeUser($this->tenant);
    $this->calendarReader->givePermissionTo('calendars.read.padalinys');
    $this->eventType = EventType::factory()->create();
});

function makeCalendarManager($tenant): User
{
    $user = makeUser($tenant);
    $user->duties()->first()->assignRole(ResponsibilitySeeder::UNIT_COMMUNICATION);

    return $user;
}

test('calendar status and type can be changed from the index independently', function (): void {
    $calendar = Calendar::factory()->for($this->tenant)->create([
        'is_draft' => true,
        'event_type_id' => $this->eventType->id,
    ]);

    asUser($this->calendarManager)
        ->patch(route('calendar.updateIndex', $calendar), ['is_draft' => false])
        ->assertRedirect();
    $this->assertDatabaseHas('calendar', ['id' => $calendar->id, 'is_draft' => 0, 'event_type_id' => $this->eventType->id]);

    asUser($this->calendarManager)
        ->patch(route('calendar.updateIndex', $calendar), ['event_type_id' => null])
        ->assertRedirect();
    $this->assertDatabaseHas('calendar', ['id' => $calendar->id, 'is_draft' => 0, 'event_type_id' => null]);
});

test('calendar index changes require update permission and a live event type', function (): void {
    $calendar = Calendar::factory()->for($this->tenant)->create(['is_draft' => true]);

    asUser($this->calendarReader)
        ->patch(route('calendar.updateIndex', $calendar), ['is_draft' => false])
        ->assertForbidden();

    asUser($this->calendarManager)
        ->patch(route('calendar.updateIndex', $calendar), ['event_type_id' => 999999])
        ->assertSessionHasErrors('event_type_id');

    $this->assertDatabaseHas('calendar', ['id' => $calendar->id, 'is_draft' => 1]);
});

test('calendar index change cannot edit another tenant event', function (): void {
    $otherTenant = Tenant::query()->where('id', '!=', $this->tenant->id)->firstOrFail();
    $calendar = Calendar::factory()->for($otherTenant)->create(['is_draft' => true]);

    asUser($this->calendarManager)
        ->patch(route('calendar.updateIndex', $calendar), ['is_draft' => false])
        ->assertForbidden();

    $this->assertDatabaseHas('calendar', ['id' => $calendar->id, 'is_draft' => 1]);
});

describe('unauthorized access', function (): void {
    test('cannot index calendar', function (): void {
        $response = asUser($this->regularUser)->get(route('calendar.index'));
        expect($response->status())->toBe(403);
    });

    test('cannot access calendar event create page', function (): void {
        $response = asUser($this->regularUser)->get(route('calendar.create'));
        expect($response->status())->toBe(403);
    });

    test('cannot store calendar event', function (): void {
        $response = asUser($this->regularUser)->post(route('calendar.store'), [
            'title' => 'Test event',
            'description' => 'Test event description',
            // Emulate JS date picker
            'start_date' => strtotime(now()->format('Y-m-d H:i:s')) * 1000,
            'end_date' => strtotime(now()->addHour()->format('Y-m-d H:i:s')) * 1000,
        ]);
        expect($response->status())->toBe(403);
    });

    test('cannot access the calendar event edit page', function (): void {
        $calendar = Calendar::factory()->create();

        $response = asUser($this->regularUser)->get(route('calendar.edit', $calendar));
        expect($response->status())->toBe(403);
    });

    test('cannot update calendar', function (): void {
        $calendar = Calendar::factory()->create();

        $response = asUser($this->regularUser)->put(route('calendar.update', $calendar), [
            'title' => 'Test event updated',
            'description' => 'Test event description updated',
            // Emulate JS date picker
            'start_date' => strtotime(now()->addDay()->format('Y-m-d H:i:s')) * 1000,
            'end_date' => strtotime(now()->addDay()->addHour()->format('Y-m-d H:i:s')) * 1000,
        ]);
        expect($response->status())->toBe(403);
    });

    test('cannot delete calendar', function (): void {
        $calendar = Calendar::factory()->create();

        $response = asUser($this->regularUser)->delete(route('calendar.destroy', $calendar));
        expect($response->status())->toBe(403);
    });

    test('cannot duplicate calendar event', function (): void {
        $calendar = Calendar::factory()->create();

        $response = asUser($this->regularUser)->post(route('calendar.duplicate', $calendar));
        expect($response->status())->toBe(403);
    });
});

describe('authorized access', function (): void {
    test('calendar manager can access index', function (): void {
        $response = asUser($this->calendarManager)->get(route('calendar.index'));
        $response->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Calendar/IndexCalendarEvents')
                ->has('calendar')
                ->has('eventTypes')
            );
    });

    test('calendar manager can access create page', function (): void {
        $response = asUser($this->calendarManager)->get(route('calendar.create'));
        $response->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Calendar/CreateCalendarEvent')
                ->has('assignableTenants')
            );
    });

    test('calendar manager can store calendar event', function (): void {
        $calendarData = [
            'title' => ['lt' => 'Test renginys', 'en' => 'Test event'],
            'permalink' => ['lt' => 'test-renginys', 'en' => 'test-event'],
            'description' => ['lt' => 'Test aprašymas', 'en' => 'Test description'],
            'date' => now()->addDays(1)->format('Y-m-d'),
            'tenant_id' => $this->tenant->id,
            'event_type_id' => $this->eventType->id,
            'is_draft' => false,
        ];

        $response = asUser($this->calendarManager)->post(route('calendar.store'), $calendarData);
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('calendar', [
            'title->lt' => 'Test renginys',
            'title->en' => 'Test event',
            'event_type_id' => $this->eventType->id,
        ]);

        $created = Calendar::where('title->lt', 'Test renginys')->sole();
        $response->assertRedirectToRoute('calendar.edit', $created)->assertSessionHas('success');
        asUser($this->calendarManager)->get(route('calendar.edit', $created))->assertOk();
    });

    test('calendar manager can store a calendar event with a hero style', function (): void {
        $calendarData = [
            'title' => ['lt' => 'Stilius renginys', 'en' => 'Style event'],
            'permalink' => ['lt' => 'stilius-renginys', 'en' => 'style-event'],
            'description' => ['lt' => 'Aprašymas', 'en' => 'Description'],
            'date' => now()->addDays(1)->format('Y-m-d'),
            'tenant_id' => $this->tenant->id,
            'event_type_id' => $this->eventType->id,
            'hero_style' => 'split',
            'is_draft' => false,
        ];

        $response = asUser($this->calendarManager)->post(route('calendar.store'), $calendarData);
        $response->assertRedirect();

        $this->assertDatabaseHas('calendar', [
            'title->lt' => 'Stilius renginys',
            'hero_style' => 'split',
        ]);
    });

    test('calendar manager can store a main image with its focal point', function (): void {
        Storage::fake('spatieMediaLibrary');
        $staged = stageImage($this->calendarManager);
        $calendarData = [
            'title' => ['lt' => 'Renginys su fokuso tašku', 'en' => 'Event with focal point'],
            'permalink' => ['lt' => 'renginys-su-fokuso-tasku', 'en' => 'event-with-focal-point'],
            'date' => now()->addDays(1)->format('Y-m-d'),
            'tenant_id' => $this->tenant->id,
            'event_type_id' => $this->eventType->id,
            'main_image_media' => ['id' => $staged->id, 'focal_point' => '40% 25%'],
        ];

        asUser($this->calendarManager)->post(route('calendar.store'), $calendarData)->assertRedirect();

        $calendar = Calendar::query()->where('title->lt', 'Renginys su fokuso tašku')->sole();

        expect($calendar->getFirstMedia('main_image')->id)->toBe($staged->id)
            ->and($calendar->main_image_focal_point)->toBe('40% 25%')
            ->and($calendar->main_image_media['focal_point'])->toBe('40% 25%');
    });

    test('hero style defaults to card when omitted on store', function (): void {
        $calendarData = [
            'title' => ['lt' => 'Numatyto stiliaus renginys', 'en' => 'Default style event'],
            'permalink' => ['lt' => 'numatyto-stiliaus-renginys', 'en' => 'default-style-event'],
            'date' => now()->addDays(1)->format('Y-m-d'),
            'tenant_id' => $this->tenant->id,
            'event_type_id' => $this->eventType->id,
        ];

        asUser($this->calendarManager)->post(route('calendar.store'), $calendarData)->assertRedirect();

        $this->assertDatabaseHas('calendar', [
            'title->lt' => 'Numatyto stiliaus renginys',
            'hero_style' => 'card',
        ]);
    });

    test('calendar manager can access edit page with both image collections in one query', function (): void {
        Storage::fake('spatieMediaLibrary');
        $calendar = Calendar::factory()->create(['tenant_id' => $this->tenant->id]);
        $addImage = app(AddImageMedia::class);
        $mainImage = $addImage->execute($calendar, UploadedFile::fake()->image('main.jpg'), 'main_image');
        $galleryImage = $addImage->execute($calendar, UploadedFile::fake()->image('gallery.jpg'), 'images');

        DB::flushQueryLog();
        DB::enableQueryLog();
        try {
            $response = asUser($this->calendarManager)->get(route('calendar.edit', $calendar));
            $mediaQueries = collect(DB::getQueryLog())->filter(fn (array $query): bool => preg_match('/from ["`]media["`]/i', $query['query']) === 1);
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }

        $response->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Calendar/EditCalendarEvent')
                ->where('calendar.id', $calendar->id)
                ->where('calendar.main_image_media.id', $mainImage->id)
                ->where('calendar.images.0.id', $galleryImage->id)
                ->missing('calendar.media')
                ->where('canUpdate', true)
            );
        expect($mediaQueries)->toHaveCount(1);
    });

    test('edit page lists the date address only for events that predate permalinks', function (): void {
        $older = Calendar::factory()->create(['tenant_id' => $this->tenant->id, 'date' => '2025-03-14 12:00:00']);
        $older->forceFill(['created_at' => '2025-03-01 10:00:00'])->saveQuietly();
        $newer = Calendar::factory()->create(['tenant_id' => $this->tenant->id]);

        asUser($this->calendarManager)->get(route('calendar.edit', $older))
            ->assertInertia(fn ($page) => $page->where('calendar.legacy_date_urls.lt', fn ($url) => str_contains($url, '/2025/03/14/')));

        asUser($this->calendarManager)->get(route('calendar.edit', $newer))
            ->assertInertia(fn ($page) => $page->where('calendar.legacy_date_urls', ['lt' => null, 'en' => null]));
    });

    test('accessing show redirects to edit page per decision o4', function (): void {
        $calendar = Calendar::factory()->create(['tenant_id' => $this->tenant->id]);

        $response = asUser($this->calendarManager)->get(route('calendar.view', $calendar));
        $response->assertRedirect(route('calendar.edit', $calendar));
    });

    test('read-only calendar access opens the canonical editor in view mode', function (): void {
        $calendar = Calendar::factory()->create(['tenant_id' => $this->tenant->id]);

        asUser($this->calendarReader)
            ->get(route('calendar.view', $calendar))
            ->assertRedirect(route('calendar.edit', $calendar));

        asUserWithInertia($this->calendarReader)
            ->get(route('calendar.edit', $calendar))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Calendar/EditCalendarEvent')
                ->where('calendar.id', $calendar->id)
                ->where('canUpdate', false)
                ->has('assignableTenants', 1)
                ->where('assignableTenants.0.id', $this->tenant->id)
            );
    });

    test('read-only calendar access cannot update an event', function (): void {
        $calendar = Calendar::factory()->create([
            'tenant_id' => $this->tenant->id,
            'title' => ['lt' => 'Originalus renginys', 'en' => 'Original event'],
        ]);

        asUser($this->calendarReader)
            ->patch(route('calendar.update', $calendar), [])
            ->assertForbidden();

        expect($calendar->fresh()->getTranslation('title', 'lt'))->toBe('Originalus renginys');
    });

    test('calendar manager can update calendar event', function (): void {
        $calendar = Calendar::factory()->create(['tenant_id' => $this->tenant->id]);

        $updateData = [
            'title' => ['lt' => 'Atnaujintas renginys', 'en' => 'Updated event'],
            'permalink' => ['lt' => 'atnaujintas-renginys', 'en' => 'updated-event'],
            'description' => ['lt' => 'Atnaujintas aprašymas', 'en' => 'Updated description'],
            'date' => now()->addDays(2)->format('Y-m-d'),
            'tenant_id' => $this->tenant->id,
            'event_type_id' => $this->eventType->id,
            'is_draft' => true,
        ];

        $response = asUser($this->calendarManager)->put(route('calendar.update', $calendar), $updateData);
        $response->assertRedirect();

        $calendar->refresh();
        expect($calendar->getTranslation('title', 'lt'))->toBe('Atnaujintas renginys')
            ->and($calendar->getTranslation('title', 'en'))->toBe('Updated event');
    });

    test('calendar manager can clear an event type', function (): void {
        $calendar = Calendar::factory()->create([
            'tenant_id' => $this->tenant->id,
            'event_type_id' => $this->eventType->id,
        ]);

        $response = asUser($this->calendarManager)->put(route('calendar.update', $calendar), [
            'title' => ['lt' => 'Renginys be tipo', 'en' => 'Event without a type'],
            'permalink' => ['lt' => 'renginys-be-tipo', 'en' => 'event-without-a-type'],
            'date' => now()->addDays(2)->format('Y-m-d'),
            'tenant_id' => $this->tenant->id,
            'event_type_id' => null,
        ]);

        $response->assertRedirect()
            ->assertSessionDoesntHaveErrors('event_type_id');
        expect($calendar->fresh()->event_type_id)->toBeNull();
    });

    test('calendar manager can delete calendar event', function (): void {
        $calendar = Calendar::factory()->create(['tenant_id' => $this->tenant->id]);

        $response = asUser($this->calendarManager)->delete(route('calendar.destroy', $calendar));
        $response->assertRedirect();

        $this->assertSoftDeleted('calendar', [
            'id' => $calendar->id,
        ]);
    });

    test('calendar manager can duplicate calendar event', function (): void {
        Storage::fake('spatieMediaLibrary');
        $calendar = Calendar::factory()->create([
            'tenant_id' => $this->tenant->id,
            'title' => ['lt' => 'Test renginys', 'en' => 'Test event'],
            'description' => ['lt' => 'Test aprašymas', 'en' => 'Test description'],
            'is_draft' => false,
        ]);
        $original = app(AddImageMedia::class)->execute($calendar, UploadedFile::fake()->image('event.jpg'), 'images');

        $initialCount = Calendar::count();

        $response = asUser($this->calendarManager)->post(route('calendar.duplicate', $calendar));
        $response->assertStatus(302);

        // Verify a new calendar item was created
        expect(Calendar::count())->toBe($initialCount + 1);

        // Newest first, so the copy is the first row whatever its event date.
        $response->assertRedirect(route('calendar.index', ['sort' => 'created_at:desc']))
            ->assertSessionHas('success');

        // Find the duplicated calendar
        $duplicatedCalendar = Calendar::query()
            ->where('is_draft', true)
            ->latest()
            ->first();

        expect($duplicatedCalendar)->not()->toBeNull()
            ->and($duplicatedCalendar->getFirstMedia('images')->id)->not->toBe($original->id)
            ->and($calendar->fresh()->getFirstMedia('images')->id)->toBe($original->id)
            ->and($duplicatedCalendar->title)->toContain('(kopija)')
            ->and($duplicatedCalendar->is_draft)->toBeTrue()
            ->and($duplicatedCalendar->id)->not()
            ->toBe($calendar->id);
    });

});

describe('validation', function (): void {
    test('requires title for store', function (): void {
        $response = asUser($this->calendarManager)->post(route('calendar.store'), [
            'description' => ['lt' => 'Test aprašymas', 'en' => 'Test description'],
            'date' => now()->addDays(1)->format('Y-m-d'),
            'tenant_id' => $this->tenant->id,
        ]);

        $response->assertStatus(302)
            ->assertSessionHasErrors('title.lt');
    });

    test('requires date for store', function (): void {
        $response = asUser($this->calendarManager)->post(route('calendar.store'), [
            'title' => ['lt' => 'Test renginys', 'en' => 'Test event'],
            'description' => ['lt' => 'Test aprašymas', 'en' => 'Test description'],
            'tenant_id' => $this->tenant->id,
        ]);

        $response->assertStatus(302)
            ->assertSessionHasErrors('date');
    });

    test('allows storing an event without an event type', function (): void {
        $response = asUser($this->calendarManager)->post(route('calendar.store'), [
            'title' => ['lt' => 'Test renginys', 'en' => 'Test event'],
            'permalink' => ['lt' => 'test-renginys-be-tipo', 'en' => 'test-event-untyped'],
            'description' => ['lt' => 'Test aprašymas', 'en' => 'Test description'],
            'date' => now()->addDays(1)->format('Y-m-d'),
            'tenant_id' => $this->tenant->id,
        ]);

        $response->assertRedirect()
            ->assertSessionDoesntHaveErrors('event_type_id');

        $this->assertDatabaseHas('calendar', [
            'permalink->lt' => 'test-renginys-be-tipo',
            'event_type_id' => null,
        ]);
    });

    test('generates permalinks from translated titles on store', function (): void {
        $response = asUser($this->calendarManager)->post(route('calendar.store'), [
            'title' => ['lt' => 'Test renginys', 'en' => 'Test event'],
            'description' => ['lt' => 'Test aprašymas', 'en' => 'Test description'],
            'date' => now()->addDays(1)->format('Y-m-d'),
            'tenant_id' => $this->tenant->id,
        ]);

        $response->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('calendar', [
            'permalink->lt' => 'test-renginys',
            'permalink->en' => 'test-event',
        ]);
    });

    test('an English title added to a saved event gives it an English address', function (): void {
        Calendar::factory()->create(['permalink' => ['lt' => 'kitas', 'en' => 'freshers-camp'], 'date' => '2026-03-10']);
        $event = Calendar::factory()->for($this->tenant)->create([
            'title' => ['lt' => 'Stovykla', 'en' => ''],
            'permalink' => ['lt' => 'stovykla', 'en' => ''],
            'date' => '2026-08-25',
        ]);
        $payload = [
            'title' => ['lt' => 'Stovykla', 'en' => 'Freshers camp'],
            'permalink' => ['lt' => 'stovykla', 'en' => ''],
            'description' => ['lt' => 'Aprašymas', 'en' => 'Description'],
            'date' => '2026-08-25',
            'tenant_id' => $this->tenant->id,
        ];

        asUser($this->calendarManager)->patch(route('calendar.update', $event), $payload)
            ->assertRedirect()->assertSessionHasNoErrors();

        expect($event->fresh()->getTranslations('permalink'))->toBe(['lt' => 'stovykla', 'en' => 'freshers-camp-2']);

        // A later title change leaves the address alone.
        asUser($this->calendarManager)->patch(route('calendar.update', $event), [
            ...$payload,
            'title' => ['lt' => 'Stovykla', 'en' => 'Summer camp'],
            'permalink' => ['lt' => 'stovykla', 'en' => 'freshers-camp-2'],
        ])->assertSessionHasNoErrors();

        expect($event->fresh()->getTranslation('permalink', 'en'))->toBe('freshers-camp-2');
    });

    test('requires English texts for an event for all students', function (array $event, array $errors): void {
        $response = asUser($this->calendarManager)->post(route('calendar.store'), [
            'title' => ['lt' => 'Test renginys', 'en' => ''],
            'date' => '2026-06-01',
            'tenant_id' => $this->tenant->id,
            'is_international' => true,
            ...$event,
        ]);

        $errors === [] ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors($errors);
    })->with([
        'no English title' => [[], ['title.en']],
        'only a Lithuanian description' => [
            ['title' => ['lt' => 'A', 'en' => 'B'], 'description' => ['lt' => '<p>Tekstas</p>', 'en' => '']],
            ['description.en'],
        ],
        'an emptied English description' => [
            ['title' => ['lt' => 'A', 'en' => 'B'], 'description' => ['lt' => '<p>Tekstas</p>', 'en' => '<p>&nbsp;</p>']],
            ['description.en'],
        ],
        'no description at all' => [
            ['title' => ['lt' => 'A', 'en' => 'B'], 'description' => ['lt' => '<p></p>', 'en' => '']],
            [],
        ],
        'both languages' => [
            ['title' => ['lt' => 'A', 'en' => 'B'], 'description' => ['lt' => '<p>Tekstas</p>', 'en' => '<p>Text</p>']],
            [],
        ],
        'Lithuanian only' => [['is_international' => false], []],
    ]);

    test('accepts only a Facebook address as the Facebook link', function (): void {
        $payload = [
            'title' => ['lt' => 'Test renginys', 'en' => ''],
            'date' => '2026-06-01',
            'tenant_id' => $this->tenant->id,
        ];

        asUser($this->calendarManager)
            ->post(route('calendar.store'), [...$payload, 'facebook_url' => 'https://www.instagram.com/vusa.lt'])
            ->assertSessionHasErrors('facebook_url');

        asUser($this->calendarManager)
            ->post(route('calendar.store'), [...$payload, 'facebook_url' => 'https://www.facebook.com/events/123'])
            ->assertSessionHasNoErrors();
    });

    test('automatically disambiguates a permalink already used in the same year', function (): void {
        Calendar::factory()->create([
            'permalink' => ['lt' => 'metinis-renginys', 'en' => ''],
            'date' => '2026-03-10',
        ]);

        $response = asUser($this->calendarManager)->post(route('calendar.store'), [
            'title' => ['lt' => 'Test renginys', 'en' => 'Test event'],
            'permalink' => ['lt' => 'metinis-renginys', 'en' => ''],
            'description' => ['lt' => 'Test aprašymas', 'en' => 'Test description'],
            'date' => '2026-06-01',
            'tenant_id' => $this->tenant->id,
        ]);

        $response->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('calendar', [
            'permalink->lt' => 'metinis-renginys-2',
            'date' => '2026-06-01',
        ]);
    });

    test('allows the same permalink for events in different years', function (): void {
        Calendar::factory()->create([
            'permalink' => ['lt' => 'metinis-renginys', 'en' => ''],
            'date' => '2025-03-10',
        ]);

        $response = asUser($this->calendarManager)->post(route('calendar.store'), [
            'title' => ['lt' => 'Test renginys', 'en' => 'Test event'],
            'permalink' => ['lt' => 'metinis-renginys', 'en' => ''],
            'description' => ['lt' => 'Test aprašymas', 'en' => 'Test description'],
            'date' => '2026-03-10',
            'tenant_id' => $this->tenant->id,
            'event_type_id' => $this->eventType->id,
        ]);

        $response->assertStatus(302)->assertSessionDoesntHaveErrors('permalink.lt');
    });

    test('automatically avoids a permalink another event has retired', function (): void {
        $original = Calendar::factory()->for($this->tenant)->create([
            'permalink' => ['lt' => 'the-original-slug', 'en' => ''],
            'date' => '2026-03-10',
        ]);
        $original->update(['permalink' => ['lt' => 'moved-on', 'en' => '']]);

        $response = asUser($this->calendarManager)->post(route('calendar.store'), [
            'title' => ['lt' => 'Test renginys', 'en' => 'Test event'],
            'permalink' => ['lt' => 'the-original-slug', 'en' => ''],
            'description' => ['lt' => 'Test aprašymas', 'en' => 'Test description'],
            'date' => '2026-06-01',
            'tenant_id' => $this->tenant->id,
        ]);

        $response->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('calendar', ['permalink->lt' => 'the-original-slug-2']);
    });

    test('skips occupied suffixes and reserves trashed event permalinks in both languages', function (): void {
        $original = Calendar::factory()->create([
            'permalink' => ['lt' => 'renginys', 'en' => 'event'],
            'date' => '2026-03-10',
        ]);
        $original->delete();
        Calendar::factory()->create([
            'permalink' => ['lt' => 'renginys-2', 'en' => 'event-2'],
            'date' => '2026-03-10',
        ]);

        asUser($this->calendarManager)->post(route('calendar.store'), [
            'title' => ['lt' => 'Renginys', 'en' => 'Event'],
            'permalink' => ['lt' => '', 'en' => ''],
            'date' => '2026-06-01',
            'tenant_id' => $this->tenant->id,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('calendar', [
            'permalink->lt' => 'renginys-3',
            'permalink->en' => 'event-3',
        ]);
    });

    test('keeps missing English translations empty and handles titles without slug characters', function (): void {
        asUser($this->calendarManager)->post(route('calendar.store'), [
            'title' => ['lt' => '🎉', 'en' => ''],
            'date' => '2026-06-01',
            'tenant_id' => $this->tenant->id,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $calendar = Calendar::query()->where('permalink->lt', 'event')->firstOrFail();
        expect($calendar->getTranslation('permalink', 'en', false))->toBe('');
    });

    test('rejects conflicting permalinks when explicitly editing an existing event', function (): void {
        Calendar::factory()->create([
            'permalink' => ['lt' => 'taken', 'en' => ''],
            'date' => '2026-03-10',
        ]);
        $event = Calendar::factory()->for($this->tenant)->create([
            'permalink' => ['lt' => 'original', 'en' => ''],
            'date' => '2026-03-10',
        ]);

        asUser($this->calendarManager)->put(route('calendar.update', $event), [
            'title' => ['lt' => 'Renginys', 'en' => 'Event'],
            'permalink' => ['lt' => 'taken', 'en' => ''],
            'date' => '2026-03-10',
            'tenant_id' => $this->tenant->id,
        ])->assertSessionHasErrors('permalink.lt');

        expect($event->fresh()->getTranslation('permalink', 'lt'))->toBe('original');
    });

    test('keeps automatically disambiguated long permalinks within the length limit', function (): void {
        Calendar::factory()->create([
            'permalink' => ['lt' => str_repeat('a', 255), 'en' => ''],
            'date' => '2026-03-10',
        ]);

        asUser($this->calendarManager)->post(route('calendar.store'), [
            'title' => ['lt' => str_repeat('a', 256), 'en' => ''],
            'permalink' => ['lt' => str_repeat('a', 256), 'en' => ''],
            'date' => '2026-06-01',
            'tenant_id' => $this->tenant->id,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('calendar', ['permalink->lt' => str_repeat('a', 253).'-2']);
    });

    test('an event can re-adopt its own retired permalink', function (): void {
        $event = Calendar::factory()->for($this->tenant)->create([
            'permalink' => ['lt' => 'went-away', 'en' => ''],
            'date' => '2026-03-10',
        ]);
        $originalPermalink = $event->getTranslation('permalink', 'lt', false);
        $event->update(['permalink' => ['lt' => 'temporarily-elsewhere', 'en' => '']]);

        $response = asUser($this->calendarManager)->put(route('calendar.update', $event), [
            'title' => ['lt' => 'Test renginys', 'en' => 'Test event'],
            'permalink' => ['lt' => $originalPermalink, 'en' => ''],
            'description' => ['lt' => 'Test aprašymas', 'en' => 'Test description'],
            'date' => '2026-03-10',
            'tenant_id' => $this->tenant->id,
            'event_type_id' => $this->eventType->id,
        ]);

        $response->assertStatus(302)->assertSessionDoesntHaveErrors('permalink.lt');
    });

    test('requires tenant_id for store', function (): void {
        $response = asUser($this->calendarManager)->post(route('calendar.store'), [
            'title' => ['lt' => 'Test renginys', 'en' => 'Test event'],
            'description' => ['lt' => 'Test aprašymas', 'en' => 'Test description'],
            'date' => now()->addDays(1)->format('Y-m-d'),
        ]);

        $response->assertStatus(302)
            ->assertSessionHasErrors('tenant_id');
    });

    test('requires valid date format for store', function (): void {
        $response = asUser($this->calendarManager)->post(route('calendar.store'), [
            'title' => ['lt' => 'Test renginys', 'en' => 'Test event'],
            'permalink' => ['lt' => 'test-renginys', 'en' => 'test-event'],
            'description' => ['lt' => 'Test aprašymas', 'en' => 'Test description'],
            'date' => 'invalid-date',
            'tenant_id' => $this->tenant->id,
        ]);

        $response->assertStatus(302)
            ->assertSessionHasErrors('date');
    });

    test('rejects an invalid hero style value on store', function (): void {
        $response = asUser($this->calendarManager)->post(route('calendar.store'), [
            'title' => ['lt' => 'Test renginys', 'en' => 'Test event'],
            'description' => ['lt' => 'Test aprašymas', 'en' => 'Test description'],
            'date' => now()->addDays(1)->format('Y-m-d'),
            'tenant_id' => $this->tenant->id,
            'hero_style' => 'bogus',
        ]);

        $response->assertStatus(302)
            ->assertSessionHasErrors('hero_style');
    });

    test('saves gallery images to calendar as normalized media', function (): void {
        Storage::fake('spatieMediaLibrary');
        $image = UploadedFile::fake()->image('calendar-image.jpg', 800, 600);

        $calendarData = [
            'date' => now()->addDays(1)->format('Y-m-d'),
            'title' => ['lt' => 'Renginys su nuotrauka', 'en' => 'Event with Image'],
            'permalink' => ['lt' => 'renginys-su-nuotrauka', 'en' => 'event-with-image'],
            'description' => ['lt' => 'Aprašymas', 'en' => 'Description'],
            'tenant_id' => $this->tenant->id,
            'event_type_id' => $this->eventType->id,
            'images' => [$image],
        ];

        asUser($this->calendarManager)->post(route('calendar.store'), $calendarData)->assertSessionHasNoErrors();

        $media = Calendar::query()->where('title->lt', 'Renginys su nuotrauka')->sole()->getFirstMedia('images');

        expect($media->mime_type)->toBe('image/webp')
            ->and($media->getCustomProperty('width'))->toBe(800);
    });
});

describe('tenant isolation', function (): void {
    test('cannot store a calendar event for another tenant', function (): void {
        $otherTenant = Tenant::query()->whereKeyNot($this->tenant->id)->first();

        $response = asUser($this->calendarManager)->post(route('calendar.store'), [
            'title' => ['lt' => 'Svetimas renginys', 'en' => 'Foreign event'],
            'description' => ['lt' => 'Aprašymas', 'en' => 'Description'],
            'date' => now()->addDays(1)->format('Y-m-d'),
            'tenant_id' => $otherTenant->id,
        ]);

        $response->assertStatus(302)->assertSessionHasErrors('tenant_id');

        expect(Calendar::query()->where('tenant_id', $otherTenant->id)->exists())->toBeFalse();
    });

    test('cannot move an existing calendar event to another tenant', function (): void {
        $otherTenant = Tenant::query()->whereKeyNot($this->tenant->id)->first();
        $calendar = Calendar::factory()->create(['tenant_id' => $this->tenant->id]);

        $response = asUser($this->calendarManager)->patch(route('calendar.update', $calendar->id), [
            'title' => ['lt' => 'Renginys', 'en' => 'Event'],
            'description' => ['lt' => 'Aprašymas', 'en' => 'Description'],
            'date' => now()->addDays(1)->format('Y-m-d'),
            'tenant_id' => $otherTenant->id,
        ]);

        $response->assertStatus(302)->assertSessionHasErrors('tenant_id');

        expect($calendar->fresh()->tenant_id)->toBe($this->tenant->id);
    });

});

describe('relationships', function (): void {
    test('can duplicate calendar with proper translations', function (): void {
        $calendar = Calendar::factory()->create([
            'tenant_id' => $this->tenant->id,
            'title' => ['lt' => 'Lietuviškas renginys', 'en' => 'English event'],
            'description' => ['lt' => 'Lietuviškas aprašymas', 'en' => 'English description'],
            'is_draft' => false,
        ]);

        $initialCount = Calendar::count();

        $response = asUser($this->calendarManager)->post(route('calendar.duplicate', $calendar));
        $response->assertStatus(302);

        // Verify a new calendar item was created
        expect(Calendar::count())->toBe($initialCount + 1);

        // Find the duplicated calendar
        $duplicatedCalendar = Calendar::query()
            ->where('is_draft', true)
            ->latest()
            ->first();

        // Verify the duplicated calendar has proper translations
        expect($duplicatedCalendar)->not()->toBeNull();
        expect($duplicatedCalendar->getTranslation('title', 'lt'))->toContain('(kopija)')
            ->toContain('Lietuviškas renginys')
            ->and($duplicatedCalendar->getTranslation('title', 'en'))->toContain('(copy)')
            ->toContain('English event')
            ->and($duplicatedCalendar->is_draft)->toBeTrue()
            ->and($duplicatedCalendar->id)->not()
            ->toBe($calendar->id);
    });

});

test('a gallery image can only be deleted through its own event', function (): void {
    Storage::fake('spatieMediaLibrary');
    $event = Calendar::factory()->for($this->tenant)->create();
    $otherEvent = Calendar::factory()->for($this->tenant)->create();
    $image = app(AddImageMedia::class)->execute($event, UploadedFile::fake()->image('event.jpg'), 'images');

    asUser($this->calendarManager)->post(route('calendar.destroyMedia', [$otherEvent, $image]))
        ->assertNotFound();
    $this->assertModelExists($image);

    asUser($this->calendarManager)->post(route('calendar.destroyMedia', [$event, $image]))
        ->assertRedirect();
    $this->assertModelMissing($image);
});

describe('public URL history', function (): void {
    beforeEach(function (): void {
        $this->calendar = Calendar::factory()->for($this->tenant)->create();
    });

    test('can delete a legacy public url', function (): void {
        $legacy = PublicUrl::factory()->create([
            'urlable_type' => $this->calendar->getMorphClass(),
            'urlable_id' => $this->calendar->id,
        ]);

        asUser($this->calendarManager)
            ->delete(route('calendar.publicUrls.destroy', [$this->calendar, $legacy]))
            ->assertStatus(302)
            ->assertSessionHas('info');

        $this->assertDatabaseMissing('public_urls', ['id' => $legacy->id]);
    });

    test('cannot delete a public url belonging to another event', function (): void {
        $otherEvent = Calendar::factory()->for($this->tenant)->create();
        $foreign = PublicUrl::factory()->create([
            'urlable_type' => $otherEvent->getMorphClass(),
            'urlable_id' => $otherEvent->id,
        ]);

        asUser($this->calendarManager)
            ->delete(route('calendar.publicUrls.destroy', [$this->calendar, $foreign]))
            ->assertNotFound();

        $this->assertDatabaseHas('public_urls', ['id' => $foreign->id]);
    });

    test('user without update permission cannot delete a public url', function (): void {
        $legacy = PublicUrl::factory()->create([
            'urlable_type' => $this->calendar->getMorphClass(),
            'urlable_id' => $this->calendar->id,
        ]);

        asUser($this->regularUser)
            ->delete(route('calendar.publicUrls.destroy', [$this->calendar, $legacy]))
            ->assertStatus(403);

        $this->assertDatabaseHas('public_urls', ['id' => $legacy->id]);
    });
});
