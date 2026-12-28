<?php

use App\Actions\Media\AddImageMedia;
use App\Enums\ResponsibilityPurpose;
use App\Models\Cadence;
use App\Models\Calendar;
use App\Models\Duty;
use App\Models\Form;
use App\Models\Institution;
use App\Models\InstitutionActivityRequest;
use App\Models\InstitutionCheckIn;
use App\Models\InstitutionSecretary;
use App\Models\InstitutionType;
use App\Models\Meeting;
use App\Models\News;
use App\Models\Page;
use App\Models\ReservationDraft;
use App\Models\ReservationDraftItem;
use App\Models\Resource;
use App\Models\Task;
use App\Models\Tenant;
use App\Models\User;
use App\Settings\FormSettings;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('spatieMediaLibrary');
    $this->tenant = Tenant::query()->first();
    $this->user = makeUser($this->tenant);
    $this->admin = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->tenant);

});
describe('dashboard access', function (): void {
    test('any authenticated user can access dashboard', function (): void {
        // Dashboard is accessible to any authenticated user
        asUserWithInertia($this->user)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/ShowAdminHome')
                ->has('pendingInstitutionRequests')
                ->has('taskStats')
                ->has('upcomingTasks')
                ->has('upcomingMeetings')
                ->missing('homeInstitutions')
                ->missing('upcomingCalendarEvents')
                ->missing('latestNews')
                ->missing('institutionsNeedingAttention')
                ->missing('followedInstitutions')
                ->missing('activeActivityRequests')
                ->loadDeferredProps('secondary', fn (Assert $page) => $page
                    ->has('homeInstitutions')
                    ->has('homeInstitutions.items')
                    ->has('homeInstitutions.followedTotal')
                    ->has('homeInstitutions.requestsTotal')
                    ->has('upcomingCalendarEvents')
                    ->has('latestNews')
                    ->has('recentlyEdited')
                    ->missing('coordinator')
                )
            );
    });

    test('admin can access dashboard', function (): void {
        asUserWithInertia($this->admin)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/ShowAdminHome')
                ->has('pendingInstitutionRequests')
                ->has('taskStats')
                ->has('taskStats.total')
                ->has('taskStats.overdue')
                ->has('taskStats.dueSoon')
                ->has('upcomingTasks')
                ->has('upcomingMeetings')
                ->loadDeferredProps('secondary', fn (Assert $page) => $page
                    ->has('homeInstitutions')
                    ->has('upcomingCalendarEvents')
                    ->has('latestNews')
                )
            );
    });

    test('unauthenticated user cannot access dashboard', function (): void {
        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));
    });
});

describe('followed institutions', function (): void {
    test('upcoming meetings include followed institutions, marked as followed', function (): void {
        $followed = Institution::factory()->for($this->tenant)->create();
        $ownInstitutionId = $this->user->current_duties->first()->institution_id;
        $this->user->current_duties->first()->givePermissionTo('meetings.read.padalinys');

        Meeting::factory()->hasAttached($followed)->create(['start_time' => now()->addDays(2)]);
        Meeting::factory()->hasAttached(Institution::find($ownInstitutionId))->create(['start_time' => now()->addDay()]);
        Meeting::factory()->hasAttached(Institution::factory()->for($this->tenant))->create(['start_time' => now()->addDays(3)]);
        $this->user->followedInstitutions()->attach($followed);

        asUserWithInertia($this->user)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('upcomingMeetingsTotal', 2)
                ->where('upcomingMeetings.0.is_followed', false)
                ->where('upcomingMeetings.1.is_followed', true)
                ->where('upcomingMeetings.1.institution_id', $followed->id)
            );
    });

    test('a follow kept after losing access shows no meetings', function (): void {
        $foreign = Institution::factory()->for(Tenant::factory())->create();
        Meeting::factory()->hasAttached($foreign)->create(['start_time' => now()->addDays(2)]);
        $this->user->followedInstitutions()->attach($foreign);

        asUserWithInertia($this->user)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('upcomingMeetingsTotal', 0)
                ->where('upcomingMeetings', [])
            );
    });

    test('the followed list is capped at 5 rows but counts every follow', function (): void {
        $institutions = Institution::factory()->for($this->tenant)->count(7)->create();
        $this->user->followedInstitutions()->attach($institutions);

        asUserWithInertia($this->user)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->loadDeferredProps('secondary', fn (Assert $page) => $page
                    ->has('homeInstitutions.items', 5)
                    ->where('homeInstitutions.followedTotal', 7)
                    ->where('homeInstitutions.items', function ($items) use ($institutions): bool {
                        $followedIds = $institutions->pluck('id')->map(fn ($id): string => (string) $id);
                        $followedRows = collect($items)->filter(fn ($row): bool => $followedIds->contains((string) $row['id']));

                        return $followedRows->isNotEmpty()
                            && $followedRows->every(fn ($row): bool => $row['is_followed'] === true && $row['can_record'] === false);
                    })
                )
            );
    });
});

