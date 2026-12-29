<?php

use App\Enums\InstitutionScope;
use App\Enums\ResponsibilityPurpose;
use App\Models\Cadence;
use App\Models\Calendar;
use App\Models\Duty;
use App\Models\FileableFile;
use App\Models\Institution;
use App\Models\InstitutionCheckIn;
use App\Models\InstitutionLink;
use App\Models\InstitutionSecretary;
use App\Models\InstitutionType;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Typesense\MeetingSearchLock;
use App\Settings\MeetingSettings;
use App\Support\MorphMap;
use App\Tasks\Enums\ActionType;
use Carbon\Carbon;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();

    // Create a basic user for authorization tests
    $this->user = makeUser($this->tenant);

    // Create an admin user with Communication Coordinator role
    $this->admin = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->tenant);

    // Create an institution for testing
    $this->institution = Institution::factory()->for($this->tenant)->create();

    $this->meetingType = InstitutionType::factory()->create();

    // Record initial DB counts
    $this->initialMeetingCount = Meeting::count();
    $this->initialAgendaItemCount = AgendaItem::count();
});

// Authorization tests from MeetingTest.php
describe('authorization tests', function (): void {
    describe('regular user', function (): void {
        test('cannot create a meeting without permission', function (): void {
            $startTime = Carbon::now()->addDays(1)->format('Y-m-d H:i:s');

            asUser($this->user)
                ->post(route('meetings.store'), [
                    'start_time' => $startTime,
                    'institution_id' => $this->institution->id,
                ])
                ->assertStatus(403);

            expect(Meeting::count())->toEqual($this->initialMeetingCount);
        });

        test('browses the meetings index without permission — the search key limits it to public ones', function (): void {
            asUserWithInertia($this->user)
                ->get(route('meetings.index'))
                ->assertOk()
                ->assertInertia(fn ($page) => $page->has('defaultTenantShortnames'));
        });
    });

    describe('admin user', function (): void {
        test('can access meetings index with permission', function (): void {
            asUserWithInertia($this->admin)
                ->get(route('meetings.index'))
                ->assertOk()
                ->assertInertia(fn ($page) => $page->component('Admin/Representation/IndexMeeting'));
        });

        test('stores a start sent with a UTC offset at its Vilnius hour', function (): void {
            asUser($this->admin)
                ->post(route('meetings.store'), [
                    'start_time' => '2026-07-01T15:00:00.000Z',
                    'institution_id' => $this->institution->id,
                    'type' => 'in-person',
                ])
                ->assertSessionHasNoErrors();

            expect($this->institution->meetings()->sole()->start_time->format('Y-m-d H:i'))->toBe('2026-07-01 18:00');
        });

        test('can create a meeting with permission', function (): void {
            $startTime = Carbon::now()->addDays(1)->format('Y-m-d H:i:s');

            $response = asUser($this->admin)
                ->post(route('meetings.store'), [
                    'start_time' => $startTime,
                    'institution_id' => $this->institution->id,
                ]);

            $response->assertStatus(302);
            $response->assertSessionHas('success', 'Posėdis sėkmingai sukurtas.');

            expect(Meeting::count())->toEqual($this->initialMeetingCount + 1);

            $meeting = Meeting::latest('id')->first();
            expect($meeting)->not->toBeNull()
                ->and($meeting->institutions()->count())->toEqual(1)
                ->and($meeting->institutions->first()->id)->toEqual($this->institution->id);
        });

        test('cannot create a meeting with invalid data', function (): void {
            $priorCount = Meeting::count();

            $response = asUser($this->admin)
                ->post(route('meetings.store'), [
                    'start_time' => null,
                    'institution_id' => $this->institution->id,
                ]);

            $response->assertStatus(302);
            $response->assertSessionHasErrors(['start_time']);

            expect(Meeting::count())->toEqual($priorCount);
        });

        test('meeting title is automatically generated', function (): void {
            $futureDate = Carbon::now()->addDays(1);
            $startTime = $futureDate->format('Y-m-d H:i:s');

            asUser($this->admin)
                ->post(route('meetings.store'), [
                    'start_time' => $startTime,
                    'institution_id' => $this->institution->id,
                ]);

            $meeting = Meeting::latest('id')->first();

            // Get the expected format but don't check exact equality since test locale might differ
            expect($meeting->title)->toContain($futureDate->format('Y'));
            expect($meeting->title)->toContain('posėdis');
        });
    });
});

describe('end-to-end refactored meeting flow', function (): void {
    test('creating and managing a full meeting', function (): void {
        $initialMeetingCount = Meeting::count();
        $initialAgendaItemCount = AgendaItem::count();

        // 1. Create a meeting
        $startTime = Carbon::now()->addDays(1)->format('Y-m-d H:i:s');

        $response = asUser($this->admin)
            ->post(route('meetings.store'), [
                'start_time' => $startTime,
                'institution_id' => $this->institution->id,
            ]);

        $meeting = Meeting::latest('id')->first();
        expect($meeting)->not->toBeNull();

        // 2. Add agenda items - make sure to clear any existing items first
        $meeting->agendaItems()->delete(); // Ensure we start with 0 items

        $response = asUser($this->admin)
            ->post(route('agendaItems.store'), [
                'meeting_id' => $meeting->id,
                'agendaItemTitles' => ['Discussion item', 'Decision item', 'Information item'],
            ]);

        $response->assertSessionHas('success');
        expect($meeting->fresh()->agendaItems()->count())->toEqual(3);

        // 3. Update an agenda item with votes
        $agendaItem = $meeting->agendaItems()->first();

        $response = asUser($this->admin)
            ->patch(route('agendaItems.update', $agendaItem->id), [
                'title' => 'Updated discussion',
                'description' => 'This is an important discussion',
                'type' => 'voting',
                'votes' => [
                    [
                        'is_main' => true,
                        'decision' => 'positive',
                        'student_vote' => 'neutral',
                        'student_benefit' => 'positive',
                    ],
                ],
            ]);

        $response->assertSessionHas('success');

        $agendaItem->refresh();
        expect($agendaItem->title)->toEqual('Updated discussion')
            ->and($agendaItem->description)->toEqual('This is an important discussion');

        // Check the vote was created
        $vote = $agendaItem->votes()->first();
        expect($vote)->not->toBeNull()
            ->and($vote->decision)->toEqual('positive');

        // 4. Delete an agenda item
        $agendaItemToDelete = $meeting->agendaItems()->skip(1)->first();

        $response = asUser($this->admin)
            ->delete(route('agendaItems.destroy', $agendaItemToDelete->id));

        $response->assertSessionHas('success');
        expect($meeting->fresh()->agendaItems()->count())->toEqual(2);

        // 5. Add more agenda items later
        $response = asUser($this->admin)
            ->post(route('agendaItems.store'), [
                'meeting_id' => $meeting->id,
                'agendaItemTitles' => ['Late addition item'],
            ]);

        $response->assertSessionHas('success');
        expect($meeting->fresh()->agendaItems()->count())->toEqual(3);

        // 6. View the complete meeting
        $response = asUser($this->admin)
            ->get(route('meetings.show', $meeting->id));

        $response->assertStatus(200);

        // 7. Clean up. Deleting is reversible, so the agenda survives until the meeting
        // is permanently deleted.
        $meeting->delete();
        expect(Meeting::count())->toEqual($initialMeetingCount)
            ->and(AgendaItem::count())->toEqual($initialAgendaItemCount + 3);

        $meeting->forceDelete();
        expect(AgendaItem::count())->toEqual($initialAgendaItemCount);
    });
});

