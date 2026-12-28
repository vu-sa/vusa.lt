<?php

use App\Models\Activity;
use App\Models\AgendaItemNote;
use App\Models\Content;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\Page;
use App\Models\Pivots\AgendaItem;
use App\Models\Pivots\Dutiable;
use App\Models\Problem;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Vote;
use App\Support\Activity\RelationLog;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tiptap\Editor;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->user = makeUser($this->tenant);
    $this->admin = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->tenant);

    $this->institution = Institution::factory()->for($this->tenant)->create();
    $this->meeting = Meeting::factory()->create();
    $this->meeting->institutions()->attach($this->institution->id);
});

test('the meeting feed contains a vote change and marks it as not-root', function (): void {
    $agendaItem = AgendaItem::factory()->for($this->meeting, 'meeting')->create();
    $vote = Vote::factory()->for($agendaItem, 'agendaItem')->create();

    $vote->update(['decision' => 'positive']);

    $response = asUser($this->admin)
        ->getJson(route('api.v1.admin.activityLog.index', ['subjectType' => 'meeting', 'subjectId' => $this->meeting->id]))
        ->assertStatus(200)
        ->json('data');

    $voteEntry = collect($response)->first(fn ($entry) => $entry['subject']['type'] === 'vote' && $entry['event'] === 'updated');

    expect($voteEntry)->not->toBeNull()
        ->and($voteEntry['subject']['id'])->toBe($vote->id)
        ->and($voteEntry['subject']['is_root'])->toBeFalse();
});

test('scope=self excludes descendant activities from the meeting feed', function (): void {
    $agendaItem = AgendaItem::factory()->for($this->meeting, 'meeting')->create();
    $vote = Vote::factory()->for($agendaItem, 'agendaItem')->create();
    $vote->update(['decision' => 'positive']);

    $data = asUser($this->admin)
        ->getJson(route('api.v1.admin.activityLog.index', [
            'subjectType' => 'meeting',
            'subjectId' => $this->meeting->id,
            'scope' => 'self',
        ]))
        ->assertStatus(200)
        ->json('data');

    expect(collect($data)->pluck('subject.type'))->not->toContain('vote');
});

test('the feed says whether anything beneath the record has changes', function (): void {
    $hasRelated = fn (): bool => asUser($this->admin)
        ->getJson(route('api.v1.admin.activityLog.index', ['subjectType' => 'meeting', 'subjectId' => $this->meeting->id]))
        ->assertOk()->json('meta.has_related');

    expect($hasRelated())->toBeFalse();

    AgendaItem::factory()->for($this->meeting, 'meeting')->create();

    expect($hasRelated())->toBeTrue();
});

test('a duty\'s default feed contains its own changes, which are rooted at its institution', function (): void {
    $duty = Duty::factory()->for($this->institution)->create();
    $duty->update(['email' => 'pareigos@example.com']);

    $response = asUser($this->admin)
        ->getJson(route('api.v1.admin.activityLog.index', ['subjectType' => 'duty', 'subjectId' => $duty->id]))
        ->assertOk();

    expect($response->json('data.*.event'))->toBe(['updated', 'created'])
        ->and($response->json('meta.has_related'))->toBeFalse();
});

test('an agenda item\'s feed holds its own, vote and note changes, but no other item\'s', function (): void {
    [$item, $otherItem] = AgendaItem::factory()->for($this->meeting, 'meeting')->count(2)->create(['is_private' => false]);
    $vote = Vote::factory()->for($item, 'agendaItem')->create(['decision' => 'negative']);
    $note = AgendaItemNote::factory()->for($item, 'agendaItem')->create();
    Vote::factory()->for($otherItem, 'agendaItem')->create();
    $vote->update(['decision' => 'positive']);
    app()->setLocale('lt');

    $feed = fn (array $query = []) => asUser($this->admin)
        ->getJson(route('api.v1.admin.activityLog.index', ['subjectType' => 'agendaItem', 'subjectId' => $item->id, ...$query]))
        ->assertOk();
    $entries = collect($feed()->json('data'));

    expect($entries->pluck('subject.id')->unique()->sort()->values()->all())->toBe(collect([$item->id, $vote->id, $note->id])->sort()->values()->all())
        ->and($entries->where('subject.is_root', true)->pluck('subject.id')->unique()->values()->all())->toBe([$item->id])
        ->and($entries->firstWhere('event', 'updated')['changes'][0])->toMatchArray(['label' => 'Sprendimas', 'old_display' => 'Nepriimtas', 'new_display' => 'Priimtas'])
        ->and($feed()->json('meta.has_related'))->toBeTrue()
        ->and(collect($feed(['scope' => 'self'])->json('data'))->pluck('subject.id')->unique()->all())->toBe([$item->id]);
});