describe('dashboard performance', function (): void {
    test('dashboard task statistics work with no tasks', function (): void {
        // Test when user has no tasks
        asUserWithInertia($this->admin)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/ShowAdminHome')
                ->where('taskStats.total', 0)
                ->where('taskStats.overdue', 0)
                ->where('taskStats.dueSoon', 0)
            );
    });
});

describe('dashboard tasks with due dates', function (): void {
    test('keeps an overdue task first when more than three tasks are due', function (): void {
        $this->freezeTime();

        foreach ([
            'Overdue' => now()->subDays(2),
            'Soon' => now()->addDay(),
            'Later' => now()->addDays(12),
            'Last' => now()->addDays(13),
        ] as $name => $dueDate) {
            $task = Task::factory()->create([
                'name' => $name,
                'due_date' => $dueDate,
                'completed_at' => null,
            ]);
            $task->users()->attach($this->admin->id);
        }

        asUserWithInertia($this->admin)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('upcomingTasks', 3)
                ->where('taskStats.total', 4)
                ->where('upcomingTasks.0.name', 'Overdue')
                ->where('upcomingTasks.1.name', 'Soon')
                ->where('upcomingTasks.2.name', 'Later')
            );
    });

    test('tasks with due dates are properly formatted', function (): void {
        // Create a task with a due date for the admin user
        $task = Task::factory()->create([
            'name' => 'Test Task',
            'due_date' => now()->addDays(3),
            'completed_at' => null,
        ]);
        $task->users()->attach($this->admin->id);

        asUserWithInertia($this->admin)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/ShowAdminHome')
                ->has('upcomingTasks')
                ->where('upcomingTasks.0.name', 'Test Task')
                ->where('upcomingTasks.0.is_overdue', false)
                ->has('upcomingTasks.0.due_date')
            );
    });

    test('a task names the subject it is about so the queue can link to it', function (): void {
        $meeting = Meeting::factory()->create(['title' => 'Senato posėdis']);
        $task = Task::factory()->create([
            'name' => 'Užpildyti darbotvarkę',
            'due_date' => now()->addDays(2),
            'completed_at' => null,
            'taskable_type' => 'meeting',
            'taskable_id' => $meeting->id,
        ]);
        $task->users()->attach($this->admin->id);

        asUserWithInertia($this->admin)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('upcomingTasks.0.taskable.name', 'Senato posėdis')
                ->where('upcomingTasks.0.taskable.id', (string) $meeting->id)
            );
    });

    test('overdue tasks are correctly identified', function (): void {
        // Create an overdue task
        $task = Task::factory()->create([
            'name' => 'Overdue Task',
            'due_date' => now()->subDays(2),
            'completed_at' => null,
        ]);
        $task->users()->attach($this->admin->id);

        asUserWithInertia($this->admin)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/ShowAdminHome')
                ->where('taskStats.overdue', 1)
            );
    });

    test('completed tasks are not included in statistics', function (): void {
        // Create a completed task
        $task = Task::factory()->create([
            'name' => 'Completed Task',
            'due_date' => now()->addDays(1),
            'completed_at' => now(),
        ]);
        $task->users()->attach($this->admin->id);

        asUserWithInertia($this->admin)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/ShowAdminHome')
                ->where('taskStats.total', 0)
            );
    });

    test('tasks due within 7 days are counted as dueSoon', function (): void {
        // Create a task due in 5 days
        $task = Task::factory()->create([
            'name' => 'Due Soon Task',
            'due_date' => now()->addDays(5),
            'completed_at' => null,
        ]);
        $task->users()->attach($this->admin->id);

        asUserWithInertia($this->admin)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/ShowAdminHome')
                ->where('taskStats.dueSoon', 1)
            );
    });
});

