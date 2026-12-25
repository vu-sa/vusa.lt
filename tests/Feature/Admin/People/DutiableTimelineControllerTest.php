<?php

use App\Actions\CollapseOverlappingDutiables;
use App\Actions\Dutiables\BuildDutiableTimeline;
use App\Events\DutiableChanged;
use App\Http\Resources\CommentResource;
use App\Models\Cadence;
use App\Models\Comment;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\Pivots\Dutiable;
use App\Models\Role;
use App\Models\Tenant;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Spatie\Activitylog\Models\Activity;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();

    $role = Role::firstOrCreate(['name' => ResponsibilitySeeder::UNIT_COMMUNICATION, 'guard_name' => 'web']);
    $role->givePermissionTo([
        'duties.read.padalinys',
        'duties.update.padalinys',
        'users.read.padalinys',
        // The page and the API both authorize `view` on the scope institution; the four
        // seeded roles that hold duties.update.padalinys all hold this one too.
        'institutions.read.padalinys',
    ]);

    $this->manager = makeUser($this->tenant);
    $this->duty = $this->manager->duties()->first();
    $this->duty->assignRole(ResponsibilitySeeder::UNIT_COMMUNICATION);

    $this->holder = makeUser($this->tenant);

    $this->row = Dutiable::factory()->create([
        'duty_id' => $this->duty->id,
        'dutiable_id' => $this->holder->id,
        'start_date' => '2024-05-18',
        'end_date' => '2025-05-17',
    ]);
});

function applyTimeline(array $operations, array $extra = []): array
{
    return ['operations' => $operations, ...$extra];
}

describe('authorization', function (): void {
    test('a guest is redirected to login', function (): void {
        $this->post(route('dutiables.timeline.apply'), applyTimeline([[
            'type' => 'set_dates', 'row_ids' => [$this->row->id], 'start_date' => '2024-07-01',
        ]]))->assertRedirect(route('login'));
    });

    test('a batch containing one unmanageable row is refused whole', function (): void {
        $otherTenant = Tenant::query()->where('id', '!=', $this->tenant->id)->first()
            ?? Tenant::factory()->create();

        $stranger = makeUser($otherTenant);
        $strangerRow = Dutiable::factory()->create([
            'duty_id' => $stranger->duties()->first()->id,
            'dutiable_id' => $stranger->id,
            'start_date' => '2024-07-01',
        ]);

        asUser($this->manager)->post(route('dutiables.timeline.apply'), applyTimeline([[
            'type' => 'set_dates',
            'row_ids' => [$this->row->id, $strangerRow->id],
            'start_date' => '2024-09-01',
        ]]))->assertForbidden();

        expect($this->row->fresh()->start_date->toDateString())->toBe('2024-05-18')
            ->and($strangerRow->fresh()->start_date->toDateString())->toBe('2024-07-01');
    });
});

/**
 * The roles the guide's "Kas ką gali" names, as seeded — so the page and this test cannot
 * drift apart.
 */
describe('the roles the guide names', function (): void {
    test('opens the tool and moves a period in their padalinys', function (string $role, bool $canOpen, bool $canEdit): void {
        $actor = makeUser($this->tenant);
        $actor->duties()->first()->syncRoles([$role]);

        asUser($actor)->get(route('dutiables.timeline'))->assertStatus($canOpen ? 200 : 403);

        asUser($actor)->post(route('dutiables.timeline.apply'), applyTimeline([[
            'type' => 'set_dates', 'row_ids' => [$this->row->id], 'start_date' => '2024-07-01',
        ]]))->assertStatus($canEdit ? 302 : 403);

        expect($this->row->fresh()->start_date->toDateString())->toBe($canEdit ? '2024-07-01' : '2024-05-18');
    })->with([
        ResponsibilitySeeder::UNIT_COMMUNICATION => [ResponsibilitySeeder::UNIT_COMMUNICATION, true, true],
        ResponsibilitySeeder::UNIT_LEADERSHIP => [ResponsibilitySeeder::UNIT_LEADERSHIP, true, true],
        ResponsibilitySeeder::REP_COORDINATION => [ResponsibilitySeeder::REP_COORDINATION, true, true],
        ResponsibilitySeeder::FULL_ADMIN => [ResponsibilitySeeder::FULL_ADMIN, true, true],
        ResponsibilitySeeder::CENTRAL_REP_VIEWER => [ResponsibilitySeeder::CENTRAL_REP_VIEWER, true, false],
        ResponsibilitySeeder::REPRESENTATION => [ResponsibilitySeeder::REPRESENTATION, false, false],
    ]);

    test('a full administrator also moves periods in another padalinys', function (): void {
        $otherTenant = Tenant::query()->where('id', '!=', $this->tenant->id)->firstOrFail();
        $stranger = makeUser($otherTenant);
        $strangerRow = Dutiable::factory()->create([
            'duty_id' => $stranger->duties()->first()->id,
            'dutiable_id' => $stranger->id,
            'start_date' => '2024-05-18',
            'end_date' => '2024-12-31',
        ]);

        $central = makeUser($this->tenant);
        $central->duties()->first()->syncRoles([ResponsibilitySeeder::FULL_ADMIN]);

        asUser($central)->post(route('dutiables.timeline.apply'), applyTimeline([[
            'type' => 'set_dates', 'row_ids' => [$strangerRow->id], 'start_date' => '2024-07-01',
        ]]))->assertRedirect();

        expect($strangerRow->fresh()->start_date->toDateString())->toBe('2024-07-01');
    });

    test('an assignable tenant coordinator moves periods of their own tenant member on a cross-tenant duty', function (): void {
        $otherTenant = Tenant::query()->where('id', '!=', $this->tenant->id)->firstOrFail();
        $this->duty->assignableTenants()->attach($otherTenant->id);

        $crossAdmin = makeUser($otherTenant);
        $crossAdmin->duties()->first()->syncRoles([ResponsibilitySeeder::UNIT_COMMUNICATION]);

        $crossMember = makeUser($otherTenant);
        $crossRow = Dutiable::factory()->create([
            'duty_id' => $this->duty->id,
            'dutiable_id' => $crossMember->id,
            'tenant_id' => $otherTenant->id,
            'start_date' => '2024-05-18',
        ]);

        asUser($crossAdmin)->post(route('dutiables.timeline.apply'), applyTimeline([[
            'type' => 'set_dates', 'row_ids' => [$crossRow->id], 'start_date' => '2024-07-01',
        ]]))->assertRedirect();

        expect($crossRow->fresh()->start_date->toDateString())->toBe('2024-07-01');
    });

    test('an assignable tenant coordinator cannot move an owning-tenant member on that duty', function (): void {
        $otherTenant = Tenant::query()->where('id', '!=', $this->tenant->id)->firstOrFail();
        $this->duty->assignableTenants()->attach($otherTenant->id);

        $crossAdmin = makeUser($otherTenant);
        $crossAdmin->duties()->first()->syncRoles([ResponsibilitySeeder::UNIT_COMMUNICATION]);

        // $this->row belongs to $this->holder who sits in $this->tenant (the owning tenant).
        asUser($crossAdmin)->post(route('dutiables.timeline.apply'), applyTimeline([[
            'type' => 'set_dates', 'row_ids' => [$this->row->id], 'start_date' => '2024-07-01',
        ]]))->assertForbidden();

        expect($this->row->fresh()->start_date->toDateString())->toBe('2024-05-18');
    });
});

