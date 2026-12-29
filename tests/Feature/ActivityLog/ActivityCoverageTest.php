<?php

use App\Enums\MeetingType;
use App\Models\Activity;
use App\Models\Cadence;
use App\Models\Calendar;
use App\Models\Duty;
use App\Models\DutyType;
use App\Models\Form;
use App\Models\Goal;
use App\Models\Institution;
use App\Models\InstitutionType;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\Pivots\Dutiable;
use App\Models\Pivots\ReservationResource;
use App\Models\Problem;
use App\Models\ProblemCategory;
use App\Models\Registration;
use App\Models\Reservation;
use App\Models\Resource;
use App\Models\Role;
use App\Models\Step;
use App\Models\SupportRequest;
use App\Models\Tag;
use App\Models\Tenant;
use App\Models\User;
use App\Settings\DocumentDiscoverySettings;
use App\Settings\SeasonSettings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    [$this->tenant, $this->otherTenant] = Tenant::query()->take(2)->get();
    $this->admin = makeAdminUser($this->tenant);
    $this->institution = Institution::factory()->for($this->tenant)->create();
    $this->duty = Duty::factory()->for($this->institution)->create(['contacts_grouping' => 'none']);

    $this->relationEntries = fn (Model $owner, string $relation) => Activity::query()
        ->where('subject_type', $owner->getMorphClass())->where('subject_id', $owner->getKey())
        ->where('event', 'relation_updated')->get()
        ->filter(fn (Activity $entry): bool => $entry->properties->get('relation') === $relation)->values();

    $this->expectRelationEntry = function (Model $owner, string $relation, array $attached = [], array $detached = []): void {
        $entry = ($this->relationEntries)($owner, $relation)->sole();

        expect(collect($entry->properties->get('attached'))->pluck('label')->all())->toEqualCanonicalizing($attached)
            ->and(collect($entry->properties->get('detached'))->pluck('label')->all())->toEqualCanonicalizing($detached)
            ->and($entry->causer_id)->toBe($this->admin->id);
    };
});

