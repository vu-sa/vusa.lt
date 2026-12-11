<?php

use App\Actions\Media\AddImageMedia;
use App\Enums\SupportRequestStatus;
use App\Enums\SupportRequestVisibility;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\Role;
use App\Models\SupportRequest;
use App\Models\SupportRequestArea;
use App\Models\SupportRequestType;
use App\Models\SupportService;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\SupportRequestAssignedNotification;
use App\Notifications\SupportRequestInvolvedNotification;
use App\Notifications\SupportRequestStatusChangedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('supportEvidence');
    $this->tenant = Tenant::query()->first();
    $this->user = makeUser($this->tenant);
    $this->admin = makeAdminUser($this->tenant);

    $this->service = SupportService::factory()->create();
    $this->type = SupportRequestType::factory()->create();
    $this->area = SupportRequestArea::factory()->create(['support_service_id' => $this->service->id]);

    $this->supportRequest = SupportRequest::factory()->create([
        'support_service_id' => $this->service->id,
        'support_request_type_id' => $this->type->id,
        'support_request_area_id' => $this->area->id,
        'created_by' => $this->user->id,
        'status' => SupportRequestStatus::New,
        'visibility' => SupportRequestVisibility::Private,
    ]);
});

describe('unauthorized access', function (): void {
    test('regular user cannot view queue index', function (): void {
        asUser($this->user)->get(route('supportRequests.index'))->assertStatus(403);
    });

    test('regular user cannot view another users private support request', function (): void {
        $otherUser = makeUser($this->tenant);
        $otherRequest = SupportRequest::factory()->create([
            'created_by' => $otherUser->id,
            'visibility' => SupportRequestVisibility::Private,
        ]);

        asUser($this->user)->get(route('supportRequests.show', $otherRequest->id))->assertStatus(403);
    });

    test('regular user cannot update status', function (): void {
        asUser($this->user)->patch(route('supportRequests.status.update', $this->supportRequest->id), [
            'status' => 'reviewing',
        ])->assertStatus(403);
    });

    test('regular user cannot assign user', function (): void {
        asUser($this->user)->patch(route('supportRequests.assign', $this->supportRequest->id), [
            'assigned_to' => $this->user->id,
        ])->assertStatus(403);
    });

    test('regular user cannot delete support request', function (): void {
        asUser($this->user)->delete(route('supportRequests.destroy', $this->supportRequest->id))->assertStatus(403);
    });
});

