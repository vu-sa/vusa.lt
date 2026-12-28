<?php

use App\Models\Calendar;
use App\Models\Duty;
use App\Models\DutyType;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\Page;
use App\Models\Pivots\Dutiable;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Services\ModelAuthorizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Spatie\Permission\PermissionRegistrar;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->admin = makeAdminUser($this->tenant);
});

/** An admin of one padalinys who may delete, and so restore, its institutions, duties and people. */
function restoringActor(Tenant $tenant): User
{
    $role = Role::create(['name' => 'Restoring actor', 'guard_name' => 'web']);
    $role->syncPermissions(['institutions.delete.padalinys', 'duties.delete.padalinys', 'users.delete.padalinys']);
    $user = makeUser($tenant);
    $user->duties()->first()->assignRole($role);
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    cache()->flush();

    return $user;
}

/** @return array{Institution, Duty, User} all in the trash, the person's term still running */
function trashedInstitutionWithPerson(Tenant $tenant): array
{
    $institution = Institution::factory()->for($tenant)->create();
    $duty = Duty::factory()->for($institution)->create();
    $person = User::factory()->create();
    Dutiable::factory()->forDuty($duty)->create(['dutiable_id' => $person->id, 'start_date' => today()->subMonth(), 'end_date' => null]);
    $person->delete();
    $duty->delete();
    $institution->delete();

    return [$institution, $duty, $person];
}

function relatedTo(User $actor, string $collection, Model $record): TestResponse
{
    return asUser($actor)->getJson(route('api.v1.admin.trash.related', ['collection' => $collection, 'ids' => [$record->getKey()]]));
}

/** @param  array<string, Model>  $related */
function restoreTogether(User $actor, string $collection, Model $record, array $related): TestResponse
{
    return asUser($actor)->patch(route('trash.bulkRestore', $collection), [
        'ids' => [$record->getKey()],
        'related' => collect($related)->map(fn (Model $model, string $of): array => ['collection' => $of, 'id' => (string) $model->getKey()])->values()->all(),
    ]);
}

test('an institution offers its deleted duties, ticked, and their people, unticked', function (): void {
    [$institution, $duty, $person] = trashedInstitutionWithPerson($this->tenant);
    Duty::factory()->for($institution)->create();

    relatedTo($this->admin, 'institutions', $institution)->assertOk()
        ->assertJsonCount(1, 'data.items')
        ->assertJsonPath('data.items.0.id', $duty->id)
        ->assertJsonPath('data.items.0.ticked', true)
        ->assertJsonPath('data.items.0.children.0.id', $person->id)
        ->assertJsonPath('data.items.0.children.0.ticked', false)
        ->assertJsonPath('data.items.0.children.0.gives_access', true)
        ->assertJsonPath('data.omitted', 0);
});

test('an institution, its duty and the person come back in one request', function (): void {
    [$institution, $duty, $person] = trashedInstitutionWithPerson($this->tenant);

    restoreTogether($this->admin, 'institutions', $institution, ['users' => $person, 'duties' => $duty])
        ->assertSessionHas('success', __('trash.bulk_restored', ['count' => 3]))
        ->assertSessionHas('toast_action', ['url' => route('institutions.show', $institution, absolute: false)]);

    foreach ([$institution, $duty, $person] as $record) {
        $this->assertNotSoftDeleted($record);
    }
});

test('what is not chosen stays in the trash', function (): void {
    [$institution, $duty, $person] = trashedInstitutionWithPerson($this->tenant);

    restoreTogether($this->admin, 'institutions', $institution, ['duties' => $duty])->assertSessionHas('success');

    $this->assertNotSoftDeleted($duty);
    $this->assertSoftDeleted($person);
});

test('a padalinys admin restores an institution with its duties and people', function (): void {
    [$institution, $duty, $person] = trashedInstitutionWithPerson($this->tenant);
    $actor = restoringActor($this->tenant);

    relatedTo($actor, 'institutions', $institution)->assertOk()->assertJsonPath('data.items.0.children.0.id', $person->id);
    restoreTogether($actor, 'institutions', $institution, ['duties' => $duty, 'users' => $person])
        ->assertSessionHas('success', __('trash.bulk_restored', ['count' => 3]));

    $this->assertNotSoftDeleted($person);
});

test('a person who also served another padalinys is neither listed nor restored', function (): void {
    [$institution, $duty, $person] = trashedInstitutionWithPerson($this->tenant);
    $elsewhere = Duty::factory()->for(Institution::factory()->for(Tenant::factory()))->create();
    Dutiable::factory()->forDuty($elsewhere)->create(['dutiable_id' => $person->id, 'start_date' => today()->subYear(), 'end_date' => today()->subMonth()]);
    $elsewhere->delete();
    $actor = restoringActor($this->tenant);

    relatedTo($actor, 'institutions', $institution)->assertOk()->assertJsonPath('data.items.0.children', []);
    restoreTogether($actor, 'institutions', $institution, ['duties' => $duty, 'users' => $person])
        ->assertSessionHasErrors(['related' => __('trash.selection_changed')]);

    $this->assertSoftDeleted($institution);
    $this->assertSoftDeleted($person);
});