describe('the standalone page', function (): void {
    test('a guest is redirected to login', function (): void {
        $this->get(route('dutiables.timeline'))->assertRedirect(route('login'));
    });

    test('someone who may read duties gets the page', function (): void {
        asUser($this->manager)->get(route('dutiables.timeline'))->assertOk();
    });

    /**
     * The page gates on viewAny(Duty), and the action window's coordinator entry mirrors
     * that with `auth.can.index.duty` — a button offered on any other basis would send
     * people straight into this 403.
     */
    test('someone who may not read duties is refused', function (): void {
        asUser($this->holder)->get(route('dutiables.timeline'))->assertStatus(403);
    });

    test('an institution in the query string preloads the scope', function (): void {
        $institution = $this->duty->institution;

        // Plain GET, not asUserWithInertia(): the stub Inertia version header makes the
        // middleware answer 409 on a page request rather than rendering it.
        asUserWithInertia($this->manager)
            ->get(route('dutiables.timeline', ['institution' => $institution->id]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/People/DutiableTimeline')
                ->where('initialInstitution.id', $institution->id));
    });

    test('an institution id that does not exist is a validation error, not a 500', function (): void {
        asUser($this->manager)
            ->get(route('dutiables.timeline', ['institution' => '01jnotarealinstitution000']))
            ->assertSessionHasErrors('institution');
    });

    test('with no query string the page opens on the institution the actor sits in', function (): void {
        asUserWithInertia($this->manager)
            ->get(route('dutiables.timeline'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('initialInstitution.id', $this->duty->institution_id)
                ->where('userInstitutions.0.id', $this->duty->institution_id));
    });

    test('a second duty in the same institution ranks it above one held once', function (): void {
        // Someone with several duties is the ordinary case, so the default is a ranking:
        // the body they are busiest in wins, and the rest stay one click away in the menu.
        $secondary = Duty::factory()->for(Institution::factory()->for($this->tenant))->create();
        $this->manager->duties()->attach($secondary, ['start_date' => now()->subDay()]);
        $this->manager->duties()->attach(
            Duty::factory()->for($this->duty->institution)->create(),
            ['start_date' => now()->subDay()],
        );

        asUserWithInertia($this->manager)
            ->get(route('dutiables.timeline'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('initialInstitution.id', $this->duty->institution_id)
                ->where('userInstitutions.0.id', $this->duty->institution_id)
                ->count('userInstitutions', 2));
    });

    test('a seat in another padalinys is offered too, since members read their own institution', function (): void {
        $foreign = Tenant::query()->where('id', '!=', $this->tenant->id)->firstOrFail();
        $foreignInstitution = Institution::factory()->for($foreign)->create();
        $this->manager->duties()->attach(
            Duty::factory()->for($foreignInstitution)->create(),
            ['start_date' => now()->subDay()],
        );

        asUserWithInertia($this->manager)
            ->get(route('dutiables.timeline'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('userInstitutions', fn ($institutions): bool => collect($institutions)->pluck('id')->contains($foreignInstitution->id))
                ->count('userInstitutions', 2));
    });

    test('an ended duty does not decide the default scope', function (): void {
        $ended = Duty::factory()->for(Institution::factory()->for($this->tenant))->create();
        $this->manager->duties()->attach($ended, [
            'start_date' => now()->subYears(2),
            'end_date' => now()->subYear(),
        ]);

        asUserWithInertia($this->manager)
            ->get(route('dutiables.timeline'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('initialInstitution.id', $this->duty->institution_id)
                ->count('userInstitutions', 1));
    });
});

describe('validation', function (): void {
    test('an unknown operation type is rejected', function (): void {
        asUserWithInertia($this->manager)->post(route('dutiables.timeline.apply'), applyTimeline([[
            'type' => 'teleport', 'row_ids' => [$this->row->id],
        ]]))->assertSessionHasErrors('operations.0.type');
    });

    test('close_open_ended without an end date is rejected', function (): void {
        asUserWithInertia($this->manager)->post(route('dutiables.timeline.apply'), applyTimeline([[
            'type' => 'close_open_ended', 'row_ids' => [$this->row->id],
        ]]))->assertSessionHasErrors('operations.0.end_date');
    });

    test('align_to_cadence without a cadence is accepted and resolves per edge', function (): void {
        Cadence::factory()->create([
            'institution_id' => null, 'start_date' => '2024-07-01', 'end_date' => '2025-06-30',
        ]);

        asUserWithInertia($this->manager)->post(route('dutiables.timeline.apply'), applyTimeline([[
            'type' => 'align_to_cadence', 'row_ids' => [$this->row->id],
        ]]))->assertRedirect()->assertSessionHasNoErrors();
    });
});

describe('applying', function (): void {
    test('set_dates writes the literal dates, with no off-by-one', function (): void {
        asUserWithInertia($this->manager)->post(route('dutiables.timeline.apply'), applyTimeline([[
            'type' => 'set_dates',
            'row_ids' => [$this->row->id],
            'start_date' => '2025-05-18',
            'end_date' => '2026-05-17',
        ]]))->assertRedirect();

        $fresh = $this->row->fresh();
        expect($fresh->start_date->toDateString())->toBe('2025-05-18')
            ->and($fresh->end_date->toDateString())->toBe('2026-05-17');
    });

    test('an explicit null end date makes a row open-ended', function (): void {
        asUserWithInertia($this->manager)->post(route('dutiables.timeline.apply'), applyTimeline([[
            'type' => 'set_dates', 'row_ids' => [$this->row->id], 'end_date' => null,
        ]]))->assertRedirect();

        expect($this->row->fresh()->end_date)->toBeNull();
    });

    /**
     * The whole point of an omitted `cadence_id`: a row covering two terms is straightened
     * against the term each of its edges actually sits in, not against the start's.
     */
    test('align_to_cadence with no cadence aligns each edge to its own term', function (): void {
        Cadence::factory()->create([
            'institution_id' => null, 'start_date' => '2024-07-01', 'end_date' => '2025-06-30',
        ]);
        Cadence::factory()->create([
            'institution_id' => null, 'start_date' => '2025-07-01', 'end_date' => '2026-06-30',
        ]);

        $spanning = Dutiable::factory()->create([
            'duty_id' => $this->duty->id,
            'start_date' => '2024-07-05',
            'end_date' => '2026-06-20',
        ]);

        asUserWithInertia($this->manager)->post(route('dutiables.timeline.apply'), applyTimeline([[
            'type' => 'align_to_cadence', 'row_ids' => [$spanning->id],
        ]]))->assertRedirect();

        $fresh = $spanning->fresh();
        expect($fresh->start_date->toDateString())->toBe('2024-07-01')
            ->and($fresh->end_date->toDateString())->toBe('2026-06-30');
    });

    test('operations fold in order', function (): void {
        asUserWithInertia($this->manager)->post(route('dutiables.timeline.apply'), applyTimeline([
            ['type' => 'set_dates', 'row_ids' => [$this->row->id], 'end_date' => null],
            ['type' => 'close_open_ended', 'row_ids' => [$this->row->id], 'end_date' => '2025-06-30'],
        ]))->assertRedirect();

        expect($this->row->fresh()->end_date->toDateString())->toBe('2025-06-30');
    });

    test('align_to_cadence leaves a row further out than the threshold alone', function (): void {
        $cadence = Cadence::factory()->create([
            'institution_id' => null,
            'start_date' => '2024-07-01',
            'end_date' => '2025-06-30',
        ]);

        $farOut = Dutiable::factory()->create([
            'duty_id' => $this->duty->id,
            'start_date' => '2024-01-15',
            'end_date' => '2025-06-30',
        ]);

        asUserWithInertia($this->manager)->post(route('dutiables.timeline.apply'), applyTimeline([[
            'type' => 'align_to_cadence',
            'row_ids' => [$this->row->id, $farOut->id],
            'cadence_id' => $cadence->id,
            'edges' => 'start',
            'threshold_days' => 45,
        ]]))->assertRedirect();

        expect($this->row->fresh()->start_date->toDateString())->toBe('2024-07-01')
            ->and($farOut->fresh()->start_date->toDateString())->toBe('2024-01-15');
    });

    test('close_open_ended only touches rows without an end date', function (): void {
        $open = Dutiable::factory()->create([
            'duty_id' => $this->duty->id,
            'start_date' => '2024-07-01',
            'end_date' => null,
        ]);

        asUserWithInertia($this->manager)->post(route('dutiables.timeline.apply'), applyTimeline([[
            'type' => 'close_open_ended',
            'row_ids' => [$this->row->id, $open->id],
            'end_date' => '2025-06-30',
        ]]))->assertRedirect();

        expect($open->fresh()->end_date->toDateString())->toBe('2025-06-30')
            ->and($this->row->fresh()->end_date->toDateString())->toBe('2025-05-17');
    });

    test('each written row fires its own DutiableChanged event', function (): void {
        $second = Dutiable::factory()->create([
            'duty_id' => $this->duty->id,
            'start_date' => '2024-07-01',
        ]);

        // Faked after the fixture, so the count is only what the endpoint itself wrote.
        Event::fake([DutiableChanged::class]);

        asUserWithInertia($this->manager)->post(route('dutiables.timeline.apply'), applyTimeline([[
            'type' => 'set_dates', 'row_ids' => [$this->row->id, $second->id], 'start_date' => '2024-06-18',
        ]]))->assertRedirect();

        Event::assertDispatchedTimes(DutiableChanged::class, 2);
    });
});

describe('rows that must not be written', function (): void {
    test('a derived ex-officio row is reported as blocked and left untouched', function (): void {
        $derived = Dutiable::factory()->create([
            'duty_id' => $this->duty->id,
            'dutiable_id' => $this->holder->id,
            'via_dutiable_id' => $this->row->id,
            'start_date' => '2024-05-18',
            'end_date' => '2025-05-17',
        ]);

        asUserWithInertia($this->manager)->post(route('dutiables.timeline.apply'), applyTimeline([[
            'type' => 'set_dates', 'row_ids' => [$derived->id], 'start_date' => '2024-08-18',
        ]]))->assertRedirect()->assertSessionHas('info');

        expect($derived->fresh()->start_date->toDateString())->toBe('2024-05-18');
    });

    test('a move that would end a row before it starts is blocked', function (): void {
        asUserWithInertia($this->manager)->post(route('dutiables.timeline.apply'), applyTimeline([[
            'type' => 'set_dates', 'row_ids' => [$this->row->id], 'start_date' => '2026-01-01',
        ]]))->assertRedirect()->assertSessionHas('info');

        expect($this->row->fresh()->start_date->toDateString())->toBe('2024-05-18');
    });
});

describe('self-lockout guard', function (): void {
    test('a batch touching the actor own duty is rolled back until acknowledged', function (): void {
        $ownRow = $this->manager->duties()->first()->pivot;

        asUserWithInertia($this->manager)->post(route('dutiables.timeline.apply'), applyTimeline([[
            'type' => 'set_dates',
            'row_ids' => [$ownRow->id],
            'start_date' => '2019-01-01',
            'end_date' => '2019-12-31',
        ]]))->assertRedirect();

        // The role reaches the actor only through this duty, so ending it in the past
        // costs them the role — the guard must refuse and persist nothing.
        expect(Dutiable::find($ownRow->id)->start_date->toDateString())->not->toBe('2019-01-01');
    });

    test('acknowledging the warning persists the change', function (): void {
        $ownRow = $this->manager->duties()->first()->pivot;

        asUserWithInertia($this->manager)->post(route('dutiables.timeline.apply'), applyTimeline([[
            'type' => 'set_dates',
            'row_ids' => [$ownRow->id],
            'start_date' => '2019-01-01',
            'end_date' => '2019-12-31',
        ]], ['acknowledge_access_change' => true]))->assertRedirect();

        expect(Dutiable::find($ownRow->id)->start_date->toDateString())->toBe('2019-01-01');
    });
});

describe('removing a row from the timeline', function (): void {
    test('the stay flag keeps the caller where it is', function (): void {
        asUserWithInertia($this->manager)
            ->from(route('dutiables.timeline'))
            ->delete(route('dutiables.destroy', $this->row), ['stay' => true])
            ->assertRedirect(route('dutiables.timeline'));

        expect(Dutiable::query()->whereKey($this->row->id)->exists())->toBeFalse();
    });

    test('without it the deleted row returns to the user record', function (): void {
        asUserWithInertia($this->manager)
            ->delete(route('dutiables.destroy', $this->row))
            ->assertRedirect(route('users.show', $this->holder));

        expect(Dutiable::query()->whereKey($this->row->id)->exists())->toBeFalse();
    });
});

describe('merging stints', function (): void {
    beforeEach(function (): void {
        $this->earlier = Dutiable::factory()->create([
            'duty_id' => $this->duty->id,
            'dutiable_id' => $this->holder->id,
            'start_date' => '2022-07-01',
            'end_date' => '2023-06-30',
        ]);

        $this->later = Dutiable::factory()->create([
            'duty_id' => $this->duty->id,
            'dutiable_id' => $this->holder->id,
            'start_date' => '2023-09-01',
            'end_date' => '2024-06-30',
        ]);
    });

    test('two stints of one holder fold into the earliest row', function (): void {
        asUserWithInertia($this->manager)->post(route('dutiables.timeline.merge'), [
            'row_ids' => [$this->earlier->id, $this->later->id],
        ])->assertRedirect();

        $survivor = $this->earlier->fresh();

        expect($survivor)->not->toBeNull()
            ->and($survivor->start_date->toDateString())->toBe('2022-07-01')
            ->and($survivor->end_date->toDateString())->toBe('2024-06-30')
            ->and(Dutiable::query()->whereKey($this->later->id)->exists())->toBeFalse();
    });

    /** An open end swallows any dated one — the seat is still held. */
    test('an open-ended stint makes the merged row open-ended', function (): void {
        $this->later->update(['end_date' => null]);

        asUserWithInertia($this->manager)->post(route('dutiables.timeline.merge'), [
            'row_ids' => [$this->earlier->id, $this->later->id],
        ])->assertRedirect();

        expect($this->earlier->fresh()->end_date)->toBeNull();
    });

    test('bridging a gap that holds an unselected stint is refused and changes nothing', function (array $dates): void {
        $between = Dutiable::factory()->create([
            'duty_id' => $this->duty->id,
            'dutiable_id' => $this->holder->id,
            ...$dates,
        ]);

        asUserWithInertia($this->manager)->post(route('dutiables.timeline.merge'), [
            'row_ids' => [$this->earlier->id, $this->later->id],
        ])->assertSessionHasErrors('row_ids');

        expect($this->earlier->fresh()->end_date->toDateString())->toBe('2023-06-30')
            ->and($this->later->fresh())->not->toBeNull()
            ->and($between->fresh())->not->toBeNull();
    })->with([
        'inside the gap' => [['start_date' => '2023-07-10', 'end_date' => '2023-08-10']],
        'already overlapping a merged stint' => [['start_date' => '2023-06-20', 'end_date' => '2023-07-10']],
    ]);

    test('the survivor inherits details the earlier row was missing', function (): void {
        // Stated, not assumed: the factory fills additional_email 20% of the time, and
        // merge only fills gaps — so the premise has to be set rather than rolled for.
        $this->earlier->update(['additional_email' => null]);
        $this->later->update(['additional_email' => 'pirmininkas@vusa.lt']);

        asUserWithInertia($this->manager)->post(route('dutiables.timeline.merge'), [
            'row_ids' => [$this->earlier->id, $this->later->id],
        ])->assertRedirect();

        expect($this->earlier->fresh()->additional_email)->toBe('pirmininkas@vusa.lt');
    });

    test('merging terms keeps comment duty attribution on the surviving term', function (): void {
        $meeting = Meeting::factory()->hasAttached($this->duty->institution)->create();
        $comment = Comment::factory()->create([
            'commentable_type' => 'meeting',
            'commentable_id' => $meeting->id,
            'user_id' => $this->holder->id,
            'author_dutiable_id' => $this->later->id,
        ]);

        asUserWithInertia($this->manager)->post(route('dutiables.timeline.merge'), [
            'row_ids' => [$this->earlier->id, $this->later->id],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $fresh = $comment->fresh()->load('authorDutiable.duty.institution.tenant');
        $serialized = new CommentResource($fresh)->toArray(request());

        expect($fresh->author_dutiable_id)->toBe($this->earlier->id)
            ->and($serialized['author_duty'])->not->toBeNull()
            ->and($serialized['author_duty']['dutiable_id'])->toBe($this->earlier->id);
    });

    test('splitting a term across several survivors assigns each comment to the covering or closest survivor', function (): void {
        $meeting = Meeting::factory()->hasAttached($this->duty->institution)->create();
        $loser = Dutiable::factory()->create([
            'duty_id' => $this->duty->id,
            'dutiable_id' => $this->holder->id,
            'start_date' => '2022-07-01',
            'end_date' => '2024-06-30',
        ]);
        $coveredEarly = Comment::factory()->create([
            'commentable_type' => 'meeting',
            'commentable_id' => $meeting->id,
            'user_id' => $this->holder->id,
            'author_dutiable_id' => $loser->id,
            'created_at' => '2023-02-15 10:00:00',
        ]);
        $coveredLate = Comment::factory()->create([
            'commentable_type' => 'meeting',
            'commentable_id' => $meeting->id,
            'user_id' => $this->holder->id,
            'author_dutiable_id' => $loser->id,
            'created_at' => '2024-01-10 10:00:00',
        ]);
        $gapCloserToEarly = Comment::factory()->create([
            'commentable_type' => 'meeting',
            'commentable_id' => $meeting->id,
            'user_id' => $this->holder->id,
            'author_dutiable_id' => $loser->id,
            'created_at' => '2023-07-10 10:00:00',
        ]);
        $gapCloserToLate = Comment::factory()->create([
            'commentable_type' => 'meeting',
            'commentable_id' => $meeting->id,
            'user_id' => $this->holder->id,
            'author_dutiable_id' => $loser->id,
            'created_at' => '2023-08-25 10:00:00',
        ]);

        CollapseOverlappingDutiables::repointComments($loser, collect([$this->earlier, $this->later]));
        $loser->delete();

        expect($coveredEarly->fresh()->author_dutiable_id)->toBe($this->earlier->id)
            ->and($coveredLate->fresh()->author_dutiable_id)->toBe($this->later->id)
            ->and($gapCloserToEarly->fresh()->author_dutiable_id)->toBe($this->earlier->id)
            ->and($gapCloserToLate->fresh()->author_dutiable_id)->toBe($this->later->id);
    });

    test('two different holders cannot be merged', function (): void {
        $someoneElse = Dutiable::factory()->create([
            'duty_id' => $this->duty->id,
            'dutiable_id' => makeUser($this->tenant)->id,
            'start_date' => '2023-09-01',
        ]);

        asUserWithInertia($this->manager)->post(route('dutiables.timeline.merge'), [
            'row_ids' => [$this->earlier->id, $someoneElse->id],
        ])->assertSessionHasErrors('row_ids');

        expect(Dutiable::query()->whereKey($someoneElse->id)->exists())->toBeTrue();
    });

    /** A derived row's dates are its source's; folding one would strand that sync. */
    test('a derived row cannot be merged', function (): void {
        $derived = Dutiable::factory()->create([
            'duty_id' => $this->duty->id,
            'dutiable_id' => $this->holder->id,
            'via_dutiable_id' => $this->row->id,
            'start_date' => '2023-09-01',
        ]);

        asUserWithInertia($this->manager)->post(route('dutiables.timeline.merge'), [
            'row_ids' => [$this->earlier->id, $derived->id],
        ])->assertSessionHasErrors('row_ids');
    });

    test('a single row is not a merge', function (): void {
        asUserWithInertia($this->manager)->post(route('dutiables.timeline.merge'), [
            'row_ids' => [$this->earlier->id],
        ])->assertSessionHasErrors('row_ids');
    });

    // Direct request, not `asUserWithInertia`: an Inertia one answers a refusal with a
    // 302 and an error flash, which is the contract but not what is asserted here.
    test('a user who may not manage the rows is refused', function (): void {
        asUser(makeUser($this->tenant))->post(route('dutiables.timeline.merge'), [
            'row_ids' => [$this->earlier->id, $this->later->id],
        ])->assertForbidden();

        expect(Dutiable::query()->whereKey($this->later->id)->exists())->toBeTrue();
    });

    test('each removed row fires its own DutiableChanged event', function (): void {
        $this->row->delete();
        $third = Dutiable::factory()->for($this->duty)->create([
            'dutiable_id' => $this->holder->id,
            'start_date' => '2025-07-01',
            'end_date' => null,
        ]);
        Event::fake([DutiableChanged::class]);

        asUserWithInertia($this->manager)->post(route('dutiables.timeline.merge'), [
            'row_ids' => [$this->earlier->id, $this->later->id, $third->id],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $deleted = Event::dispatched(DutiableChanged::class)
            ->map(fn (array $arguments) => $arguments[0])
            ->filter(fn (DutiableChanged $event) => $event->wasDeleted)
            ->pluck('dutiableRowId')->all();
        expect($deleted)->toEqualCanonicalizing([$this->later->id, $third->id]);
    });
});

test('merging sources preserves linked seat ids and their independent details', function (): void {
    Event::fake([DutiableChanged::class]);
    $target = Duty::factory()->create(['institution_id' => $this->duty->institution_id]);
    $this->duty->exOfficioTargetDuties()->attach($target);
    $later = Dutiable::factory()->create([
        'duty_id' => $this->duty->id, 'dutiable_id' => $this->holder->id,
        'start_date' => '2025-06-01', 'end_date' => null,
    ]);
    $seat = $later->derivedDutiables()->sole();
    $seat->update(['additional_email' => 'seat@example.test']);
    asUserWithInertia($this->manager)->post(route('dutiables.timeline.merge'), [
        'row_ids' => [$this->row->id, $later->id],
    ])->assertSessionHasNoErrors();
    expect($seat->fresh())->not->toBeNull()
        ->and($seat->fresh()->via_dutiable_id)->toBe($this->row->id)
        ->and($seat->fresh()->start_date->toDateString())->toBe('2024-05-18')
        ->and($seat->fresh()->end_date)->toBeNull()
        ->and($seat->fresh()->additional_email)->toBe('seat@example.test');
});

test('review requires an acknowledgement and refuses an unrelated source', function (): void {
    asUserWithInertia($this->manager)->post(route('dutiables.reviewExOfficio', $this->row), [
        'decision' => 'manual',
    ])->assertSessionHasErrors('acknowledge');
    asUser($this->manager)->postJson(route('dutiables.reviewExOfficio', $this->row), [
        'decision' => 'convert', 'source_id' => $this->row->id, 'acknowledge' => true,
    ])->assertUnprocessable();
    expect($this->row->fresh()->via_dutiable_id)->toBeNull();
});

test('review can confirm a legacy assignment as independent', function (): void {
    $this->row->update(['assignment_origin' => 'unknown']);
    asUserWithInertia($this->manager)->post(route('dutiables.reviewExOfficio', $this->row), [
        'decision' => 'manual', 'acknowledge' => true,
    ])->assertSessionHasNoErrors();
    expect($this->row->fresh()->assignment_origin)->toBe('manual')
        ->and($this->row->fresh()->start_date->toDateString())->toBe('2024-05-18');
});

test('merge preview is read only and a changed source invalidates its fingerprint', function (): void {
    $later = Dutiable::factory()->create([
        'duty_id' => $this->duty->id, 'dutiable_id' => $this->holder->id,
        'start_date' => '2025-06-01', 'end_date' => null,
    ]);
    $ids = [$this->row->id, $later->id];
    $preview = asUser($this->manager)->postJson(route('dutiables.timeline.mergePreview'), ['row_ids' => $ids])
        ->assertOk()->json('data');
    expect($this->row->fresh()->end_date->toDateString())->toBe('2025-05-17');
    $later->update(['start_date' => '2025-07-01']);
    asUser($this->manager)->postJson(route('dutiables.timeline.merge'), [
        'row_ids' => $ids, 'fingerprint' => $preview['fingerprint'],
    ])->assertConflict();
    expect($later->fresh())->not->toBeNull();
});

test('explicit conversion follows an authorized source and preserves independent details', function (): void {
    Event::fake([DutiableChanged::class]);
    $sourceDuty = Duty::factory()->create(['institution_id' => $this->duty->institution_id]);
    $sourceDuty->exOfficioTargetDuties()->attach($this->duty);
    $source = Dutiable::factory()->create([
        'duty_id' => $sourceDuty->id, 'dutiable_id' => $this->holder->id,
        'start_date' => '2024-06-01', 'end_date' => '2025-06-01',
    ]);
    $this->row->update(['assignment_origin' => 'unknown']);
    $this->duty->assignableTenants()->attach($this->tenant->id);
    $timeline = BuildDutiableTimeline::execute('duty', $this->duty->id, $this->manager);
    $timelineRow = collect($timeline['rows'])->firstWhere('id', $this->row->id);
    expect(array_column($timelineRow['review_sources'], 'id'))->toContain($source->id);
    $email = $this->row->additional_email;
    asUserWithInertia($this->manager)->post(route('dutiables.reviewExOfficio', $this->row), [
        'decision' => 'convert', 'source_id' => $source->id, 'acknowledge' => true,
    ])->assertSessionHasNoErrors();
    expect($this->row->fresh()->via_dutiable_id)->toBe($source->id)
        ->and($this->row->fresh()->start_date->toDateString())->toBe('2024-06-01')
        ->and($this->row->fresh()->assignment_origin)->toBe('ex_officio')
        ->and($this->row->fresh()->additional_email)->toBe($email)
        ->and($this->row->fresh()->tenant_id)->toBe($this->tenant->id);
});

describe('linking one row to a source', function (): void {
    beforeEach(function (): void {
        Event::fake([DutiableChanged::class]);
        $this->sourceDuty = Duty::factory()->create(['institution_id' => $this->duty->institution_id]);
        $this->sourceDuty->exOfficioTargetDuties()->attach($this->duty);
        $this->linkSource = Dutiable::factory()->create([
            'duty_id' => $this->sourceDuty->id, 'dutiable_id' => $this->holder->id,
            'start_date' => '2024-06-01', 'end_date' => '2025-06-01',
        ]);
    });

    test('a row confirmed as independent can still be linked, as the editor offers', function (): void {
        $this->row->update(['assignment_origin' => 'manual']);
        $timeline = BuildDutiableTimeline::execute('duty', $this->duty->id, $this->manager);

        expect(collect($timeline['rows'])->firstWhere('id', $this->row->id)['review_sources'])->toHaveCount(1);

        asUserWithInertia($this->manager)->post(route('dutiables.reviewExOfficio', $this->row), [
            'decision' => 'convert', 'source_id' => $this->linkSource->id, 'acknowledge' => true,
        ])->assertSessionHasNoErrors();

        expect($this->row->fresh()->via_dutiable_id)->toBe($this->linkSource->id)
            ->and($this->row->fresh()->assignment_origin)->toBe('ex_officio');
    });

    test('a row that grants seats of its own is neither offered nor linked, so no chain forms', function (): void {
        $this->row->update(['assignment_origin' => 'unknown']);
        $downstream = Duty::factory()->create(['institution_id' => $this->duty->institution_id]);
        Dutiable::factory()->create([
            'duty_id' => $downstream->id, 'dutiable_id' => $this->holder->id, 'via_dutiable_id' => $this->row->id,
            'start_date' => '2024-06-01', 'end_date' => '2025-06-01',
        ]);
        $timeline = BuildDutiableTimeline::execute('duty', $this->duty->id, $this->manager);

        expect(collect($timeline['rows'])->firstWhere('id', $this->row->id)['review_sources'])->toBeEmpty();

        asUser($this->manager)->postJson(route('dutiables.reviewExOfficio', $this->row), [
            'decision' => 'convert', 'source_id' => $this->linkSource->id, 'acknowledge' => true,
        ])->assertUnprocessable();

        expect($this->row->fresh()->via_dutiable_id)->toBeNull();
    });
});

describe('detaching an orphaned ex officio seat', function (): void {
    beforeEach(function (): void {
        Event::fake([DutiableChanged::class]);
        $this->sourceDuty = Duty::factory()->create(['institution_id' => $this->duty->institution_id]);
        $this->sourceDuty->exOfficioTargetDuties()->attach($this->duty);
        $this->linkSource = Dutiable::factory()->create([
            'duty_id' => $this->sourceDuty->id, 'dutiable_id' => $this->holder->id,
            'start_date' => '2024-06-01', 'end_date' => '2025-06-01',
        ]);
        $this->row->update(['via_dutiable_id' => $this->linkSource->id, 'assignment_origin' => 'ex_officio']);
    });

    test('detach preserves dates, logs its source and makes the row editable', function (): void {
        $this->sourceDuty->exOfficioTargetDuties()->detach($this->duty);

        asUserWithInertia($this->manager)->post(route('dutiables.reviewExOfficio', $this->row), [
            'decision' => 'detach', 'source_id' => null, 'acknowledge' => true,
        ])->assertRedirect()->assertSessionHasNoErrors();

        expect($this->row->fresh()->via_dutiable_id)->toBeNull()
            ->and($this->row->fresh()->assignment_origin)->toBe('manual')
            ->and($this->row->fresh()->start_date->toDateString())->toBe('2024-05-18')
            ->and($this->row->fresh()->end_date->toDateString())->toBe('2025-05-17');
        $activity = Activity::forSubject($this->row)->where('event', 'ex_officio_reviewed')->sole();
        expect($activity->properties->get('detached_from'))->toBe($this->linkSource->id)
            ->and($activity->properties->get('decision'))->toBe('detach');
        Event::assertDispatched(DutiableChanged::class, fn (DutiableChanged $event) => $event->dutiableRowId === $this->row->id && $event->viaDutiableId === null);
        $timeline = BuildDutiableTimeline::execute('duty', $this->duty->id, $this->manager);
        $timelineRow = collect($timeline['rows'])->firstWhere('id', $this->row->id);
        expect($timelineRow['editable'])->toBeTrue()
            ->and($timelineRow['detachable'])->toBeFalse();
    });

    test('detach is 422 and changes nothing while the rule exists', function (): void {
        $before = $this->row->fresh()->getRawOriginal();

        asUser($this->manager)->postJson(route('dutiables.reviewExOfficio', $this->row), [
            'decision' => 'detach', 'acknowledge' => true,
        ])->assertUnprocessable();

        expect($this->row->fresh()->getRawOriginal())->toBe($before)
            ->and(Activity::forSubject($this->row)->where('event', 'ex_officio_reviewed')->exists())->toBeFalse();
    });

    test('detach is 403 for an actor who cannot manage the seat', function (): void {
        $this->sourceDuty->exOfficioTargetDuties()->detach($this->duty);
        $before = $this->row->fresh()->getRawOriginal();

        asUser($this->holder)->postJson(route('dutiables.reviewExOfficio', $this->row), [
            'decision' => 'detach', 'acknowledge' => true,
        ])->assertForbidden();

        expect($this->row->fresh()->getRawOriginal())->toBe($before);
    });

    test('manual and convert remain 422 for a derived row even without its rule', function (string $decision): void {
        $this->sourceDuty->exOfficioTargetDuties()->detach($this->duty);
        $before = $this->row->fresh()->getRawOriginal();

        asUser($this->manager)->postJson(route('dutiables.reviewExOfficio', $this->row), [
            'decision' => $decision, 'source_id' => $this->linkSource->id, 'acknowledge' => true,
        ])->assertUnprocessable();

        expect($this->row->fresh()->getRawOriginal())->toBe($before);
    })->with(['manual', 'convert']);

    test('a detached row keeps its own seats and they mirror subsequent changes', function (): void {
        $this->sourceDuty->exOfficioTargetDuties()->detach($this->duty);
        $downstream = Duty::factory()->create(['institution_id' => $this->duty->institution_id]);
        $this->duty->exOfficioTargetDuties()->attach($downstream);
        $seat = Dutiable::factory()->create([
            'duty_id' => $downstream->id, 'dutiable_id' => $this->holder->id,
            'via_dutiable_id' => $this->row->id, 'assignment_origin' => 'ex_officio',
            'start_date' => '2024-06-01', 'end_date' => '2025-06-01',
        ]);

        asUserWithInertia($this->manager)->post(route('dutiables.reviewExOfficio', $this->row), [
            'decision' => 'detach', 'acknowledge' => true,
        ])->assertRedirect()->assertSessionHasNoErrors();

        expect($seat->fresh()->via_dutiable_id)->toBe($this->row->id)
            ->and($seat->fresh()->start_date->toDateString())->toBe('2024-05-18')
            ->and($seat->fresh()->end_date->toDateString())->toBe('2025-05-17');

        asUserWithInertia($this->manager)->post(route('dutiables.timeline.apply'), applyTimeline([[
            'type' => 'set_dates', 'row_ids' => [$this->row->id],
            'start_date' => '2024-07-01', 'end_date' => '2025-07-01',
        ]]))->assertSessionHasNoErrors();

        expect($seat->fresh()->via_dutiable_id)->toBe($this->row->id)
            ->and($seat->fresh()->start_date->toDateString())->toBe('2024-07-01')
            ->and($seat->fresh()->end_date->toDateString())->toBe('2025-07-01');
    });

    test('the timeline offers detach only for orphaned manageable seats', function (): void {
        $timeline = BuildDutiableTimeline::execute('duty', $this->duty->id, $this->manager);
        expect(collect($timeline['rows'])->firstWhere('id', $this->row->id)['detachable'])->toBeFalse();

        $this->sourceDuty->exOfficioTargetDuties()->detach($this->duty);

        $timeline = BuildDutiableTimeline::execute('duty', $this->duty->id, $this->manager);
        expect(collect($timeline['rows'])->firstWhere('id', $this->row->id)['detachable'])->toBeTrue();
        $timeline = BuildDutiableTimeline::execute('duty', $this->duty->id, $this->holder);
        expect(collect($timeline['rows'])->firstWhere('id', $this->row->id)['detachable'])->toBeFalse();

        $this->row->forceFill(['ended_by_institution_deactivation' => true])->save();

        $timeline = BuildDutiableTimeline::execute('duty', $this->duty->id, $this->manager);
        expect(collect($timeline['rows'])->firstWhere('id', $this->row->id)['detachable'])->toBeFalse();
    });

    test('detach is 422 for an institution-closed seat even without its rule', function (): void {
        $this->sourceDuty->exOfficioTargetDuties()->detach($this->duty);
        $this->row->forceFill(['ended_by_institution_deactivation' => true])->save();
        $before = $this->row->fresh()->getRawOriginal();

        asUser($this->manager)->postJson(route('dutiables.reviewExOfficio', $this->row), [
            'decision' => 'detach', 'acknowledge' => true,
        ])->assertUnprocessable();

        expect($this->row->fresh()->getRawOriginal())->toBe($before);
    });

    test('a source duty that no longer resolves makes its seat detachable', function (): void {
        $this->sourceDuty->delete();
        $timeline = BuildDutiableTimeline::execute('duty', $this->duty->id, $this->manager);
        expect(collect($timeline['rows'])->firstWhere('id', $this->row->id)['detachable'])->toBeTrue();

        asUserWithInertia($this->manager)->post(route('dutiables.reviewExOfficio', $this->row), [
            'decision' => 'detach', 'acknowledge' => true,
        ])->assertRedirect()->assertSessionHasNoErrors();

        expect($this->row->fresh()->via_dutiable_id)->toBeNull()
            ->and($this->row->fresh()->assignment_origin)->toBe('manual');
    });
});