describe('authorized manager access', function (): void {
    test('manager queue entry redirects to the unified dashboard', function (): void {
        asUser($this->admin)->get(route('supportRequests.index'))
            ->assertRedirect(route('mySupportRequests.index', ['tab' => 'all']));
    });

    test('sends the assignee list only to someone who can assign', function (): void {
        $publicRequest = SupportRequest::factory()->create(['visibility' => SupportRequestVisibility::Public]);

        asUserWithInertia($this->user)->get(route('supportRequests.show', $publicRequest->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('permissions.can_assign', false)
                ->where('assignees', [])
            );
    });

    test('can view support request show page', function (): void {
        asUserWithInertia($this->admin)->get(route('supportRequests.show', $this->supportRequest->id))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/SupportRequests/ShowSupportRequest')
                ->has('supportRequest')
                ->where('supportRequest.id', $this->supportRequest->id)
                ->has('availableStatuses')
                ->has('assignees')
                ->where('permissions.can_update_status', true)
                ->where('permissions.can_assign', true)
                ->where('permissions.can_delete', true)
            );
    });

    test('role_users on show page only includes current duty holders and not past users', function (): void {
        $role = Role::create(['name' => 'Reviewer Role', 'guard_name' => 'web']);
        $duty = Duty::factory()->create();
        $duty->roles()->attach($role->id);

        $pastUser = makeUser($this->tenant);
        $duty->users()->attach($pastUser->id, [
            'start_date' => now()->subYear(),
            'end_date' => now()->subMonth(),
        ]);

        $currentUser = makeUser($this->tenant);
        $duty->users()->attach($currentUser->id, [
            'start_date' => now()->subMonth(),
            'end_date' => now()->addMonth(),
        ]);

        $this->supportRequest->update(['visibility' => SupportRequestVisibility::Roles]);
        $this->supportRequest->roles()->sync([$role->id]);

        asUserWithInertia($this->admin)->get(route('supportRequests.show', $this->supportRequest->id))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('supportRequest.role_users', function ($users) use ($currentUser, $pastUser) {
                    $userIds = collect($users)->pluck('id');

                    return $userIds->contains($currentUser->id) && ! $userIds->contains($pastUser->id);
                })
            );
    });

    test('can update status and sets resolved_at and notifies creator', function (): void {
        Notification::fake();

        asUser($this->admin)->patch(route('supportRequests.status.update', $this->supportRequest->id), [
            'status' => 'done',
        ])->assertRedirect();

        $this->supportRequest->refresh();
        expect($this->supportRequest->status)->toBe(SupportRequestStatus::Done)
            ->and($this->supportRequest->resolved_at)->not->toBeNull();

        Notification::assertSentTo(
            $this->user,
            SupportRequestStatusChangedNotification::class,
            fn (SupportRequestStatusChangedNotification $notification) => $notification->newStatus->value === 'done'
                && $notification->body($this->user) === $this->admin->name.' pakeitė būseną į Išspręsta.'
        );
    });

    test('reopening clears resolved_at', function (): void {
        $this->supportRequest->update([
            'status' => SupportRequestStatus::Done,
            'resolved_at' => now(),
        ]);

        asUser($this->admin)->patch(route('supportRequests.status.update', $this->supportRequest->id), [
            'status' => 'in_progress',
        ])->assertRedirect();

        $this->supportRequest->refresh();
        expect($this->supportRequest->status)->toBe(SupportRequestStatus::InProgress)
            ->and($this->supportRequest->resolved_at)->toBeNull();
    });

    test('can assign support request to a user', function (): void {
        asUser($this->admin)->patch(route('supportRequests.assign', $this->supportRequest->id), [
            'assigned_to' => $this->admin->id,
        ])->assertRedirect();

        $this->supportRequest->refresh();
        expect($this->supportRequest->assigned_to)->toBe($this->admin->id);
    });

    test('can unassign support request', function (): void {
        $this->supportRequest->update(['assigned_to' => $this->admin->id]);

        asUser($this->admin)->patch(route('supportRequests.assign', $this->supportRequest->id), [
            'assigned_to' => null,
        ])->assertRedirect();

        $this->supportRequest->refresh();
        expect($this->supportRequest->assigned_to)->toBeNull();
    });

    test('can soft-delete and restore support request', function (): void {
        asUser($this->admin)->delete(route('supportRequests.destroy', $this->supportRequest->id))
            ->assertRedirect(route('mySupportRequests.index', ['tab' => 'all']));

        expect(SupportRequest::find($this->supportRequest->id))->toBeNull()
            ->and(SupportRequest::withTrashed()->find($this->supportRequest->id))->not->toBeNull();

        asUser($this->admin)->post(route('supportRequests.restore', $this->supportRequest->id))
            ->assertRedirect();

        expect(SupportRequest::find($this->supportRequest->id))->not->toBeNull();
    });
});

describe('role-based and public visibility', function (): void {
    test('public support request is viewable by any authenticated user', function (): void {
        $otherUser = makeUser($this->tenant);
        $publicRequest = SupportRequest::factory()->create([
            'visibility' => SupportRequestVisibility::Public,
            'created_by' => $otherUser->id,
        ]);

        asUser($this->user)->get(route('supportRequests.show', $publicRequest->id))->assertStatus(200);
    });

    test('a shared request keeps the reporter contact and browser details for support managers', function (): void {
        $reporter = makeUser($this->tenant);
        $publicRequest = SupportRequest::factory()->create([
            'visibility' => SupportRequestVisibility::Public,
            'created_by' => $reporter->id,
            'reporter_email' => 'reporter@example.com',
            'context' => ['viewport' => '390x844', 'browser' => 'Safari'],
        ]);
        $url = route('supportRequests.show', $publicRequest->id);

        asUserWithInertia($this->user)->get($url)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('supportRequest.reporter_email', null)
                ->where('supportRequest.context', null)
                ->has('supportRequest.creator', fn (Assert $creator) => $creator
                    ->where('id', $reporter->id)
                    ->whereType('name', 'string')
                    ->whereType('profile_photo_path', 'string|null')));

        asUserWithInertia($this->admin)->get($url)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('supportRequest.reporter_email', 'reporter@example.com')
                ->where('supportRequest.context.browser', 'Safari'));

        asUserWithInertia($this->user)->get(route('mySupportRequests.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('requests.data', fn ($rows) => collect($rows)->every(
                    fn ($row) => ! array_key_exists('reporter_email', $row) && ! array_key_exists('context', $row)
                )));
    });

    test('roles-based support request is accessible by user with direct role', function (): void {
        $role = Role::create(['name' => 'IT Coordinator', 'guard_name' => 'web']);
        $roleRequest = SupportRequest::factory()->create([
            'visibility' => SupportRequestVisibility::Roles,
            'created_by' => makeUser($this->tenant)->id,
        ]);
        $roleRequest->roles()->attach($role);

        // User without role cannot access
        asUser($this->user)->get(route('supportRequests.show', $roleRequest->id))->assertStatus(403);

        // Assign role directly to user
        $this->user->assignRole($role);

        asUser($this->user)->get(route('supportRequests.show', $roleRequest->id))->assertStatus(200);
    });

    test('roles-based support request is accessible by user with role on active duty', function (): void {
        $role = Role::create(['name' => 'Academic Coordinator', 'guard_name' => 'web']);
        $roleRequest = SupportRequest::factory()->create([
            'visibility' => SupportRequestVisibility::Roles,
            'created_by' => makeUser($this->tenant)->id,
        ]);
        $roleRequest->roles()->attach($role);

        $duty = Duty::factory()->for(Institution::factory()->for($this->tenant))
            ->hasAttached($this->user, ['start_date' => now()->subDay(), 'end_date' => now()->addDays(1)])
            ->create();
        $duty->assignRole($role);

        asUser($this->user)->get(route('supportRequests.show', $roleRequest->id))->assertStatus(200);
    });
});