describe('dashboard calendar and news', function (): void {
    test('upcoming calendar events are included', function (): void {
        // Create upcoming calendar events
        Calendar::factory()->for($this->tenant)->create([
            'title' => ['lt' => 'Test Event LT', 'en' => 'Test Event EN'],
            'date' => now()->addDays(5),
            'is_draft' => false,
        ]);

        asUserWithInertia($this->admin)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/ShowAdminHome')
                ->loadDeferredProps('secondary', fn (Assert $page) => $page
                    ->has('upcomingCalendarEvents')
                    ->missing('upcomingCalendarEvents.0.image')
                )
            );
    });

    test('draft calendar events are not included', function (): void {
        // Clear existing calendar events
        Calendar::query()->delete();

        // Create a draft calendar event
        Calendar::factory()->for($this->tenant)->create([
            'title' => ['lt' => 'Draft Event', 'en' => 'Draft Event'],
            'date' => now()->addDays(5),
            'is_draft' => true,
        ]);

        asUserWithInertia($this->admin)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/ShowAdminHome')
                ->loadDeferredProps('secondary', fn (Assert $page) => $page->has('upcomingCalendarEvents', 0))
            );
    });

    test('past calendar events are not included', function (): void {
        // Clear existing calendar events
        Calendar::query()->delete();

        // Create a past calendar event
        Calendar::factory()->for($this->tenant)->create([
            'title' => ['lt' => 'Past Event', 'en' => 'Past Event'],
            'date' => now()->subDays(5),
            'is_draft' => false,
        ]);

        asUserWithInertia($this->admin)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/ShowAdminHome')
                ->loadDeferredProps('secondary', fn (Assert $page) => $page->has('upcomingCalendarEvents', 0))
            );
    });

    test('latest news items are included', function (): void {
        // Create published news
        News::factory()->for($this->tenant)->create([
            'title' => 'Latest News',
            'lang' => 'lt',
            'publish_time' => now()->subHours(1),
            'draft' => null,
        ]);

        asUserWithInertia($this->admin)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/ShowAdminHome')
                ->loadDeferredProps('secondary', fn (Assert $page) => $page->has('latestNews'))
            );
    });

    test('news and events reach users without content permissions', function (): void {
        Calendar::query()->delete();
        News::factory()->for($this->tenant)->create(['lang' => 'lt', 'publish_time' => now()->subHour(), 'draft' => false]);
        Calendar::factory()->for($this->tenant)->create(['date' => now()->addDays(5), 'is_draft' => false]);

        expect($this->user->can('viewAny', News::class))->toBeFalse();

        asUserWithInertia($this->user)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->loadDeferredProps('secondary', fn (Assert $page) => $page
                    ->has('latestNews', 1)
                    ->has('upcomingCalendarEvents', 1)
                )
            );
    });

    test('draft news items are not included', function (): void {
        // Delete any existing news first

        // Create draft news
        News::factory()->for($this->tenant)->create([
            'title' => 'Draft News',
            'lang' => 'lt',
            'publish_time' => now()->subHours(1),
            'draft' => 1,
        ]);

        asUserWithInertia($this->admin)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/ShowAdminHome')
                ->loadDeferredProps('secondary', fn (Assert $page) => $page->has('latestNews', 0))
            );
    });

    test('future news items are not included', function (): void {
        // Delete any existing news first

        // Create future news (scheduled)
        News::factory()->for($this->tenant)->create([
            'title' => 'Future News',
            'lang' => 'lt',
            'publish_time' => now()->addDays(1),
            'draft' => null,
        ]);

        asUserWithInertia($this->admin)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/ShowAdminHome')
                ->loadDeferredProps('secondary', fn (Assert $page) => $page->has('latestNews', 0))
            );
    });

    test('news without image returns null image', function (): void {
        // Delete any existing news first

        // Create news without an image
        $news = News::factory()->for($this->tenant)->create([
            'title' => 'News Without Image',
            'lang' => 'lt',
            'publish_time' => now()->subHours(1),
            'draft' => false,
        ]);

        asUserWithInertia($this->admin)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/ShowAdminHome')
                ->loadDeferredProps('secondary', fn (Assert $page) => $page
                    ->has('latestNews', 1)
                    ->where('latestNews.0.image', null)
                    ->where('latestNews.0.public_url', $news->publicUrl())
                )
            );
    });

    test('news with image returns its image data', function (): void {
        // Delete any existing news first

        // Create news with an image
        $news = News::factory()->for($this->tenant)->create([
            'title' => 'News With Image',
            'lang' => 'lt',
            'publish_time' => now()->subHours(1),
            'draft' => false,
        ]);
        app(AddImageMedia::class)->execute($news, UploadedFile::fake()->image('news.jpg'), 'image');

        asUserWithInertia($this->admin)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/ShowAdminHome')
                ->loadDeferredProps('secondary', fn (Assert $page) => $page
                    ->has('latestNews', 1)
                    ->where('latestNews.0.image', $news->fresh()->imageData('image'))
                )
            );
    });
});