describe('meeting show payload', function (): void {
    test('shows the public link after creating a meeting for another tenant', function (): void {
        $otherTenant = Tenant::factory()->create(['alias' => 'other']);
        $institution = Institution::factory()->for($otherTenant)->create();
        $institution->types()->attach($this->meetingType);
        app(MeetingSettings::class)->fill([
            'public_meeting_institution_type_ids' => [$this->meetingType->id],
        ])->save();
        $admin = makeAdminUser($this->tenant);

        $response = asUser($admin)->post(route('meetings.store'), [
            'start_time' => Carbon::now()->addDay()->format('Y-m-d H:i'),
            'institution_id' => $institution->id,
        ]);

        $meeting = Meeting::latest('id')->firstOrFail();
        $response->assertRedirect(route('meetings.show', $meeting));

        asUserWithInertia($admin)->get(route('meetings.show', $meeting))
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Representation/ShowMeeting')
                ->where('publicVisibility.mode', 'public_page')
                ->where('publicVisibility.url', route('publicMeetings.show', [
                    'subdomain' => 'other',
                    'lang' => app()->getLocale(),
                    'meeting' => $meeting,
                ]))
            );
    });

    test('a non-public meeting is visible through its published calendar event', function (): void {
        $meeting = Meeting::factory()->create(['start_time' => now()->addDay()]);
        $meeting->institutions()->attach($this->institution);
        $event = Calendar::factory()->create(['tenant_id' => $this->tenant->id, 'meeting_id' => $meeting->id, 'is_draft' => false]);

        asUserWithInertia($this->admin)->get(route('meetings.show', $meeting))
            ->assertInertia(fn ($page) => $page
                ->where('publicVisibility.mode', 'calendar_event')
                ->where('publicVisibility.url', $event->publicUrl(app()->getLocale()))
            );

        $event->update(['is_draft' => true]);

        asUserWithInertia($this->admin)->get(route('meetings.show', $meeting))
            ->assertInertia(fn ($page) => $page
                ->where('publicVisibility.mode', 'calendar_draft')
                ->where('publicVisibility.url', null)
            );
    });

    test('a past meeting shows former representatives without their contact details', function (): void {
        $meeting = Meeting::factory()->create(['start_time' => now()->subYear()]);
        $meeting->institutions()->attach($this->institution);
        $duty = Duty::factory()->for($this->institution)->create();
        grantPurpose($duty, ResponsibilityPurpose::StudentRepresentation);
        $current = User::factory()->create(['email' => 'current@example.com', 'phone' => '+37060000002']);
        $current->duties()->attach($duty, ['start_date' => now()->subYears(2)->toDateString(), 'end_date' => null]);
        $former = User::factory()->create(['email' => 'former@example.com', 'phone' => '+37060000003']);
        $former->duties()->attach($duty, ['start_date' => now()->subYears(2)->toDateString(), 'end_date' => now()->subMonth()->toDateString()]);

        asUser($this->admin)->get(route('meetings.show', $meeting))
            ->assertInertia(fn (Assert $page) => $page
                ->where('representatives', fn ($rows) => collect($rows)->keyBy('id')->pipe(fn ($byId) => $byId[$current->id]['email'] === 'current@example.com'
                    && $byId[$current->id]['phone'] === '+37060000002'
                    && $byId[$former->id]['email'] === null
                    && $byId[$former->id]['phone'] === null
                    && is_string($byId[$former->id]['name']))));
    });

    test('types file, people and attachable institution payloads', function (): void {
        $meeting = Meeting::factory()->create(['start_time' => now()->addDay()]);
        $meeting->institutions()->attach($this->institution);
        $duty = Duty::factory()->for($this->institution)->create();
        grantPurpose($duty, ResponsibilityPurpose::StudentRepresentation);
        $representative = User::factory()->create(['profile_photo_path' => null]);
        $representative->duties()->attach($duty, ['start_date' => now()->subMonth()->toDateString(), 'end_date' => null]);

        $cadence = Cadence::factory()->create([
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
        ]);
        $secretary = User::factory()->create(['profile_photo_path' => null]);
        InstitutionSecretary::create([
            'institution_id' => $this->institution->id,
            'cadence_id' => $cadence->id,
            'user_id' => $secretary->id,
        ]);

        $attachable = Institution::factory()->for($this->tenant)->create();
        $adminDuty = Duty::factory()->for($attachable)->create();
        $this->admin->duties()->attach($adminDuty, ['start_date' => now()->subMonth()->toDateString(), 'end_date' => null]);

        $file = FileableFile::factory()->protocol()->create([
            'fileable_type' => MorphMap::alias(Meeting::class),
            'fileable_id' => $meeting->id,
            'file_date' => '2025-02-01',
            'size_bytes' => 2048,
            'public_link' => null,
            'public_link_permission_id' => 'private-permission-id',
        ]);
        FileableFile::factory()->deletedExternally()->create([
            'fileable_type' => MorphMap::alias(Meeting::class),
            'fileable_id' => $meeting->id,
            'file_date' => '2025-03-01',
        ]);

        asUser($this->admin)->get(route('meetings.show', $meeting))
            ->assertInertia(fn (Assert $page) => $page
                ->missing('files')
                ->reloadOnly('files', fn (Assert $files) => $files
                    ->has('files', 1, fn (Assert $row) => $row
                        ->where('id', $file->id)
                        ->whereType('name', 'string')
                        ->where('file_type', FileableFile::TYPE_PROTOCOL)
                        ->whereType('file_date', 'string')
                        ->where('size_bytes', 2048)
                        ->where('formatted_size', '2 KB')
                        ->where('public_link', null)
                        ->missing('public_link_permission_id')
                        ->etc()
                    )
                )
                ->has('representatives', 1, fn (Assert $row) => $row
                    ->where('id', $representative->id)
                    ->whereType('name', 'string')
                    ->where('profile_photo_path', null)
                    ->whereType('profile_photo_focal_point', 'string|null')
                    ->whereType('email', 'string|null')
                    ->whereType('phone', 'string|null')
                    ->missing('facebook_url')
                    ->whereType('pronouns', 'string|null')
                    ->whereType('show_pronouns', 'boolean')
                    ->missing('duties')
                    ->missing('password')
                    ->missing('notification_preferences')
                    ->etc()
                )
                ->missing('secretaries')
                ->missing('availableInstitutionsForAttach')
                ->reloadOnly('availableInstitutionsForAttach', fn (Assert $options) => $options
                    ->where('availableInstitutionsForAttach', fn ($rows) => collect($rows)->contains(
                        fn ($row) => $row['id'] === $attachable->id
                            && is_string($row['name'])
                            && is_bool($row['is_active'])
                            && $row['tenant_shortname'] === $this->tenant->shortname
                    ))
                )
            );
    });

    test('loads task and document panels only when requested', function (): void {
        $meeting = Meeting::factory()->create(['start_time' => now()->addDay()]);
        $meeting->institutions()->attach($this->institution);
        $task = $meeting->tasks()->create([
            'name' => 'Deferred task',
            'action_type' => ActionType::Manual,
            'metadata' => ['items_total' => 2, 'items_completed' => 1],
        ]);
        $task->users()->attach($this->admin);

        $response = asUser($this->admin)->get(route('meetings.show', $meeting));

        $response->assertInertia(fn ($page) => $page
            ->component('Admin/Representation/ShowMeeting')
            ->where('completion.status', 'no_items')
            ->where('completion.missingActions.0.type', 'agenda_missing')
            ->where('abilities.update', true)
            ->where('abilities.delete', true)
            ->where('abilities.createAgendaItems', true)
            ->missing('meeting.tasks')
            ->missing('meeting.documents')
            ->missing('tasks')
            ->missing('documents')
            ->missing('pendingDocuments')
            ->missing('files')
            ->where('filesCount', 0)
            ->missing('availableInstitutionsForAttach')
            ->whereType('incompleteTasksCount', 'integer')
            ->where('commentsCount', 0)
            ->reloadOnly(['tasks', 'documents', 'pendingDocuments'], fn ($page) => $page
                ->has('tasks', 1)
                ->where('tasks.0.name', 'Deferred task')
                ->has('tasks.0', fn (Assert $row) => $row
                    ->where('id', $task->id)
                    ->where('action_type', 'manual')
                    ->whereType('created_at', 'string')
                    ->whereType('updated_at', 'string')
                    ->whereType('due_date', 'string|null')
                    ->where('progress', ['current' => 1, 'total' => 2, 'percentage' => 50])
                    ->whereType('can_update', 'boolean')
                    ->whereType('is_overdue', 'boolean')
                    ->whereType('can_be_manually_completed', 'boolean')
                    ->where('taskable.id', $meeting->id)
                    ->where('users.0.id', $this->admin->id)
                    ->whereType('users.0.profile_photo_path', 'string|null')
                    ->missing('can_delete')
                    ->etc()
                )
                ->has('documents')
            )
        );
    });
});