describe('involved people', function (): void {
    test('an involved user can view a private support request', function (): void {
        $involved = makeUser($this->tenant);

        asUser($involved)->get(route('supportRequests.show', $this->supportRequest->id))->assertStatus(403);

        $this->supportRequest->involvedUsers()->attach($involved);

        asUser($involved)->get(route('supportRequests.show', $this->supportRequest->id))->assertStatus(200);
    });

    test('show page exposes the assignee and involved people', function (): void {
        $involved = makeUser($this->tenant);
        $this->supportRequest->update(['assigned_to' => $this->admin->id]);
        $this->supportRequest->involvedUsers()->attach($involved);

        asUserWithInertia($this->admin)->get(route('supportRequests.show', $this->supportRequest->id))
            ->assertInertia(fn (Assert $page) => $page
                ->where('supportRequest.assignedTo.id', $this->admin->id)
                ->where('supportRequest.involved_users.0.id', $involved->id)
                ->where('permissions.can_manage_involved', true)
            );
    });

    test('manager can sync involved people and only newly added people are notified', function (): void {
        Notification::fake();
        $kept = makeUser($this->tenant);
        $added = makeUser($this->tenant);
        $removed = makeUser($this->tenant);
        $this->supportRequest->involvedUsers()->attach([$kept->id, $removed->id]);

        asUser($this->admin)->put(route('supportRequests.involvedUsers.sync', $this->supportRequest->id), [
            'involved_users' => [$kept->id, $added->id],
        ])->assertRedirect();

        expect($this->supportRequest->involvedUsers()->pluck('users.id')->sort()->values()->all())
            ->toBe(collect([$kept->id, $added->id])->sort()->values()->all());

        Notification::assertSentTo($added, SupportRequestInvolvedNotification::class);
        Notification::assertNotSentTo([$kept, $removed], SupportRequestInvolvedNotification::class);
    });

    test('manager can clear involved people', function (): void {
        $this->supportRequest->involvedUsers()->attach(makeUser($this->tenant));

        asUser($this->admin)->put(route('supportRequests.involvedUsers.sync', $this->supportRequest->id), [
            'involved_users' => [],
        ])->assertRedirect();

        expect($this->supportRequest->involvedUsers()->count())->toBe(0);
    });

    test('creator cannot change involved people', function (): void {
        asUser($this->user)->put(route('supportRequests.involvedUsers.sync', $this->supportRequest->id), [
            'involved_users' => [makeUser($this->tenant)->id],
        ])->assertStatus(403);
    });

    test('a newly assigned user is notified', function (): void {
        Notification::fake();
        $assignee = makeUser($this->tenant);

        asUser($this->admin)->patch(route('supportRequests.assign', $this->supportRequest->id), [
            'assigned_to' => $assignee->id,
        ])->assertRedirect();

        Notification::assertSentTo($assignee, SupportRequestAssignedNotification::class);
    });

    test('a status change reaches the reporter and involved people but not whoever changed it', function (): void {
        Notification::fake();
        $involved = makeUser($this->tenant);
        $this->supportRequest->involvedUsers()->attach([$involved->id, $this->admin->id]);

        asUser($this->admin)->patch(route('supportRequests.status.update', $this->supportRequest->id), [
            'status' => 'reviewing',
        ])->assertRedirect();

        Notification::assertSentTo([$this->user, $involved], SupportRequestStatusChangedNotification::class);
        Notification::assertNotSentTo($this->admin, SupportRequestStatusChangedNotification::class);
    });
});