describe('hero image', function (): void {
    test('uses the primary institution image of a tenant from the user\'s current duties', function (): void {
        $institution = Institution::factory()->for($this->tenant)->create();
        app(AddImageMedia::class)->execute($institution, UploadedFile::fake()->image('institution.jpg'), 'image');
        $media = $institution->getFirstMedia('image');
        $media->setCustomProperty('focal_point', '40% 30%')->save();
        $this->tenant->update(['primary_institution_id' => $institution->id]);

        asUserWithInertia($this->user)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('heroImage.url', $institution->fresh()->imageData('image')['url'])
                ->where('heroImage.focalPoint', '40% 30%')
                ->missing('heroNews')
            );
    });

    test('uses the community fallback when the duty tenant has no primary institution image', function (): void {
        $this->tenant->update(['primary_institution_id' => null]);

        asUserWithInertia($this->user)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->where('heroImage', null));
    });
});

describe('institutions needing attention', function (): void {
    /**
     * Create an institution with a 30-day periodicity, a representative and one past meeting.
     */
    function institutionForUserWithMeeting(string $lastMeetingDate): array
    {
        $tenant = Tenant::factory()->create(['type' => 'padalinys']);

        $institution = Institution::factory()->for($tenant)->create([
            'meeting_periodicity_days' => 30,
            'alias' => 'attention-test-'.uniqid(),
        ]);

        $duty = Duty::factory()->for($institution)->create();
        grantPurpose($duty, ResponsibilityPurpose::StudentRepresentation);

        $user = User::factory()->create();
        $user->duties()->attach($duty, [
            'start_date' => now()->subYear(),
            'end_date' => null,
        ]);

        Meeting::factory()
            ->hasAttached($institution)
            ->create(['start_time' => $lastMeetingDate]);

        return [$user, $institution];
    }

    test('flags an institution whose meeting gap exceeds its periodicity', function (): void {
        $this->travelTo('2025-11-15');

        [$user, $institution] = institutionForUserWithMeeting('2025-10-01 10:00:00');

        asUserWithInertia($user)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->loadDeferredProps('secondary', fn (Assert $page) => $page
                    ->where('homeInstitutions.items', function ($institutions) use ($institution) {
                        $entry = collect($institutions)->firstWhere('id', $institution->id);

                        return $entry !== null
                            && $entry['status'] === 'overdue'
                            && $entry['effective_days_since_activity'] === 45
                            && $entry['requires_action'] === true
                            && $entry['can_record'] === true;
                    })
                )
            );
    });

    test('includes a current secretary without a duty in the institution', function (): void {
        $this->travelTo('2025-11-15');
        [, $institution] = institutionForUserWithMeeting('2025-10-01 10:00:00');
        $cadence = Cadence::factory()->for($institution)->create(['start_date' => '2025-09-01', 'end_date' => '2026-06-30']);
        InstitutionSecretary::create(['institution_id' => $institution->id, 'cadence_id' => $cadence->id, 'user_id' => $this->user->id]);

        asUserWithInertia($this->user)->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->loadDeferredProps('secondary', fn (Assert $page) => $page
                ->where('homeInstitutions.items', fn ($institutions) => collect($institutions)->contains('id', $institution->id))));
    });

    test('does not flag an institution whose gap is made up of vacation days', function (): void {
        // June 20 -> September 1: 73 calendar days, but only 11 outside summer vacation.
        $this->travelTo('2025-09-01');

        [$user, $institution] = institutionForUserWithMeeting('2025-06-20 10:00:00');

        asUserWithInertia($user)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->loadDeferredProps('secondary', fn (Assert $page) => $page
                    ->where('homeInstitutions.items', fn ($institutions) => collect($institutions)->firstWhere('id', $institution->id) === null)
                )
            );
    });

    test('does not flag a VU SA body outside the counted governance scopes', function (): void {
        $this->travelTo('2025-11-15');

        [$user, $institution] = institutionForUserWithMeeting('2025-10-01 10:00:00');
        $institution->types()->attach(InstitutionType::factory()->create(['extra_attributes' => ['governance_scope' => 'vusa']]));

        asUserWithInertia($user)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->loadDeferredProps('secondary', fn (Assert $page) => $page
                    ->where('homeInstitutions.items', fn ($institutions) => collect($institutions)->firstWhere('id', $institution->id) === null)
                )
            );
    });

    test('counts a completed check-in as recent activity so the institution is not flagged', function (): void {
        // Same setup as the overdue test: meeting 45 days ago, 30-day periodicity.
        $this->travelTo('2025-11-15');

        [$user, $institution] = institutionForUserWithMeeting('2025-10-01 10:00:00');

        // A completed check-in ending 5 days ago should reset the activity clock,
        // matching what the ShowAtstovavimas page computes via InstitutionQueries.
        InstitutionCheckIn::factory()->create([
            'institution_id' => $institution->id,
            'user_id' => $user->id,
            'tenant_id' => $institution->tenant_id,
            'start_date' => '2025-11-05',
            'end_date' => '2025-11-10',
        ]);

        asUserWithInertia($user)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->loadDeferredProps('secondary', fn (Assert $page) => $page
                    ->where('homeInstitutions.items', fn ($institutions) => collect($institutions)->firstWhere('id', $institution->id) === null)
                )
            );
    });

    test('merges requests, own needing attention and followed in order, deduplicated by id, with requests immediate', function (): void {
        $this->travelTo('2025-11-15');

        [$user, $overdueInst] = institutionForUserWithMeeting('2025-10-01 10:00:00');
        $tenant = $overdueInst->tenant;

        $approachingInst = Institution::factory()->for($tenant)->create([
            'meeting_periodicity_days' => 30,
            'alias' => 'approaching-'.uniqid(),
        ]);
        $approachingDuty = Duty::factory()->for($approachingInst)->create();
        grantPurpose($approachingDuty, ResponsibilityPurpose::StudentRepresentation);
        $user->duties()->attach($approachingDuty, ['start_date' => now()->subYear(), 'end_date' => null]);
        Meeting::factory()->hasAttached($approachingInst)->create(['start_time' => '2025-10-20 10:00:00']);

        $requestedInst = Institution::factory()->for($tenant)->create([
            'meeting_periodicity_days' => 30,
            'alias' => 'requested-'.uniqid(),
        ]);
        $requestedDuty = Duty::factory()->for($requestedInst)->create();
        grantPurpose($requestedDuty, ResponsibilityPurpose::StudentRepresentation);
        $user->duties()->attach($requestedDuty, ['start_date' => now()->subYear(), 'end_date' => null]);
        Meeting::factory()->hasAttached($requestedInst)->create(['start_time' => '2025-09-15 10:00:00']);

        $followedOnly = Institution::factory()->for($tenant)->create(['alias' => 'followed-only-'.uniqid()]);
        $user->followedInstitutions()->attach([$requestedInst->id, $overdueInst->id, $followedOnly->id]);

        // Two open requests for the same institution: oldest opens first and reports how many wait.
        $olderRequest = InstitutionActivityRequest::factory()->create([
            'institution_id' => $requestedInst->id,
            'recipient_id' => $user->id,
            'period_start' => '2025-09-01',
            'period_end' => '2025-10-01',
            'created_at' => now()->subDays(5),
            'expires_at' => now()->addDays(5),
        ]);
        InstitutionActivityRequest::factory()->create([
            'institution_id' => $requestedInst->id,
            'recipient_id' => $user->id,
            'period_start' => '2025-10-02',
            'period_end' => '2025-11-01',
            'created_at' => now()->subDay(),
            'expires_at' => now()->addDays(10),
        ]);

        // Another user's request must never appear here.
        InstitutionActivityRequest::factory()->create([
            'institution_id' => $followedOnly->id,
            'recipient_id' => $this->admin->id,
            'expires_at' => now()->addDays(7),
        ]);

        asUserWithInertia($user)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('pendingInstitutionRequests.total', 2)
                ->has('pendingInstitutionRequests.items', 1)
                ->where('pendingInstitutionRequests.items.0.id', $requestedInst->id)
                ->where('pendingInstitutionRequests.items.0.activity_request.id', $olderRequest->id)
                ->where('pendingInstitutionRequests.items.0.activity_request.pending_count', 2)
                ->loadDeferredProps('secondary', fn (Assert $page) => $page
                    ->where('homeInstitutions.requestsTotal', 2)
                    ->where('homeInstitutions.followedTotal', 3)
                    ->where('homeInstitutions.items', function ($items) use ($requestedInst, $overdueInst, $approachingInst, $followedOnly, $olderRequest): bool {
                        $rows = collect($items);

                        return $rows->pluck('id')->all() === [$requestedInst->id, $overdueInst->id, $approachingInst->id, $followedOnly->id]
                            && $rows[0]['activity_request']['id'] === $olderRequest->id
                            && $rows[0]['activity_request']['pending_count'] === 2
                            && $rows[0]['is_followed'] === true
                            && $rows[1]['status'] === 'overdue'
                            && $rows[1]['can_record'] === true
                            && $rows[1]['is_followed'] === true
                            && $rows[2]['status'] === 'approaching'
                            && $rows[2]['can_record'] === true
                            && $rows[2]['is_followed'] === false
                            && $rows[3]['can_record'] === false
                            && $rows[3]['is_followed'] === true;
                    })
                )
            );
    });

    test('never cuts off open activity requests when more than five institutions wait for answers', function (): void {
        $institutions = Institution::factory()->for($this->tenant)->count(6)->create();
        $followed = Institution::factory()->for($this->tenant)->create();
        $this->user->followedInstitutions()->attach($followed);

        foreach ($institutions as $index => $institution) {
            InstitutionActivityRequest::factory()->create([
                'institution_id' => $institution->id,
                'recipient_id' => $this->user->id,
                'created_at' => now()->subDays(6 - $index),
                'expires_at' => now()->addDays(5 + $index),
            ]);
        }

        asUserWithInertia($this->user)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('pendingInstitutionRequests.items', 6)
                ->where('pendingInstitutionRequests.total', 6)
                ->loadDeferredProps('secondary', fn (Assert $page) => $page
                    ->has('homeInstitutions.items', 6)
                    ->where('homeInstitutions.requestsTotal', 6)
                    ->where('homeInstitutions.followedTotal', 1)
                )
            );
    });
});