describe('read-only public meeting record', function (): void {
    beforeEach(function (): void {
        $publicType = InstitutionType::factory()->create();
        app(MeetingSettings::class)->fill(['public_meeting_institution_type_ids' => [$publicType->id]])->save();

        $this->publicInstitution = Institution::factory()->for($this->tenant)->create();
        $this->publicInstitution->types()->attach($publicType);

        $this->publicMeeting = Meeting::factory()->create(['start_time' => now()->subDay()]);
        $this->publicMeeting->institutions()->attach($this->publicInstitution);
        $this->agendaItem = AgendaItem::factory()->for($this->publicMeeting)->create();
        $this->publicMeeting->tasks()->create(['name' => 'Internal task']);
    });

    test('a member without meeting access reads the agenda of a public meeting only', function (): void {
        FileableFile::factory()->create([
            'fileable_type' => MorphMap::alias(Meeting::class),
            'fileable_id' => $this->publicMeeting->id,
        ]);

        asUserWithInertia($this->user)->get(route('meetings.show', $this->publicMeeting))
            ->assertOk()
            ->assertJsonMissingPath('liveProps')
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Representation/ShowMeeting')
                ->where('readOnly', true)
                ->has('meeting.agenda_items', 1)
                ->missing('files')
                ->where('filesCount', 0)
                ->missing('tasks')
                ->missing('documents')
                ->missing('secretaries')
                ->where('recordNavigation', null)
                ->where('abilities.update', false)
                ->where('meeting.agenda_items.0.can.update', false)
                ->missing('meeting.comments')
                ->missing('meeting.fileable_files')
            );
    });

    test('filesCount counts only available files for viewers who may open the meeting', function (): void {
        FileableFile::factory()->count(2)->create([
            'fileable_type' => MorphMap::alias(Meeting::class),
            'fileable_id' => $this->publicMeeting->id,
        ]);
        FileableFile::factory()->create([
            'fileable_type' => MorphMap::alias(Meeting::class),
            'fileable_id' => $this->publicMeeting->id,
            'deleted_externally_at' => now(),
        ]);

        asUserWithInertia(makeAdminUser($this->tenant))->get(route('meetings.show', $this->publicMeeting))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('filesCount', 2));
    });

    test('a member without meeting access cannot open a non-public meeting', function (): void {
        $meeting = Meeting::factory()->create();
        $meeting->institutions()->attach($this->institution);

        asUser($this->user)->get(route('meetings.show', $meeting))->assertForbidden();
    });

    test('a member with meeting access gets the full record', function (): void {
        $response = asUserWithInertia(makeAdminUser($this->tenant))->get(route('meetings.show', $this->publicMeeting))
            ->assertInertia(fn ($page) => $page->where('readOnly', false));

        $props = ['meeting', 'representatives', 'abilities', 'completion', 'publicVisibility', 'incompleteTasksCount'];
        $metadata = [
            'listeners' => [['channel' => ['name' => "records.meeting.{$this->publicMeeting->id}", 'type' => 'private'], 'events' => ['record.updated']]],
            'throttle' => 500,
        ];
        $response->assertJsonPath('liveProps', array_fill_keys($props, $metadata));
    });

    test('a public agenda item opens read-only, without its notes', function (): void {
        $this->agendaItem->note()->create(['notes_html' => '<p>Private</p>']);

        asUserWithInertia($this->user)->get(route('agendaItems.show', $this->agendaItem))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Representation/ShowAgendaItem')
                ->where('readOnly', true)
                ->where('abilities.update', false)
                ->missing('agendaItem.note')
            );
    });

    test('a private agenda item stays forbidden', function (): void {
        $meeting = Meeting::factory()->create();
        $meeting->institutions()->attach($this->institution);
        $item = AgendaItem::factory()->for($meeting)->create();

        asUser($this->user)->get(route('agendaItems.show', $item))->assertForbidden();
        asUser($this->user)->get(route('agendaItems.edit', $item))->assertForbidden();
    });
});