test('the related records of an institution out of reach are refused', function (): void {
    [$institution] = trashedInstitutionWithPerson(Tenant::factory()->create());

    relatedTo(restoringActor($this->tenant), 'institutions', $institution)->assertForbidden();
});

test('a record that does not belong to the restored one is refused', function (): void {
    [$institution] = trashedInstitutionWithPerson($this->tenant);
    $unrelated = tap(Duty::factory()->create())->delete();

    restoreTogether($this->admin, 'institutions', $institution, ['duties' => $unrelated])->assertSessionHasErrors('related');

    $this->assertSoftDeleted($institution);
    $this->assertSoftDeleted($unrelated);
});

test('a person cannot be chosen without the duty they are offered under', function (): void {
    [$institution, , $person] = trashedInstitutionWithPerson($this->tenant);

    restoreTogether($this->admin, 'institutions', $institution, ['users' => $person])->assertSessionHasErrors('related');
});

test('a duty comes back only together with its deleted institution', function (): void {
    [$institution, $duty] = trashedInstitutionWithPerson($this->tenant);

    relatedTo($this->admin, 'duties', $duty)
        ->assertJsonPath('data.items.0.id', $institution->id)
        ->assertJsonPath('data.items.0.required', true);
    restoreTogether($this->admin, 'duties', $duty, [])->assertSessionHasErrors('related');
    $this->assertSoftDeleted($duty);

    restoreTogether($this->admin, 'duties', $duty, ['institutions' => $institution])->assertSessionHas('success');
    $this->assertNotSoftDeleted($duty);
    $this->assertNotSoftDeleted($institution);
});

test('a person offers the deleted duties they held, each with its institution', function (): void {
    [$institution, $duty, $person] = trashedInstitutionWithPerson($this->tenant);

    relatedTo($this->admin, 'users', $person)
        ->assertJsonPath('data.items.0.id', $duty->id)
        ->assertJsonPath('data.items.0.ticked', false)
        ->assertJsonPath('data.items.0.children.0.id', $institution->id);
    restoreTogether($this->admin, 'users', $person, ['duties' => $duty])->assertSessionHasErrors('related');
    restoreTogether($this->admin, 'users', $person, ['duties' => $duty, 'institutions' => $institution])->assertSessionHas('success');

    $this->assertNotSoftDeleted($duty);
});

test('access returns with a running term only', function (?string $end, bool $hasAccess): void {
    $institution = Institution::factory()->for($this->tenant)->create();
    $duty = Duty::factory()->for($institution)->create();
    $role = Role::create(['name' => 'Restored access', 'guard_name' => 'web']);
    $role->syncPermissions(['news.read.padalinys']);
    $duty->assignRole($role);
    $person = User::factory()->create();
    Dutiable::factory()->forDuty($duty)->create(['dutiable_id' => $person->id, 'start_date' => today()->subYear(), 'end_date' => $end]);
    $person->delete();
    $duty->delete();
    $institution->delete();
    // Caches the lack of access, as a session open at the time would.
    expect(app(ModelAuthorizer::class)->allows($person, 'news.read.padalinys'))->toBeFalse();

    restoreTogether($this->admin, 'institutions', $institution, ['duties' => $duty, 'users' => $person])->assertSessionHas('success');

    app()->forgetInstance(ModelAuthorizer::class);
    expect(app(ModelAuthorizer::class)->allows($person->fresh(), 'news.read.padalinys'))->toBe($hasAccess);
})->with([
    'running' => [null, true],
    'ended' => [fn () => today()->subDay()->toDateString(), false],
]);

test('a meeting brings back its institution and calendar event', function (): void {
    $institution = Institution::factory()->for($this->tenant)->create();
    $meeting = Meeting::factory()->create();
    $meeting->institutions()->attach($institution);
    $event = Calendar::factory()->for($this->tenant)->create(['meeting_id' => $meeting->id]);
    $event->delete();
    $meeting->delete();
    $institution->delete();

    relatedTo($this->admin, 'meetings', $meeting)
        ->assertJsonPath('data.items.0.id', $institution->id)->assertJsonPath('data.items.0.required', true)
        ->assertJsonPath('data.items.1.id', (string) $event->id)->assertJsonPath('data.items.1.ticked', true);
    relatedTo($this->admin, 'calendar', $event)->assertJsonPath('data.items.0.id', $meeting->id)
        ->assertJsonPath('data.items.0.children.0.id', $institution->id);
    relatedTo($this->admin, 'institutions', $institution)->assertJsonPath('data.items.0.id', $meeting->id)
        ->assertJsonPath('data.items.0.ticked', false);

    restoreTogether($this->admin, 'meetings', $meeting, ['institutions' => $institution, 'calendar' => $event])->assertSessionHas('success');
    $this->assertNotSoftDeleted($event);
});