describe('Pradžia secondary panels', function (): void {
    test('the queue is served first and the secondary group is held back', function (): void {
        asUserWithInertia($this->user)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('upcomingTasks')
                ->has('upcomingMeetings')
                ->missing('recentlyEdited')
                ->missing('coordinator')
            );
    });

    test('recently edited lists only records the user changed and can still view, newest first', function (): void {
        $institution = $this->user->duties()->first()->institution;
        $mine = Meeting::factory()->hasAttached($institution)->create(['title' => 'Mano posėdis']);
        $older = Meeting::factory()->hasAttached($institution)->create(['title' => 'Senesnis posėdis']);
        $notMine = Meeting::factory()->hasAttached($institution)->create(['title' => 'Svetimas posėdis']);
        $noAccess = Meeting::factory()->create(['title' => 'Nematomas posėdis']);

        activity()->performedOn($older)->causedBy($this->user)->log('updated');
        activity()->performedOn($noAccess)->causedBy($this->user)->log('updated');
        activity()->performedOn($notMine)->causedBy($this->admin)->log('updated');
        $this->travel(1)->minute();
        activity()->performedOn($mine)->causedBy($this->user)->log('updated');

        asUserWithInertia($this->user)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->loadDeferredProps('secondary', fn (Assert $page) => $page
                    ->where('recentlyEdited', fn ($records) => collect($records)->pluck('title')->all() === ['Mano posėdis', 'Senesnis posėdis'])
                    ->where('recentlyEdited.0.href', route('meetings.show', $mine))
                )
            );
    });

    test('recently edited keeps distinct records when one record has many edits', function (): void {
        $institution = $this->user->duties()->first()->institution;
        $meeting = Meeting::factory()->hasAttached($institution)->create(['title' => 'Vienas posėdis']);

        $older = Meeting::factory()->hasAttached($institution)->create(['title' => 'Senesnis posėdis']);
        activity()->performedOn($older)->causedBy($this->user)->log('updated');
        $this->travel(1)->minute();

        foreach (range(1, 46) as $ignored) {
            activity()->performedOn($meeting)->causedBy($this->user)->log('updated');
        }

        asUserWithInertia($this->user)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->loadDeferredProps('secondary', fn (Assert $page) => $page
                    ->has('recentlyEdited', 2)
                    ->where('recentlyEdited.0.title', 'Vienas posėdis')
                    ->where('recentlyEdited.1.title', 'Senesnis posėdis')
                )
            );
    });
});