test('a private agenda item\'s feed is refused to whoever cannot read the item', function (): void {
    $item = AgendaItem::factory()->for($this->meeting, 'meeting')->create(['is_private' => true]);

    asUser($this->user)
        ->getJson(route('api.v1.admin.activityLog.index', ['subjectType' => 'agendaItem', 'subjectId' => $item->id]))
        ->assertForbidden();
});

test('unauthenticated requests are rejected', function (): void {
    $this->getJson(route('api.v1.admin.activityLog.index', ['subjectType' => 'meeting', 'subjectId' => $this->meeting->id]))
        ->assertStatus(401);
});

test('a user without view access on the subject gets a 403 JSON response', function (): void {
    asUser($this->user)
        ->getJson(route('api.v1.admin.activityLog.index', ['subjectType' => 'meeting', 'subjectId' => $this->meeting->id]))
        ->assertStatus(403);
});

test('an unknown subject type 404s without instantiating anything', function (): void {
    asUser($this->admin)
        ->getJson(route('api.v1.admin.activityLog.index', ['subjectType' => 'foo', 'subjectId' => $this->meeting->id]))
        ->assertStatus(404);
});

test('a subject type not in the allowlist 404s even though the model exists', function (): void {
    asUser($this->admin)
        ->getJson(route('api.v1.admin.activityLog.index', ['subjectType' => 'comment', 'subjectId' => '01H0000000000000000000000']))
        ->assertStatus(404);
});

test('cursor pagination returns non-overlapping pages and signals has_more correctly', function (): void {
    $problem = Problem::factory()->create(['tenant_id' => $this->tenant->id]);

    foreach (range(1, 12) as $i) {
        $problem->update(['status' => $i % 2 === 0 ? 'in_progress' : 'open']);
    }

    $first = asUser($this->admin)
        ->getJson(route('api.v1.admin.activityLog.index', [
            'subjectType' => 'problem',
            'subjectId' => $problem->id,
            'per_page' => 5,
        ]))
        ->assertStatus(200);

    $firstIds = collect($first->json('data'))->pluck('id');
    expect($firstIds)->toHaveCount(5)
        ->and($first->json('meta.cursor.has_more'))->toBeTrue();

    $nextCursor = $first->json('meta.cursor.next');
    expect($nextCursor)->not->toBeNull();

    $second = asUser($this->admin)
        ->getJson(route('api.v1.admin.activityLog.index', [
            'subjectType' => 'problem',
            'subjectId' => $problem->id,
            'per_page' => 5,
            'cursor' => $nextCursor,
        ]))
        ->assertStatus(200);

    $secondIds = collect($second->json('data'))->pluck('id');

    expect($secondIds)->toHaveCount(5)
        ->and($firstIds->intersect($secondIds))->toBeEmpty();
});