test('a duty and its deleted type offer each other', function (): void {
    $duty = Duty::factory()->for(Institution::factory()->for($this->tenant))->create();
    $type = DutyType::factory()->create();
    $duty->types()->attach($type);
    $duty->delete();
    $type->delete();

    relatedTo($this->admin, 'duties', $duty)->assertJsonPath('data.items.0.id', (string) $type->id)
        ->assertJsonPath('data.items.0.ticked', false)->assertJsonPath('data.items.0.gives_access', true);
    relatedTo($this->admin, 'dutyTypes', $type)->assertJsonPath('data.items.0.id', $duty->id);
});

describe('language versions', function (): void {
    beforeEach(function (): void {
        $this->lt = Page::factory()->for($this->tenant)->create(['lang' => 'lt']);
        $this->en = Page::factory()->for($this->tenant)->create(['lang' => 'en', 'other_lang_id' => $this->lt->id]);
        $this->lt->update(['other_lang_id' => $this->en->id]);
        // Only the version deleted first still remembers the pair.
        $this->lt->fresh()->delete();
        $this->en->fresh()->delete();
    });

    test('stay linked whichever is restored', function (string $first, string $second): void {
        relatedTo($this->admin, 'pages', $this->{$first})->assertJsonPath('data.items.0.id', (string) $this->{$second}->id)
            ->assertJsonPath('data.items.0.ticked', true);
        restoreTogether($this->admin, 'pages', $this->{$first}, ['pages' => $this->{$second}])->assertSessionHas('success');

        expect($this->lt->fresh()->other_lang_id)->toBe($this->en->id)
            ->and($this->en->fresh()->other_lang_id)->toBe($this->lt->id);
    })->with([['lt', 'en'], ['en', 'lt']]);

    test('stay linked when both are picked in the list', function (): void {
        asUser($this->admin)->patch(route('trash.bulkRestore', 'pages'), ['ids' => [$this->lt->id, $this->en->id]])->assertSessionHas('success');

        expect($this->lt->fresh()->other_lang_id)->toBe($this->en->id)
            ->and($this->en->fresh()->other_lang_id)->toBe($this->lt->id);
    });
});

test('deleting an institution takes its duties along', function (): void {
    $institution = Institution::factory()->for($this->tenant)->create();
    $duty = Duty::factory()->for($institution)->create();

    asUser($this->admin)->getJson(route('api.v1.admin.trash.history', ['collection' => 'institutions', 'id' => $institution->id]))
        ->assertJsonPath('data.duties_count', 1);
    asUser($this->admin)->delete(route('institutions.destroy', $institution))->assertSessionHas('info');

    $this->assertSoftDeleted($institution);
    $this->assertSoftDeleted($duty);
});

test('an institution with history keeps its duties', function (): void {
    $duty = Duty::factory()->for(Institution::factory()->for($this->tenant))->create();
    Dutiable::factory()->forDuty($duty)->create();

    asUser($this->admin)->delete(route('institutions.destroy', $duty->institution))->assertSessionHas('error');

    $this->assertNotSoftDeleted($duty);
    $this->assertNotSoftDeleted($duty->institution);
});

test('a deleted institution previews its duties and people, deleted ones marked, to whoever may restore it', function (): void {
    [$institution, $duty, $person] = trashedInstitutionWithPerson($this->tenant);

    asUser($this->admin)->getJson(route('api.v1.admin.institutions.preview', $institution))->assertOk()
        ->assertJsonPath('data.duties.0.id', $duty->id)
        ->assertJsonPath('data.duties.0.deleted_at', $duty->fresh()->deleted_at->toIso8601String())
        ->assertJsonPath('data.duties.0.holders.0', ['id' => $person->id, 'name' => $person->name, 'deleted' => true]);

    $reader = makeTenantUserWithPermissions(['institutions.read.padalinys', 'meetings.read.padalinys'], $this->tenant);
    $meeting = Meeting::factory()->create();
    $meeting->institutions()->attach(Institution::factory()->for($this->tenant)->create());
    asUser($reader)->getJson(route('api.v1.admin.meetings.preview', $meeting))->assertOk();
    $meeting->delete();

    asUser($reader)->getJson(route('api.v1.admin.institutions.preview', $institution))->assertForbidden();
    asUser($reader)->getJson(route('api.v1.admin.meetings.preview', $meeting))->assertForbidden();
    asUser($this->admin)->getJson(route('api.v1.admin.meetings.preview', $meeting))->assertOk();
});

test('an institution page lists its deleted duties only to whoever may restore them', function (): void {
    $institution = Institution::factory()->for($this->tenant)->create(['is_public' => true]);
    $duty = tap(Duty::factory()->for($institution)->create())->delete();

    asUser($this->admin)->get(route('institutions.show', $institution))
        ->assertInertia(fn (AssertableInertia $page) => $page->has('trashedDuties', 1)
            ->where('trashedDuties.0.id', $duty->id)->whereType('trashedDuties.0.deleted_at', 'string')->where('trashedDuties.0.holders', []));
    asUser(makeTenantUserWithPermissions(['institutions.read.padalinys'], $this->tenant))->get(route('institutions.show', $institution))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('trashedDuties', []));
});