describe('Sparčioji prieiga registration forms', function (): void {
    beforeEach(function (): void {
        $this->memberForm = Form::factory()->for($this->tenant)->create();
        $formSettings = app(FormSettings::class);
        $formSettings->member_registration_form_id = $this->memberForm->id;
        $formSettings->save();
    });

    test('a registration recipient gets a link to the member registration form', function (): void {
        $recipient = makeUser($this->tenant);
        grantPurpose($recipient->duties()->first(), ResponsibilityPurpose::MemberRegistration, $this->tenant);

        asUserWithInertia($recipient)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
            ->where('registrationForms', [['key' => 'member', 'href' => route('forms.show', $this->memberForm)]])
        );
    });

    test('a user who cannot view the form gets no link', function (): void {
        asUserWithInertia($this->user)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
            ->where('registrationForms', [])
        );
    });
});

describe('institution graph', function (): void {
    test('a user without institution read permission receives 403', function (): void {
        asUser($this->user)->get(route('institutionGraph'))->assertForbidden();
    });

    test('authenticated user can access institution graph', function (): void {
        asUserWithInertia($this->admin)
            ->get(route('institutionGraph'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/ShowInstitutionGraph')
                ->has('institutions')
                ->has('institutionRelationships')
            );
    });

    test('institution graph includes user counts', function (): void {
        asUserWithInertia($this->admin)
            ->get(route('institutionGraph'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/ShowInstitutionGraph')
                ->where('institutions', fn ($institutions) => collect($institutions)->every(fn ($institution) => isset($institution['users_count']) && is_numeric($institution['users_count'])))
            );
    });

    test('institution graph counts distinct current members and excludes former and upcoming members', function (): void {
        $this->freezeTime();
        $institution = Institution::factory()->for($this->tenant)->create();
        $duty = Duty::factory()->for($institution)->create();
        $secondDuty = Duty::factory()->for($institution)->create();
        $current = User::factory()->create();
        $current->duties()->attach([$duty->id, $secondDuty->id], [
            'start_date' => now()->subMonth(),
            'end_date' => today(),
        ]);
        User::factory()->hasAttached($duty, ['start_date' => now()->subYears(3), 'end_date' => now()->subYears(2)])->create();
        User::factory()->hasAttached($duty, ['start_date' => now()->addMonth(), 'end_date' => null])->create();

        $response = asUserWithInertia($this->admin)->get(route('institutionGraph'))->assertOk();

        $node = collect($response->json('props.institutions'))->firstWhere('id', $institution->id);
        expect($node)->toMatchArray(['id' => $institution->id, 'users_count' => 1]);
    });
});

describe('unfinished reservation', function (): void {
    test('home points back to a started reservation', function (): void {
        asUserWithInertia($this->user)->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->where('reservationDraft', null));

        $draft = ReservationDraft::factory()->for($this->user)->withPeriod()->create();
        ReservationDraftItem::factory()->for($draft, 'draft')->for(Resource::factory()->for($this->tenant))->create();

        asUserWithInertia($this->user)->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('reservationDraft.count', 1)
                ->where('reservationDraft.name', null)
                ->where('reservationDraft.start_time', $draft->start_time->getTimestampMs())
            );
    });

    test('a named draft with nothing picked yet still shows', function (): void {
        ReservationDraft::factory()->for($this->user)->create(['name' => 'Stovykla']);

        asUserWithInertia($this->user)->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('reservationDraft.name', 'Stovykla')
                ->where('reservationDraft.count', 0)
            );
    });
});