test('enum, relation, and rich changes are formatted with the right shape', function (): void {
    $responsibleUser = User::factory()->create(['name' => 'Jonas Jonaitis']);
    $problem = Problem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'status' => 'open',
        'responsible_user_id' => null,
    ]);

    $problem->update([
        'status' => 'resolved',
        'responsible_user_id' => $responsibleUser->id,
        'description' => ['lt' => '<p>Nauja santrauka</p>', 'en' => '<p>New summary</p>'],
    ]);

    $data = asUser($this->admin)
        ->getJson(route('api.v1.admin.activityLog.index', ['subjectType' => 'problem', 'subjectId' => $problem->id]))
        ->assertStatus(200)
        ->json('data');

    $updated = collect($data)->first(fn ($entry) => $entry['event'] === 'updated');
    $changes = collect($updated['changes']);

    $statusChange = $changes->firstWhere('key', 'status');
    expect($statusChange['type'])->toBe('enum')
        ->and($statusChange['new_display'])->not->toBeNull()
        ->and($statusChange['new_display'])->not->toBe('resolved');

    $userChange = $changes->firstWhere('key', 'responsible_user_id');
    expect($userChange['type'])->toBe('relation')
        ->and($userChange['new_display'])->toBe('Jonas Jonaitis');

    // description is translatable, logged as a raw {"lt":..,"en":..} JSON
    // string (see Problem::getActivitylogOptions()) and split into one row
    // per locale (see ActivityChangeFormatter::localeMapChanges()) -- both
    // locales changed here, so both rows appear.
    $descriptionChangeLt = $changes->firstWhere('key', 'description.lt');
    expect($descriptionChangeLt['type'])->toBe('diff')
        ->and($descriptionChangeLt['label'])->toContain('LT')
        ->and($descriptionChangeLt['new_display'])->toContain('Nauja santrauka')
        ->and($descriptionChangeLt['new_display'])->not->toContain('<p>');

    $descriptionChangeEn = $changes->firstWhere('key', 'description.en');
    expect($descriptionChangeEn['type'])->toBe('diff')
        ->and($descriptionChangeEn['label'])->toContain('EN')
        ->and($descriptionChangeEn['new_display'])->toContain('New summary');
});

test('the page feed contains a content-part edit labelled by block type and position, and marks it as not-root', function (): void {
    $page = Page::factory()->create(['tenant_id' => $this->tenant->id]);
    $part = $page->content->parts->first();

    $part->update(['json_content' => (new Editor)->setContent('<p>New body text</p>')->getDocument()]);

    $data = asUser($this->admin)
        ->getJson(route('api.v1.admin.activityLog.index', ['subjectType' => 'page', 'subjectId' => $page->id]))
        ->assertStatus(200)
        ->json('data');

    $entry = collect($data)->first(fn ($e) => $e['subject']['type'] === 'contentPart' && $e['event'] === 'updated');

    expect($entry)->not->toBeNull()
        ->and($entry['subject']['id'])->toBe((string) $part->id)
        ->and($entry['subject']['is_root'])->toBeFalse()
        ->and($entry['subject']['label'])->toContain('#1');
});

test('subject_type=contentPart filters the page feed to block edits only, and scope=self excludes them', function (): void {
    $page = Page::factory()->create(['tenant_id' => $this->tenant->id]);
    $part = $page->content->parts->first();
    $part->update(['json_content' => (new Editor)->setContent('<p>Edited</p>')->getDocument()]);
    $page->update(['title' => 'Renamed page']);

    $filtered = asUser($this->admin)
        ->getJson(route('api.v1.admin.activityLog.index', [
            'subjectType' => 'page',
            'subjectId' => $page->id,
            'subject_type' => 'contentPart',
        ]))
        ->assertStatus(200)
        ->json('data');

    expect(collect($filtered)->pluck('subject.type')->unique()->all())->toBe(['contentPart']);

    $selfScoped = asUser($this->admin)
        ->getJson(route('api.v1.admin.activityLog.index', [
            'subjectType' => 'page',
            'subjectId' => $page->id,
            'scope' => 'self',
        ]))
        ->assertStatus(200)
        ->json('data');

    expect(collect($selfScoped)->pluck('subject.type'))->not->toContain('contentPart');
});

test('subjectType=contentPart 404s as a root -- it is descendant-only in the allowlist', function (): void {
    $page = Page::factory()->create(['tenant_id' => $this->tenant->id]);
    $part = $page->content->parts->first();

    asUser($this->admin)
        ->getJson(route('api.v1.admin.activityLog.index', ['subjectType' => 'contentPart', 'subjectId' => $part->id]))
        ->assertStatus(404);
});

test('a tenant homepage content-part edit is reachable via the tenant root feed, and requires super admin', function (): void {
    $tenant = Tenant::factory()->create();
    $content = Content::factory()->create();
    $tenant->homepageContents()->create(['content_id' => $content->id, 'locale' => 'lt']);
    $part = $content->parts()->create(['type' => 'tiptap', 'json_content' => [], 'order' => 0]);

    $part->update(['json_content' => (new Editor)->setContent('<p>Edited homepage block</p>')->getDocument()]);

    asUser($this->admin)
        ->getJson(route('api.v1.admin.activityLog.index', ['subjectType' => 'tenant', 'subjectId' => $tenant->id]))
        ->assertStatus(403);

    $superAdmin = makeAdminUser($tenant);

    $data = asUser($superAdmin)
        ->getJson(route('api.v1.admin.activityLog.index', ['subjectType' => 'tenant', 'subjectId' => $tenant->id]))
        ->assertStatus(200)
        ->json('data');

    expect(collect($data)->pluck('subject.type'))->toContain('contentPart');
});