describe('joint meeting institution management', function (): void {
    beforeEach(function (): void {
        $this->meeting = Meeting::factory()->create(['start_time' => Carbon::now()->addDays(1)]);
        $this->meeting->institutions()->attach($this->institution->id);
        $this->secondInstitution = Institution::factory()->for($this->tenant)->create();
    });

    test('is_joint returns false for single institution', function (): void {
        expect($this->meeting->is_joint)->toBeFalse();
    });

    test('is_joint returns true for multiple institutions', function (): void {
        $this->meeting->institutions()->attach($this->secondInstitution->id);
        $this->meeting->unsetRelation('institutions');

        expect($this->meeting->is_joint)->toBeTrue();
    });

    test('admin can attach an additional institution', function (): void {
        InstitutionLink::factory()->create([
            'source_institution_id' => $this->admin->duties()->first()->institution_id,
            'target_institution_id' => $this->secondInstitution->id,
        ]);
        asUser($this->admin)
            ->post(route('meetings.institutions.attach', $this->meeting), [
                'institution_id' => $this->secondInstitution->id,
            ])
            ->assertStatus(302)
            ->assertSessionHas('success');

        expect($this->meeting->fresh()->institutions()->count())->toBe(2);
    });

    test('cannot attach an already-attached institution', function (): void {
        asUser($this->admin)
            ->post(route('meetings.institutions.attach', $this->meeting), [
                'institution_id' => $this->institution->id,
            ])
            ->assertSessionHasErrors(['institution_id']);

        expect($this->meeting->fresh()->institutions()->count())->toBe(1);
    });

    test('unauthorized user cannot attach institution', function (): void {
        asUser($this->user)
            ->post(route('meetings.institutions.attach', $this->meeting), [
                'institution_id' => $this->secondInstitution->id,
            ])
            ->assertStatus(403);

        expect($this->meeting->fresh()->institutions()->count())->toBe(1);
    });

    test('admin can detach an institution when multiple exist', function (): void {
        $this->meeting->institutions()->attach($this->secondInstitution->id);

        asUser($this->admin)
            ->delete(route('meetings.institutions.detach', [$this->meeting, $this->secondInstitution]))
            ->assertStatus(302)
            ->assertSessionHas('success');

        expect($this->meeting->fresh()->institutions()->count())->toBe(1);
    });

    test('cannot detach the last institution', function (): void {
        asUser($this->admin)
            ->delete(route('meetings.institutions.detach', [$this->meeting, $this->institution]))
            ->assertStatus(302)
            ->assertSessionHas('error');

        expect($this->meeting->fresh()->institutions()->count())->toBe(1);
    });
});

describe('meeting participants', function (): void {
    test('a former member keeps the meetings of their term, not the ones after it', function (): void {
        $member = makeUser($this->tenant);
        $duty = $member->duties()->first();
        $duty->pivot->start_date = now()->subYear();
        $duty->pivot->end_date = now()->subMonth();
        $duty->pivot->save();

        $during = Meeting::factory()->hasAttached($duty->institution)->create(['start_time' => now()->subMonths(6)]);
        $after = Meeting::factory()->hasAttached($duty->institution)->create(['start_time' => now()->subWeek()]);

        asUser($member)->get(route('meetings.show', $during))->assertOk();
        asUser($member)->get(route('meetings.show', $after))->assertForbidden();
    });
});

describe('relationship-based meeting access', function (): void {
    test('user can view meeting via authorized institution relationship', function (): void {
        // Create two institutions
        $sourceInstitution = Institution::factory()->for($this->tenant)->create();
        $targetInstitution = Institution::factory()->for($this->tenant)->create();

        InstitutionLink::factory()->create(['source_institution_id' => $sourceInstitution->id, 'target_institution_id' => $targetInstitution->id]);

        // Create a meeting for the target institution
        $meeting = Meeting::factory()->create([
            'start_time' => Carbon::now()->addDays(1),
        ]);
        $meeting->institutions()->attach($targetInstitution->id);

        // Create a user with a duty at the source institution
        $user = makeUser($this->tenant);
        $duty = Duty::factory()->for($sourceInstitution)->create();
        $duty->users()->attach($user->id, [
            'start_date' => Carbon::now()->subMonth(),
        ]);

        // User should be able to view the meeting via authorized relationship
        $response = asUser($user)->get(route('meetings.show', $meeting->id));
        $response->assertStatus(200);
    });

    test('user cannot view meeting via non-bidirectional incoming relationship', function (): void {
        // Create two institutions
        $sourceInstitution = Institution::factory()->for($this->tenant)->create();
        $targetInstitution = Institution::factory()->for($this->tenant)->create();

        // Create a relationship where source -> target (source is authorized to see target's meetings)
        InstitutionLink::factory()->create(['source_institution_id' => $sourceInstitution->id, 'target_institution_id' => $targetInstitution->id]);

        // Create a meeting for the SOURCE institution
        $meeting = Meeting::factory()->create([
            'start_time' => Carbon::now()->addDays(1),
        ]);
        $meeting->institutions()->attach($sourceInstitution->id);

        // Create a user with a duty at the TARGET institution (incoming relationship side)
        $user = makeUser($this->tenant);
        $duty = Duty::factory()->for($targetInstitution)->create();
        $duty->users()->attach($user->id, [
            'start_date' => Carbon::now()->subMonth(),
        ]);

        // User should NOT be able to view the meeting (incoming relationship is not authorized)
        $response = asUser($user)->get(route('meetings.show', $meeting->id));
        $response->assertStatus(403);
    });

    test('user can view meeting via bidirectional incoming relationship', function (): void {
        // Create two institutions
        $sourceInstitution = Institution::factory()->for($this->tenant)->create();
        $targetInstitution = Institution::factory()->for($this->tenant)->create();

        InstitutionLink::factory()->create(['source_institution_id' => $sourceInstitution->id, 'target_institution_id' => $targetInstitution->id, 'mutual' => true]);

        // Create a meeting for the SOURCE institution
        $meeting = Meeting::factory()->create([
            'start_time' => Carbon::now()->addDays(1),
        ]);
        $meeting->institutions()->attach($sourceInstitution->id);

        // Create a user with a duty at the TARGET institution (incoming relationship side)
        $user = makeUser($this->tenant);
        $duty = Duty::factory()->for($targetInstitution)->create();
        $duty->users()->attach($user->id, [
            'start_date' => Carbon::now()->subMonth(),
        ]);

        // User SHOULD be able to view the meeting (bidirectional = authorized)
        $response = asUser($user)->get(route('meetings.show', $meeting->id));
        $response->assertStatus(200);
    });
});