test('removing evidence deletes its files and leaves other requests\' evidence alone', function (): void {
    Storage::fake('spatieMediaLibrary');
    $own = app(AddImageMedia::class)->execute($this->supportRequest, UploadedFile::fake()->image('a.png'), 'evidence');
    $ownPath = $own->getPathRelativeToRoot();
    $other = SupportRequest::factory()->create();
    $foreign = app(AddImageMedia::class)->execute($other, UploadedFile::fake()->image('b.png'), 'evidence');

    asUser($this->admin)->patch(route('supportRequests.update', $this->supportRequest->id), [
        'title' => $this->supportRequest->title,
        'description' => $this->supportRequest->description,
        'visibility' => SupportRequestVisibility::Private->value,
        'deleted_media_ids' => [$own->id, $foreign->id],
    ])->assertRedirect();

    expect($this->supportRequest->fresh()->getMedia('evidence'))->toBeEmpty()
        ->and($other->fresh()->getMedia('evidence'))->toHaveCount(1);
    Storage::disk('supportEvidence')->assertMissing($ownPath);
});

describe('evidence access', function (): void {
    test('originals and previews are private and available to the reporter', function (string $variant): void {
        Storage::fake('spatieMediaLibrary');
        config(['media-library.queue_conversions_by_default' => false]);
        $media = app(AddImageMedia::class)->execute($this->supportRequest, UploadedFile::fake()->image('screenshot.png'), 'evidence');
        $path = $media->getPathRelativeToRoot($variant === 'original' ? '' : $variant);

        expect($media->disk)->toBe('supportEvidence')
            ->and($media->conversions_disk)->toBe('supportEvidence');
        Storage::disk('supportEvidence')->assertExists($path);
        Storage::disk('spatieMediaLibrary')->assertDirectoryEmpty('/');

        $response = asUser($this->user)->get(route('supportRequests.evidence', [$this->supportRequest, $media->id, $variant]))
            ->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        expect($response->headers->get('Cache-Control'))->toContain('private', 'no-store')
            ->and($response->streamedContent())->toBe(Storage::disk('supportEvidence')->get($path));

        asUserWithInertia($this->user)->get(route('supportRequests.show', $this->supportRequest))
            ->assertInertia(fn (Assert $page) => $page
                ->where('supportRequest.media.0.original_url', route('supportRequests.evidence', [$this->supportRequest, $media->id]))
                ->where('supportRequest.media.0.thumb_url', route('supportRequests.evidence', [$this->supportRequest, $media->id, 'thumb'])));
    })->with(['original', 'thumb', 'large']);

    test('another tenant member cannot read private evidence', function (): void {
        $media = app(AddImageMedia::class)->execute($this->supportRequest, UploadedFile::fake()->image('screenshot.png'), 'evidence');
        $other = makeUser(Tenant::query()->whereKeyNot($this->tenant->id)->first());

        foreach (['original', 'thumb', 'large'] as $variant) {
            asUser($other)->get(route('supportRequests.evidence', [$this->supportRequest, $media->id, $variant]))->assertForbidden();
        }
    });

    test('evidence ids are resolved through the requested support request', function (): void {
        $other = SupportRequest::factory()->create();
        $media = app(AddImageMedia::class)->execute($other, UploadedFile::fake()->image('screenshot.png'), 'evidence');

        asUser($this->user)->get(route('supportRequests.evidence', [$this->supportRequest, $media->id]))->assertNotFound();
    });

    test('guests cannot read evidence', function (): void {
        $media = app(AddImageMedia::class)->execute($this->supportRequest, UploadedFile::fake()->image('screenshot.png'), 'evidence');

        $this->get(route('supportRequests.evidence', [$this->supportRequest, $media->id]))->assertRedirect();
    });

    test('reporters can read evidence while the parent is in trash', function (): void {
        $media = app(AddImageMedia::class)->execute($this->supportRequest, UploadedFile::fake()->image('screenshot.png'), 'evidence');
        $this->supportRequest->delete();

        asUser($this->user)->get(route('supportRequests.evidence', [$this->supportRequest, $media->id]))->assertOk();
    });

    test('evidence can be written privately on staging', function (): void {
        config(['app.env' => 'staging', 'app.files_read_only' => true, 'media-library.disk_name' => 'stagingMedia']);
        $media = app(AddImageMedia::class)->execute($this->supportRequest, UploadedFile::fake()->image('screenshot.png'), 'evidence');

        expect($media->disk)->toBe('supportEvidence')
            ->and($media->conversions_disk)->toBe('supportEvidence');
        Storage::disk('supportEvidence')->assertExists($media->getPathRelativeToRoot());
    });
});