test('a relation_updated activity carries the attached/detached members and rolls up to the parent Institution', function (string $relation): void {
    $duty = Duty::factory()->for($this->institution, 'institution')->create();
    $user = User::factory()->create(['name' => 'Jonas Jonaitis']);

    if ($relation !== 'current_or_upcoming_users') {
        activity()->performedOn($duty)->event('relation_updated')->withProperties([
            'relation' => $relation, 'attached' => [['id' => $user->id, 'label' => $user->name]], 'detached' => [],
        ])->log('relation_updated');
    } else {
        $duty->attachAudited('current_or_upcoming_users', [$user->id => ['start_date' => today()]]);
    }

    $data = asUser($this->admin)
        ->getJson(route('api.v1.admin.activityLog.index', ['subjectType' => 'institution', 'subjectId' => $this->institution->id]))
        ->assertStatus(200)
        ->json('data');

    $entry = collect($data)->first(fn ($e) => $e['event'] === 'relation_updated');

    expect($entry)->not->toBeNull()
        ->and($entry['subject']['type'])->toBe('duty')
        ->and($entry['subject']['is_root'])->toBeFalse()
        ->and($entry['relation_change']['relation'])->toBe($relation)
        ->and($entry['relation_change']['label'])->toBe(Str::ucfirst(__('entities.common.'.$relation)))
        ->and($entry['relation_change']['attached'][0]['label'])->toBe('Jonas Jonaitis')
        ->and($entry['relation_change']['detached'])->toBe([]);
})->with([
    'legacy all-time members' => 'users',
    'legacy current members' => 'current_users',
    'current and upcoming members' => 'current_or_upcoming_users',
]);

test('role history returns responsibility changes and authorizes against the role', function (): void {
    $role = Role::factory()->create();
    $managerRole = Role::factory()->create();
    $managerRole->givePermissionTo('roles.read.*');
    $this->admin->assignRole($managerRole);
    $url = route('api.v1.admin.activityLog.index', ['subjectType' => 'role', 'subjectId' => $role->id]);

    asUser($this->admin);
    $role->update(['title' => ['lt' => 'Pakeistas pavadinimas', 'en' => 'Updated title']]);
    $edit = Activity::forSubject($role)->forEvent('updated')->sole();

    $entry = activity()->performedOn($role)->causedBy($this->admin)->event('relation_updated')
        ->withProperties(['relation' => 'permissions', 'attached' => [['id' => 'news.update.padalinys', 'label' => 'news.update.padalinys']], 'detached' => []])
        ->log('relation_updated');

    $response = asUser($this->admin)->getJson($url)->assertOk();
    $returned = collect($response->json('data'))->firstWhere('id', $entry->id);
    expect($returned)->not->toBeNull()
        ->and($returned['subject']['type'])->toBe('role')
        ->and($returned['relation_change']['relation'])->toBe('permissions')
        ->and(collect($response->json('data'))->firstWhere('id', $edit->id)['causer']['id'])->toBe($this->admin->id);

    asUser($this->user)->getJson($url)->assertForbidden();
});