describe('meeting search indexing', function (): void {
    test('searchable array exposes representative user names', function (): void {
        $meeting = Meeting::factory()->create([
            'start_time' => Carbon::now()->addDays(1),
        ]);
        $meeting->institutions()->attach($this->institution->id);

        $duty = Duty::factory()->for($this->institution)->create([
            'name' => ['lt' => 'Pirmininkas', 'en' => 'Chair'],
        ]);
        grantPurpose($duty, ResponsibilityPurpose::StudentRepresentation);
        $member = User::factory()->create(['name' => 'Jonas Jonaitis']);
        $duty->users()->attach($member->id, ['start_date' => now()->subYear(), 'end_date' => null]);

        $searchable = $meeting->fresh()->toSearchableArray();

        expect($searchable)->toHaveKey('user_names')
            ->and($searchable['user_names'])->toContain('Jonas Jonaitis');
    });

    test('an old meeting is not found by the names of later or earlier holders', function (): void {
        $meeting = Meeting::factory()->create(['start_time' => now()->subYear()]);
        $meeting->institutions()->attach($this->institution->id);
        $duty = Duty::factory()->for($this->institution)->create();
        grantPurpose($duty, ResponsibilityPurpose::StudentRepresentation);
        $duty->users()->attach(User::factory()->create(['name' => 'Tada Buvęs'])->id, ['start_date' => now()->subYears(2), 'end_date' => now()->subYear()->subMonth()]);
        $duty->users()->attach(User::factory()->create(['name' => 'Tada Esantis'])->id, ['start_date' => now()->subYears(2), 'end_date' => null]);
        $duty->users()->attach(User::factory()->create(['name' => 'Vėliau Atėjęs'])->id, ['start_date' => now()->subMonth(), 'end_date' => null]);

        expect($meeting->fresh()->toSearchableArray()['user_names'])->toBe(['Tada Esantis']);
    });

    test('a meeting is not found by the names of members its page does not list', function (): void {
        $meeting = Meeting::factory()->create(['start_time' => now()]);
        $meeting->institutions()->attach($this->institution->id);
        $duty = Duty::factory()->for($this->institution)->create();
        $duty->users()->attach(User::factory()->create()->id, ['start_date' => now()->subYear(), 'end_date' => null]);

        expect($meeting->fresh()->toSearchableArray()['user_names'])->toBe([]);
    });
});