describe('records', function (): void {
    test('new dates of a term are logged under its duty and institution', function (): void {
        $member = User::factory()->create();
        $term = Dutiable::factory()->for($this->duty)->create([
            'dutiable_id' => $member->id, 'dutiable_type' => $member->getMorphClass(),
            'start_date' => today()->subYear(), 'end_date' => null,
        ]);

        asUser($this->admin)->patch(route('dutiables.update', $term), [
            'end_date' => today()->addMonth()->toDateString(),
            'additional_email' => 'asmeninis@example.com',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $entry = Activity::query()->where('subject_type', $term->getMorphClass())->sole();

        expect(array_keys($entry->attribute_changes['attributes']))->toBe(['end_date'])
            ->and($entry->causer_id)->toBe($this->admin->id)
            ->and($entry->root_subject_id)->toBe($this->institution->id);
    });

    test('a cadence start change is logged under its institution', function (): void {
        $cadence = Cadence::factory()->forYear(2025)->create();
        $start = $this->institution->cadenceStarts()->create(['cadence_id' => $cadence->id, 'date' => '2025-05-01']);
        $this->actingAs($this->admin);

        $start->update(['date' => '2025-05-02']);

        $entry = Activity::query()->where('subject_type', $start->getMorphClass())->where('event', 'updated')->sole();
        expect($entry->root_subject_id)->toBe($this->institution->id)
            ->and($entry->attribute_changes['attributes'])->toHaveKey('date');
    });

    test('a changed reservation item is logged under its reservation, without its state', function (): void {
        $reservation = Reservation::factory()->create();
        $reservation->resources()->attach(Resource::factory()->for($this->tenant)->create(), [
            'quantity' => 1, 'start_time' => now()->addDay(), 'end_time' => now()->addDays(2),
        ]);
        $item = ReservationResource::query()->where('reservation_id', $reservation->id)->sole();
        $this->actingAs($this->admin);

        $item->update(['quantity' => $item->quantity + 1, 'state' => 'reserved']);

        $entry = Activity::query()->where('subject_type', $item->getMorphClass())->sole();
        expect(array_keys($entry->attribute_changes['attributes']))->toBe(['quantity'])
            ->and($entry->root_subject_id)->toBe($item->reservation_id);
    });

    test('a translated name is logged in both languages', function (): void {
        $tag = Tag::factory()->create(['name' => ['lt' => 'Sena', 'en' => 'Old']]);

        asUser($this->admin)->patch(route('tags.update', $tag), ['name' => ['lt' => 'Nauja', 'en' => 'New'], 'alias' => $tag->alias])
            ->assertSessionHasNoErrors();

        $entry = Activity::query()->where('subject_type', $tag->getMorphClass())->where('event', 'updated')->sole();
        expect(json_encode($entry->attribute_changes))->toContain('Sena', 'Old', 'Nauja', 'New');
    });
});

describe('links between records', function (): void {
    test('secretaries are logged with their cadence', function (): void {
        $cadence = Cadence::factory()->forYear(2025)->create();
        $secretary = User::factory()->create(['name' => 'Vardė Pavardė']);

        asUser($this->admin)->put(route('institutions.secretaries.update', $this->institution), [
            'cadence_id' => $cadence->id, 'user_ids' => [$secretary->id],
        ])->assertRedirect()->assertSessionHasNoErrors();

        ($this->expectRelationEntry)($this->institution, 'secretaries', ["Vardė Pavardė ({$cadence->label})"]);
    });

    test('unit quotas and former names of a duty are logged', function (): void {
        $payload = fn (int $quota, array $formerNames): array => [
            'name' => $this->duty->getTranslations('name'),
            'institution_id' => $this->institution->id,
            'contacts_grouping' => 'none',
            'assignable_tenants' => [['tenant_id' => $this->otherTenant->id, 'quota' => $quota]],
            'former_names' => $formerNames,
        ];
        $this->duty->assignableTenants()->attach($this->otherTenant->id, ['quota' => 1]);

        asUser($this->admin)->patch(route('duties.update', $this->duty), $payload(3, [
            ['name' => ['lt' => 'Senasis vardas'], 'used_until' => '2024-06-30'],
        ]))->assertRedirect()->assertSessionHasNoErrors();

        ($this->expectRelationEntry)($this->duty, 'assignableTenants', ["{$this->otherTenant->shortname} (3)"], ["{$this->otherTenant->shortname} (1)"]);
        ($this->expectRelationEntry)($this->duty, 'formerNames', ['Senasis vardas (2024-06-30)']);
    });

    test('a predecessor is logged with the date it took effect', function (): void {
        $predecessor = Duty::factory()->for($this->institution)->create(['name' => ['lt' => 'Pirmtakė', 'en' => 'Predecessor']]);

        asUser($this->admin)->post(route('duties.predecessors.store', $this->duty), [
            'predecessor_id' => $predecessor->id, 'effective_on' => '2024-07-01',
        ])->assertRedirect()->assertSessionHasNoErrors();

        ($this->expectRelationEntry)($this->duty, 'predecessors', ['Pirmtakė (2024-07-01)']);
    });

    test('a type set on many records at once is logged on each of them', function (): void {
        $kept = Institution::factory()->for($this->tenant)->create();
        $removed = Institution::factory()->for($this->tenant)->create();
        $type = InstitutionType::factory()->create();
        $type->institutions()->attach([$kept->id, $removed->id]);
        $dutyType = DutyType::factory()->create();

        asUser($this->admin)->put(route('institutionTypes.models.sync', $type), ['models' => [$kept->id, $this->institution->id]])->assertRedirect();
        asUser($this->admin)->put(route('dutyTypes.models.sync', $dutyType), ['models' => [$this->duty->id]])->assertRedirect();

        ($this->expectRelationEntry)($this->institution, 'types', [$type->title]);
        ($this->expectRelationEntry)($removed, 'types', detached: [$type->title]);
        ($this->expectRelationEntry)($this->duty, 'types', [$dutyType->title]);
        expect(($this->relationEntries)($kept, 'types'))->toBeEmpty();
    });

    test('categories and institutions of a problem are logged', function (): void {
        $problem = Problem::factory()->for($this->tenant)->create();
        $category = ProblemCategory::factory()->create();

        asUser($this->admin)->patch(route('problems.update', $problem), [
            'title' => ['lt' => 'Problema', 'en' => 'Problem'],
            'description' => ['lt' => 'Aprašymas', 'en' => 'Description'],
            'tenant_id' => $this->tenant->id,
            'occurred_at' => now()->subDay()->toDateString(),
            'status' => 'open',
            'categories' => [$category->id],
            'institutions' => [$this->institution->id],
        ])->assertRedirect()->assertSessionHasNoErrors();

        ($this->expectRelationEntry)($problem, 'categories', [$category->name]);
        ($this->expectRelationEntry)($problem, 'institutions', [$this->institution->name]);
    });

    test('a problem linked to and unlinked from a goal is logged on the goal', function (): void {
        $this->tenant->update(['goals_enabled' => true]);
        $goal = Goal::factory()->for($this->tenant)->create();
        $problem = Problem::factory()->for($this->tenant)->create();

        asUser($this->admin)->post(route('goals.problems.link', $goal), ['problem_id' => $problem->id])->assertRedirect();
        ($this->expectRelationEntry)($goal, 'problems', [$problem->title]);
    });

    test('a problem unlinked from an agenda item is logged on the item', function (): void {
        $meeting = Meeting::create(['title' => 'Posėdis', 'start_time' => now()->subDay(), 'type' => MeetingType::InPerson]);
        $meeting->institutions()->attach($this->institution->id);
        $item = AgendaItem::create(['meeting_id' => $meeting->id, 'title' => 'Bendrabučiai', 'order' => 1]);
        $problem = Problem::factory()->for($this->tenant)->create();
        $item->problems()->attach($problem->id);

        asUser($this->admin)->delete(route('agendaItems.problems.destroy', [$item, $problem]))->assertRedirect();

        ($this->expectRelationEntry)($item, 'problems', detached: [$problem->title]);
    });

    test('people involved in a support request and its roles are logged', function (): void {
        $request = SupportRequest::factory()->create();
        $person = makeUser($this->tenant);
        $role = Role::query()->firstOrFail();
        $this->actingAs($this->admin);

        asUser($this->admin)->put(route('supportRequests.involvedUsers.sync', $request), ['involved_users' => [$person->id]])->assertRedirect();
        $request->syncAudited('roles', [$role->id]);

        ($this->expectRelationEntry)($request, 'involvedUsers', [$person->name]);
        ($this->expectRelationEntry)($request, 'roles', [$role->name]);
    });

    test('performers of a step and tags of an event are logged by name', function (): void {
        $step = Step::factory()->create();
        $event = Calendar::factory()->for($this->tenant)->create();
        $tag = Tag::factory()->create();
        $this->actingAs($this->admin);

        $step->syncAudited('performers', [$this->admin->id]);
        $event->syncAudited('tags', [$tag->id]);

        ($this->expectRelationEntry)($step, 'performers', [$this->admin->name]);
        ($this->expectRelationEntry)($event, 'tags', [$tag->name]);
    });
});

test('a deleted registration is logged on its form without who it was from', function (): void {
    $form = Form::factory()->for($this->tenant)->create();
    $registration = Registration::factory()->for($form)->create(['created_at' => '2026-10-05 14:30:00']);

    asUser($this->admin)->delete(route('forms.registrations.destroy', [$form, $registration]))->assertRedirect();

    ($this->expectRelationEntry)($form, 'registrations', detached: ['2026-10-05 14:30']);
    expect(($this->relationEntries)($form, 'registrations')->sole()->properties->get('detached'))
        ->toBe([['id' => (string) $registration->id, 'label' => '2026-10-05 14:30']]);
});

describe('settings', function (): void {
    test('a person changing a setting is logged with the old and new value of that setting only', function (): void {
        $this->actingAs($this->admin);
        $settings = app(SeasonSettings::class);
        $previous = $settings->ends_on;

        $settings->ends_on = '01-10';
        $settings->save();

        $entry = Activity::query()->where('event', 'settings_updated')->sole();
        expect($entry->causer_id)->toBe($this->admin->id)
            ->and($entry->properties->all())->toBe(['group' => 'season', 'attributes' => ['ends_on' => '01-10'], 'old' => ['ends_on' => $previous]]);
    });

    test('a save by a job, an unchanged save and the scan checkpoint are not logged', function (): void {
        $settings = app(SeasonSettings::class);
        $settings->ends_on = '01-10';
        $settings->save();

        $this->actingAs($this->admin);
        $settings->save();
        $checkpoint = app(DocumentDiscoverySettings::class);
        $checkpoint->delta_link = 'https://graph.example.com/delta?token=secret';
        $checkpoint->save();

        expect(Activity::query()->where('event', 'settings_updated')->exists())->toBeFalse();
    });
});

test('the log keeps two years', function (): void {
    activity()->log('kept');
    activity()->log('pruned');
    Activity::query()->where('description', 'kept')->update(['created_at' => now()->subDays(729)]);
    Activity::query()->where('description', 'pruned')->update(['created_at' => now()->subDays(731)]);

    $this->artisan('activitylog:clean', ['--force' => true])->assertSuccessful();

    expect(Activity::query()->whereIn('description', ['kept', 'pruned'])->pluck('description')->all())->toBe(['kept']);
});