test('the meeting feed batches access checks for private agenda and vote entries', function (): void {
    $this->meeting->update(['start_time' => now()->subMonth()]);
    $duty = Duty::factory()->for($this->institution)->create();
    $this->user->duties()->attach($duty, [
        'start_date' => today()->subMonths(2),
        'end_date' => $this->meeting->start_time->toDateString(),
    ]);

    $addEntries = function (int $count): array {
        $activityIds = [];

        foreach (AgendaItem::factory()->for($this->meeting)->count($count)->create(['is_private' => true]) as $item) {
            $vote = Vote::factory()->for($item, 'agendaItem')->create();

            foreach ([$item, $vote] as $subject) {
                $activityIds[] = activity()->performedOn($subject)->causedBy($this->admin)
                    ->event('updated')->log('updated')->id;
            }
        }

        return $activityIds;
    };
    $fetch = fn () => asUser($this->user)->getJson(route('api.v1.admin.activityLog.index', [
        'subjectType' => 'meeting',
        'subjectId' => $this->meeting->id,
        'event' => 'updated',
        'causer_id' => $this->admin->id,
        'per_page' => 50,
    ]))->assertOk();

    $measure = function (array $expectedIds) use ($fetch): int {
        $fetch();
        DB::flushQueryLog();
        DB::enableQueryLog();

        try {
            $response = $fetch();
            $queries = DB::getQueryLog();
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }

        expect(collect($response->json('data'))->pluck('id')->all())->toContain(...$expectedIds)
            ->and(collect($queries)->filter(fn (array $query): bool => str_contains($query['query'], 'date(meetings.start_time)')))->toHaveCount(1);

        return count($queries);
    };

    $first = $addEntries(1);
    $small = $measure($first);

    expect($measure([...$first, ...$addEntries(4)]))->toBe($small);
});

describe('holders whose term has not started', function (): void {
    beforeEach(function (): void {
        $this->duty = Duty::factory()->for($this->institution)->create();
        $this->reader = makeTenantUserWithPermissions(['institutions.read.padalinys', 'duties.read.padalinys', 'users.read.padalinys'], $this->tenant);
        $this->incoming = User::factory()->create(['name' => 'Būsimas Narys']);
        $this->current = User::factory()->create(['name' => 'Esamas Narys']);
        $this->duty->attachAudited('current_or_upcoming_users', [
            $this->incoming->id => ['start_date' => today()->addMonth()],
            $this->current->id => ['start_date' => today()],
        ]);
        $this->names = fn (User $viewer, string $type, string $id): array => collect(asUser($viewer)
            ->getJson(route('api.v1.admin.activityLog.index', ['subjectType' => $type, 'subjectId' => $id]))
            ->assertOk()->json('data'))
            ->where('event', 'relation_updated')->flatMap(fn (array $entry): array => $entry['relation_change']['attached'])->pluck('label')->all();
    });

    test('are left out of the institution and duty history for a reader', function (): void {
        expect(($this->names)($this->reader, 'institution', $this->institution->id))->toBe(['Esamas Narys'])
            ->and(($this->names)($this->reader, 'duty', $this->duty->id))->toBe(['Esamas Narys']);
    });

    test('are shown to whoever manages the institution', function (): void {
        expect(($this->names)($this->admin, 'institution', $this->institution->id))->toEqualCanonicalizing(['Būsimas Narys', 'Esamas Narys']);
    });

    test('are shown once the term starts', function (): void {
        $this->travelTo(today()->addMonth()->addHour());

        expect(($this->names)($this->reader, 'duty', $this->duty->id))->toEqualCanonicalizing(['Būsimas Narys', 'Esamas Narys']);
    });

    test('edits of an upcoming term are shown only to whoever manages the institution, until it starts', function (): void {
        $term = Dutiable::query()->where('dutiable_id', $this->incoming->id)->sole();
        $this->actingAs($this->admin);
        $term->update(['end_date' => today()->addYear()]);
        $entries = fn (User $viewer): array => collect(asUser($viewer)
            ->getJson(route('api.v1.admin.activityLog.index', ['subjectType' => 'duty', 'subjectId' => $this->duty->id]))
            ->assertOk()->json('data'))->where('subject.type', 'dutiable')->pluck('subject.label')->all();

        expect($entries($this->reader))->toBeEmpty()
            ->and($entries($this->admin))->toBe(['Būsimas Narys']);

        $this->travelTo(today()->addMonth()->addHour());

        expect($entries($this->reader))->toBe(['Būsimas Narys']);
    });

    test('secretaries are shown only to whoever manages the institution', function (): void {
        RelationLog::record($this->institution, 'secretaries', attached: [['id' => 'a', 'label' => 'Būsima Sekretorė']]);

        expect(($this->names)($this->reader, 'institution', $this->institution->id))->not->toContain('Būsima Sekretorė')
            ->and(($this->names)($this->admin, 'institution', $this->institution->id))->toContain('Būsima Sekretorė');
    });
});