describe('cross-tenant parent scoping', function (): void {
    /**
     * The meetings.create permission is tenant-agnostic (HasCommonChecks::create), so the
     * institution the meeting is filed under has to be scoped separately — otherwise a
     * coordinator for one padalinys can create meetings inside another one's institution.
     */
    test('cannot create a meeting for an institution outside the user\'s tenant scope', function (): void {
        $otherTenant = Tenant::query()->where('id', '!=', $this->tenant->id)->firstOrFail();
        $foreignInstitution = Institution::factory()->for($otherTenant)->create();

        asUser($this->admin)->post(route('meetings.store'), [
            'title' => 'Svetimas posėdis',
            'start_time' => Carbon::now()->addDay()->format('Y-m-d H:i'),
            'institution_id' => $foreignInstitution->id,
        ])->assertSessionHasErrors('institution_id');

        expect(Meeting::count())->toEqual($this->initialMeetingCount);
    });

    /**
     * The window hides the checkbox for an external body; this is the half of that rule the
     * client cannot enforce.
     */
    test('cannot announce a meeting of a body VU SA only delegates into', function (): void {
        $external = Institution::factory()->for($this->tenant)->create();
        $external->types()->attach(InstitutionType::factory()->withGovernanceScope(InstitutionScope::University)->create());

        asUser($this->admin)->post(route('meetings.store'), [
            'start_time' => Carbon::now()->addDay()->format('Y-m-d H:i'),
            'institution_id' => $external->id,
            'announce_in_calendar' => true,
        ])->assertSessionHasErrors('announce_in_calendar');

        expect(Meeting::count())->toEqual($this->initialMeetingCount);
    });

    /**
     * The whole-timetable editor lives on the meeting page, so the action window's
     * "paste the whole agenda" choice creates the meeting and asks the redirect to
     * land on that dialog.
     */
    test('redirects into the bulk agenda dialog when the window asked for it', function (): void {
        asUser($this->admin)->post(route('meetings.store'), [
            'start_time' => Carbon::now()->addDay()->format('Y-m-d H:i'),
            'institution_id' => $this->institution->id,
            'open_bulk_agenda' => true,
        ])->assertRedirect(route('meetings.show', [
            'meeting' => Meeting::latest('id')->first(),
            'action' => 'add-bulk',
        ]));
    });

    test('redirects straight to the meeting without the bulk flag', function (): void {
        asUser($this->admin)->post(route('meetings.store'), [
            'start_time' => Carbon::now()->addDay()->format('Y-m-d H:i'),
            'institution_id' => $this->institution->id,
        ])->assertRedirect(route('meetings.show', Meeting::latest('id')->first()));
    });

    test('announces a VU SA body\'s meeting as a draft event', function (): void {
        $internal = Institution::factory()->for($this->tenant)->create();
        $internal->types()->attach(InstitutionType::factory()->withGovernanceScope(InstitutionScope::Vusa)->create());

        asUser($this->admin)->post(route('meetings.store'), [
            'start_time' => Carbon::now()->addDay()->format('Y-m-d H:i'),
            'institution_id' => $internal->id,
            'announce_in_calendar' => true,
        ])->assertRedirect();

        expect(Meeting::latest('id')->first()->calendarEvent?->is_draft)->toBeTrue();
    });

    /**
     * "Sukurti posėdį iš renginio" on the calendar index: the announcement already
     * exists, so the meeting adopts it rather than creating a second one.
     */
    test('links an existing announcement to the meeting it is created from', function (): void {
        $this->institution->types()->attach(InstitutionType::factory()->withGovernanceScope(InstitutionScope::Vusa)->create());
        $event = Calendar::factory()->create([
            'tenant_id' => $this->tenant->id,
            'date' => Carbon::now()->addDay()->setTime(18, 0),
            'end_date' => Carbon::now()->addDay()->setTime(20, 0),
        ]);

        asUser($this->admin)->post(route('meetings.store'), [
            'start_time' => $event->date->format('Y-m-d H:i'),
            'institution_id' => $this->institution->id,
            'calendar_id' => $event->id,
        ])->assertRedirect();

        $meeting = Meeting::latest('id')->first();

        expect($event->fresh()->meeting_id)->toEqual($meeting->id);
        // The meeting takes over the timing it was handed, rather than dropping the end.
        expect($meeting->end_time?->format('Y-m-d H:i'))->toEqual($event->end_date->format('Y-m-d H:i'));
        expect(Calendar::query()->count())->toEqual(1);
    });

    test('a meeting made from an announcement never ends before it starts', function (?string $type, string $start, string $eventStart, ?string $eventEnd): void {
        $this->institution->types()->attach(InstitutionType::factory()->withGovernanceScope(InstitutionScope::Vusa)->create());
        $event = Calendar::factory()->create(['tenant_id' => $this->tenant->id, 'date' => '2027-03-02 09:00:00', 'end_date' => '2027-03-02 17:00:00']);

        asUser($this->admin)->post(route('meetings.store'), [
            'start_time' => $start,
            'type' => $type,
            'institution_id' => $this->institution->id,
            'calendar_id' => $event->id,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $event->refresh();
        expect($event->meeting_id)->not->toBeNull()
            ->and($event->meeting->end_time)->toBeNull()
            ->and($event->date->toDateTimeString())->toBe($eventStart)
            ->and($event->end_date?->toDateTimeString())->toBe($eventEnd);
    })->with([
        'email keeps the voting hours on the event' => ['email', '2027-03-02 23:59:59', '2027-03-02 09:00:00', '2027-03-02 17:00:00'],
        'a start after the announced end drops that end' => ['in-person', '2027-03-02 18:00:00', '2027-03-02 18:00:00', null],
    ]);

    test('refuses to create a meeting of a body VU SA only delegates into from an announcement', function (): void {
        $external = Institution::factory()->for($this->tenant)->create();
        $external->types()->attach(InstitutionType::factory()->withGovernanceScope(InstitutionScope::University)->create());
        $event = Calendar::factory()->create(['tenant_id' => $this->tenant->id, 'date' => Carbon::now()->addDay()]);

        asUser($this->admin)->post(route('meetings.store'), [
            'start_time' => $event->date->format('Y-m-d H:i'),
            'institution_id' => $external->id,
            'calendar_id' => $event->id,
        ])->assertSessionHasErrors('institution_id');

        expect(Meeting::count())->toEqual($this->initialMeetingCount)
            ->and($event->fresh()->meeting_id)->toBeNull();
    });

    test('refuses an announcement that already stands for another meeting', function (): void {
        $taken = Meeting::factory()->create(['start_time' => Carbon::now()->addDay()]);
        $event = Calendar::factory()->create([
            'tenant_id' => $this->tenant->id,
            'date' => Carbon::now()->addDay(),
            'meeting_id' => $taken->id,
        ]);

        asUser($this->admin)->post(route('meetings.store'), [
            'start_time' => Carbon::now()->addDay()->format('Y-m-d H:i'),
            'institution_id' => $this->institution->id,
            'calendar_id' => $event->id,
        ])->assertSessionHasErrors('calendar_id');

        expect(Meeting::count())->toEqual($this->initialMeetingCount + 1)
            ->and($event->fresh()->meeting_id)->toEqual($taken->id);
    });

    test('refuses to link an announcement the user may not edit', function (): void {
        $otherTenant = Tenant::query()->where('id', '!=', $this->tenant->id)->firstOrFail();
        $event = Calendar::factory()->create([
            'tenant_id' => $otherTenant->id,
            'date' => Carbon::now()->addDay(),
        ]);

        asUser($this->admin)->post(route('meetings.store'), [
            'start_time' => Carbon::now()->addDay()->format('Y-m-d H:i'),
            'institution_id' => $this->institution->id,
            'calendar_id' => $event->id,
        ])->assertStatus(403);

        expect($event->fresh()->meeting_id)->toBeNull();
    });

    test('cannot add agenda items to a meeting the user cannot update', function (): void {
        $otherTenant = Tenant::query()->where('id', '!=', $this->tenant->id)->firstOrFail();
        $foreignInstitution = Institution::factory()->for($otherTenant)->create();

        $foreignMeeting = Meeting::factory()->create(['start_time' => Carbon::now()->addDay()]);
        $foreignMeeting->institutions()->attach($foreignInstitution->id);

        asUser($this->admin)->post(route('agendaItems.store'), [
            'meeting_id' => $foreignMeeting->id,
            'agendaItemTitles' => ['Svetimas klausimas'],
        ])->assertStatus(403);

        expect($foreignMeeting->agendaItems()->count())->toEqual(0);
    });
});

describe('Posėdžiai collection', function (): void {
    test('serves a shell without rows, since the list is read from the search index', function (): void {
        Meeting::factory()->hasAttached($this->institution)->create();

        asUserWithInertia($this->admin)
            ->get(route('meetings.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Representation/IndexMeeting')
                ->missing('data')
                ->has('deletedCount')
                ->has('recentlyChanged')
            );
    });

    test('a student representative can open the collection without an own read grant', function (): void {
        $rep = makeTenantUserWithRole(ResponsibilitySeeder::REPRESENTATION, $this->tenant);

        asUserWithInertia($rep)
            ->get(route('meetings.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Admin/Representation/IndexMeeting'));
    });

    test('the trash is the same collection, fed from the database', function (): void {
        $trashed = Meeting::factory()->hasAttached($this->institution)->create();
        $trashed->delete();

        asUserWithInertia($this->admin)
            ->get(route('meetings.index', ['showDeleted' => 'true']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Representation/IndexMeeting')
                ->where('recentlyChanged', [])
            );

        asUser($this->admin)
            ->getJson(route('api.v1.admin.trash.index', ['collection' => 'meetings']))
            ->assertOk()
            ->assertJsonPath('data.items.0.id', (string) $trashed->id);
    });

    test('counts the trash so the collection can offer it', function (): void {
        Meeting::factory()->hasAttached($this->institution)->create()->delete();

        asUserWithInertia($this->admin)
            ->get(route('meetings.index'))
            ->assertInertia(fn ($page) => $page->where('deletedCount', 1));
    });

    test('pins meetings the user changed in the last minutes until the index catches up', function (): void {
        $mine = Meeting::factory()->hasAttached($this->institution)->create(['title' => 'Ką tik pakeistas']);
        $notMine = Meeting::factory()->hasAttached($this->institution)->create(['title' => 'Kažkieno kito']);
        $stale = Meeting::factory()->hasAttached($this->institution)->create(['title' => 'Senas pakeitimas']);

        activity()->performedOn($stale)->causedBy($this->admin)->log('updated');
        $this->travel(10)->minutes();
        activity()->performedOn($mine)->causedBy($this->admin)->log('updated');
        activity()->performedOn($notMine)->causedBy($this->user)->log('updated');

        asUserWithInertia($this->admin)
            ->get(route('meetings.index'))
            ->assertInertia(fn ($page) => $page
                ->has('recentlyChanged', 1)
                ->where('recentlyChanged.0.title', 'Ką tik pakeistas')
                ->where('recentlyChanged.0.id', $mine->id)
                ->has('recentlyChanged.0.completion_status')
            );
    });
});

describe('institution meeting navigation', function (): void {
    test('steps through the primary institution\'s meetings in date order', function (): void {
        [$earlier, $middle, $later] = collect(['2026-01-10' => 'email', '2026-02-10' => 'in-person', '2026-03-10' => 'remote'])
            ->map(fn (string $type, string $date) => Meeting::factory()->hasAttached($this->institution)->create(['start_time' => $date.' 10:00', 'type' => $type]))
            ->values()
            ->all();

        asUserWithInertia($this->admin)->get(route('meetings.show', $middle))
            ->assertInertia(fn ($page) => $page
                ->where('recordNavigation.position', 2)
                ->where('recordNavigation.total', 3)
                ->where('recordNavigation.previousHref', route('meetings.show', $earlier))
                ->where('recordNavigation.nextHref', route('meetings.show', $later))
                ->where('recordNavigation.previousDate', $earlier->start_time->toIso8601String())
                ->where('recordNavigation.nextDate', $later->start_time->toIso8601String())
                ->where('recordNavigation.previousType', 'email')
                ->where('recordNavigation.nextType', 'remote')
                ->missing('recordNavigation.meetings')
            );
    });

    test('orders meetings held at the same moment by id and stops at both ends', function (): void {
        $meetings = Meeting::factory()->count(3)->hasAttached($this->institution)->create(['start_time' => '2026-02-10 10:00'])->sortBy('id')->values();
        $show = fn (Meeting $meeting): TestResponse => asUserWithInertia($this->admin)->get(route('meetings.show', $meeting));

        $show($meetings[0])->assertInertia(fn ($page) => $page->where('recordNavigation.position', 1)
            ->where('recordNavigation.previousHref', null)->where('recordNavigation.nextHref', route('meetings.show', $meetings[1])));
        $show($meetings[2])->assertInertia(fn ($page) => $page->where('recordNavigation.position', 3)
            ->where('recordNavigation.previousHref', route('meetings.show', $meetings[1]))->where('recordNavigation.nextHref', null));
    });

    test('offers no navigation for an institution\'s only meeting', function (): void {
        $only = Meeting::factory()->hasAttached($this->institution)->create();

        asUserWithInertia($this->admin)->get(route('meetings.show', $only))
            ->assertInertia(fn ($page) => $page->where('recordNavigation', null));
    });
});

describe('editing a meeting', function (): void {
    beforeEach(function (): void {
        $this->meeting = Meeting::factory()->hasAttached($this->institution)->create(['start_time' => now()->subDays(3)->setTime(14, 0)]);
    });

    test('the old edit URL opens the record page, keeping the tab and action', function (): void {
        asUser($this->admin)
            ->get(route('meetings.edit', ['meeting' => $this->meeting, 'tab' => 'files', 'action' => 'add']))
            ->assertRedirect(route('meetings.show', ['meeting' => $this->meeting, 'tab' => 'files', 'action' => 'add']));

        asUser($this->user)->get(route('meetings.edit', $this->meeting))->assertForbidden();
    });

    test('changing the date or type regenerates the title, without a time for an email decision', function (): void {
        $startTime = Carbon::parse('2026-03-05 16:30');

        asUser($this->admin)
            ->patch(route('meetings.update', $this->meeting), ['start_time' => $startTime->toDateTimeString(), 'type' => 'in-person'])
            ->assertSessionHasNoErrors();

        expect($this->meeting->fresh()->title)->toBe('2026 kovo 05 d. 16.30 val. posėdis');

        asUser($this->admin)
            ->patch(route('meetings.update', $this->meeting), ['start_time' => $startTime->toDateTimeString(), 'type' => 'email'])
            ->assertSessionHasNoErrors();

        expect($this->meeting->fresh()->title)->toBe('2026 kovo 05 d. sprendimas el. paštu');
    });

    test('moving a meeting preserves calendar duration and trims check-ins at both institutions', function (): void {
        $other = Institution::factory()->for($this->tenant)->create();
        $this->meeting->attachAudited('institutions', $other->id);
        $this->meeting->update(['end_time' => $this->meeting->start_time->copy()->addMinutes(75)]);
        $event = Calendar::factory()->for($this->tenant)->create(['meeting_id' => $this->meeting->id]);
        $start = now()->addDays(3)->setTime(16, 0);
        $reports = collect([$this->institution, $other])->map(fn (Institution $institution) => InstitutionCheckIn::factory()->for($institution)->create([
            'start_date' => $start->copy()->subDay(), 'end_date' => $start->copy()->addDay(),
        ]));

        asUser($this->admin)->patch(route('meetings.update', $this->meeting), ['start_time' => $start->toDateTimeString()])
            ->assertSessionHasNoErrors();

        expect($this->meeting->fresh()->end_time->toDateTimeString())->toBe($start->copy()->addMinutes(75)->toDateTimeString())
            ->and($event->fresh()->date->toDateTimeString())->toBe($start->toDateTimeString())
            ->and($event->fresh()->end_date->toDateTimeString())->toBe($start->copy()->addMinutes(75)->toDateTimeString());

        foreach ($reports as $report) {
            expect($report->fresh()->end_date->toDateString())->toBe($start->copy()->subDay()->toDateString());
        }
    });

    test('a member at the time of the meeting edits it and its agenda items without a role', function (): void {
        $member = makeUser($this->tenant);
        $duty = $member->duties()->first();
        $meeting = Meeting::factory()->hasAttached($duty->institution)->create(['start_time' => now()->setTime(10, 0)]);
        $item = AgendaItem::factory()->for($meeting)->create();

        asUser($member)
            ->patch(route('meetings.update', $meeting), ['start_time' => now()->setTime(12, 0)->toDateTimeString()])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        expect($meeting->fresh()->start_time->format('H:i'))->toBe('12:00');

        asUser($member)
            ->patch(route('agendaItems.update', $item), ['title' => ['lt' => 'Pakeista']])
            ->assertSessionHasNoErrors();

        expect($item->fresh()->title)->toBe('Pakeista');
    });

    test('deleting moves the meeting to the trash and restoring brings it back', function (): void {
        AgendaItem::factory()->for($this->meeting)->create();

        asUser($this->admin)->delete(route('meetings.destroy', $this->meeting))->assertRedirect();

        expect($this->meeting->fresh()->trashed())->toBeTrue();

        asUser($this->admin)->patch(route('meetings.restore', $this->meeting))->assertRedirect();

        expect($this->meeting->fresh()->trashed())->toBeFalse();
    });

    test('whoever may delete only their own meetings cannot delete others in the padalinys', function (): void {
        $coordinator = makeTenantUserWithPermissions(['meetings.read.padalinys', 'meetings.delete.own'], $this->tenant);
        $own = Meeting::factory()->hasAttached($coordinator->duties()->first()->institution)->has(AgendaItem::factory())->create();

        asUser($coordinator)->delete(route('meetings.destroy', $this->meeting))->assertForbidden();
        asUser($coordinator)->delete(route('meetings.destroy', $own))->assertRedirect();

        expect($this->meeting->fresh()->trashed())->toBeFalse()
            ->and($own->fresh()->trashed())->toBeTrue();
    });

    test('a meeting created by mistake moments ago skips the trash', function (): void {
        $meeting = Meeting::factory()->hasAttached($this->institution)->create();

        asUser($this->admin)->delete(route('meetings.destroy', $meeting))
            ->assertRedirect()
            ->assertSessionHas('success', __('messages.meeting.discarded'));

        expect(Meeting::withTrashed()->find($meeting->id))->toBeNull();
    });

    test('a meeting that gains an agenda item before the discard lock is acquired goes to the trash instead', function (): void {
        $meeting = Meeting::factory()->hasAttached($this->institution)->create();
        $lockedMeetingId = null;

        app()->instance(MeetingSearchLock::class, new class($meeting, $lockedMeetingId) extends MeetingSearchLock
        {
            public function __construct(
                private readonly Meeting $target,
                public ?string &$lockedId,
            ) {}

            public function run(string $meetingId, Closure $callback): mixed
            {
                // Saving the item takes the same lock.
                if ($this->lockedId === null) {
                    $this->lockedId = $meetingId;
                    AgendaItem::factory()->for($this->target)->create();
                }

                return $callback();
            }
        });

        asUser($this->admin)->delete(route('meetings.destroy', $meeting))
            ->assertRedirect()
            ->assertSessionHas('success', 'Posėdis sėkmingai ištrintas.');

        expect($lockedMeetingId)->toBe($meeting->id)
            ->and(Meeting::withTrashed()->find($meeting->id)?->trashed())->toBeTrue()
            ->and(AgendaItem::query()->where('meeting_id', $meeting->id)->count())->toBe(1);
    });

    test('a meeting goes to the trash once it holds anything', function (string $content): void {
        $meeting = Meeting::factory()->hasAttached($this->institution)->create();

        match ($content) {
            'agenda item' => AgendaItem::factory()->for($meeting)->create(),
            'file' => FileableFile::factory()->create(['fileable_type' => MorphMap::alias(Meeting::class), 'fileable_id' => $meeting->id]),
            'calendar entry' => Calendar::factory()->create(['meeting_id' => $meeting->id]),
            'history' => $meeting->forceFill(['created_at' => now()->subDays(2)])->saveQuietly(),
        };

        asUser($this->admin)->delete(route('meetings.destroy', $meeting))
            ->assertSessionHas('success', 'Posėdis sėkmingai ištrintas.');

        expect(Meeting::withTrashed()->find($meeting->id)?->trashed())->toBeTrue();
    })->with(['agenda item', 'file', 'calendar entry', 'history']);

    test('deleting returns to the page the record asked for', function (): void {
        $target = route('institutions.show', $this->institution);

        asUser($this->admin)->delete(route('meetings.destroy', $this->meeting), ['redirect_to' => $target])
            ->assertRedirect($target);
    });

    test('deleting refuses to redirect off this site', function (string $target): void {
        asUser($this->admin)->delete(route('meetings.destroy', $this->meeting), ['redirect_to' => $target])
            ->assertSessionHasErrors('redirect_to');

        expect($this->meeting->fresh()->trashed())->toBeFalse();
    })->with(['https://evil.example/phish', '//evil.example/phish', 'javascript:alert(1)']);
});

test('suggests a start near the shared date and records it only when requested', function (): void {
    $cadence = Cadence::factory()->forYear(2026)->create();
    $this->admin->givePermissionTo('institutions.update.padalinys');
    Duty::factory()->create(['cadence_institution_id' => $this->institution->id]);
    $url = route('api.v1.admin.institutions.meetingCadenceSuggestion', $this->institution);

    asUser($this->admin)->getJson($url.'?start_time=2026-12-01')
        ->assertOk()->assertJsonPath('data.suggested_cadence', null);
    asUser($this->admin)->post(route('meetings.store'), [
        'institution_id' => $this->institution->id, 'start_time' => '2026-12-01 15:00:00',
    ])->assertRedirect()->assertSessionHasNoErrors();
    expect($this->institution->cadenceStarts()->count())->toBe(0);

    asUser($this->admin)->getJson($url.'?start_time=2026-05-18')
        ->assertOk()->assertJsonPath('data.suggested_cadence.id', $cadence->id);
    asUser($this->admin)->post(route('meetings.store'), [
        'institution_id' => $this->institution->id, 'start_time' => '2026-05-18 15:00:00',
        'starts_cadence_id' => $cadence->id,
    ])->assertRedirect()->assertSessionHasNoErrors();
    $start = $this->institution->cadenceStarts()->sole();
    expect($start->cadence_id)->toBe($cadence->id)->and($start->date->toDateString())->toBe('2026-05-18');
    asUser($this->admin)->getJson($url.'?start_time=2026-05-20')
        ->assertOk()->assertJsonPath('data.suggested_cadence', null);

    $meeting = $this->institution->meetings()->findOrFail($start->meeting_id);
    asUser($this->admin)->patch(route('meetings.update', $meeting), [
        'start_time' => '2026-05-20 15:00:00', 'starts_cadence_id' => $cadence->id,
    ])->assertRedirect()->assertSessionHasNoErrors();
    expect($start->fresh()->date->toDateString())->toBe('2026-05-20');
});

test('a beginning stays on its day when it is unlinked in the same save or the institution leaves the meeting', function (): void {
    $cadence = Cadence::factory()->forYear(2026)->create();
    $this->admin->givePermissionTo('institutions.update.padalinys');
    $partner = Institution::factory()->for($this->tenant)->create();
    $meeting = Meeting::factory()->create(['start_time' => '2026-05-18 15:00:00']);
    $meeting->institutions()->attach([$partner->id, $this->institution->id]);
    $start = $this->institution->cadenceStarts()->create([
        'cadence_id' => $cadence->id, 'date' => '2026-05-18', 'meeting_id' => $meeting->id,
    ]);

    asUser($this->admin)->patch(route('meetings.update', $meeting), [
        'start_time' => '2026-05-25 15:00:00', 'starts_cadence_id' => null,
    ])->assertRedirect()->assertSessionHasNoErrors();
    expect($start->fresh())->meeting_id->toBeNull()->date->toDateString()->toBe('2026-05-18');

    $start->update(['meeting_id' => $meeting->id]);
    asUser($this->admin)->delete(route('meetings.institutions.detach', [$meeting, $this->institution]))->assertRedirect();
    expect($meeting->institutions()->count())->toBe(1)
        ->and($start->fresh()->meeting_id)->toBeNull();
});

test('meeting creation permission alone cannot mark a cadence start', function (): void {
    $recorder = makeUser($this->tenant);
    $recorder->givePermissionTo('meetings.create.padalinys');
    $cadence = Cadence::factory()->forYear(2026)->create();

    asUser($recorder)->post(route('meetings.store'), [
        'institution_id' => $this->institution->id, 'start_time' => '2026-05-18 15:00:00',
        'starts_cadence_id' => $cadence->id,
    ])->assertForbidden();
    expect($this->institution->cadenceStarts()->count())->toBe(0);
});
