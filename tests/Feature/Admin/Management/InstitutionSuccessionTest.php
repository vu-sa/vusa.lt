<?php

use App\Models\Institution;
use App\Models\Pivots\InstitutionSuccession;
use App\Models\Tenant;
use App\Services\PublicUrlService;
use App\Support\LocalizedRouteSlugs;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->firstOrFail();
    $this->admin = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->tenant);
    $this->joint = Institution::factory()->for($this->tenant)->create(['alias' => 'joint-committee']);
    $this->former = Institution::factory()->for($this->tenant)->archived()->create(['alias' => 'former-committee']);
});

function succeedInstitution(Institution $predecessor, Institution $successor, string $date = '2024-11-05'): void
{
    $successor->predecessors()->attach($predecessor, ['effective_on' => $date]);
}

function formerCommitteeUrl(Institution $institution, string $route = 'contacts.alias', string $locale = 'lt'): string
{
    return LocalizedRouteSlugs::route($route, [
        'subdomain' => 'www', 'lang' => $locale,
        'institution' => $route === 'contacts.alias' ? $institution->alias : $institution->id,
    ], $locale);
}

describe('linking', function (): void {
    test('an archived predecessor is linked, shown on both records and unlinked', function (): void {
        asUser($this->admin)->post(route('institutions.predecessors.store', $this->joint), [
            'predecessor_id' => $this->former->id, 'effective_on' => '2024-11-05',
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        asUser($this->admin)->get(route('institutions.show', $this->joint))->assertInertia(fn (Assert $page) => $page
            ->where('successions.0.kind', 'took_over')
            ->where('successions.0.date', '2024-11-05')
            ->where('successions.0.institutions.0.id', $this->former->id)
            ->where('successions.0.institutions.0.is_active', false));
        asUser($this->admin)->get(route('institutions.show', $this->former))->assertInertia(fn (Assert $page) => $page
            ->where('successions.0.kind', 'handed_over')
            ->where('successions.0.institutions.0.id', $this->joint->id));
        $this->assertDatabaseHas('activity_log', ['subject_id' => $this->joint->id, 'event' => 'relation_updated']);

        $link = InstitutionSuccession::query()->sole();
        asUser($this->admin)->delete(route('institutions.predecessors.destroy', [$this->joint, $link->id]))->assertSessionHas('success');

        expect(InstitutionSuccession::query()->exists())->toBeFalse();
    });

    test('a predecessor the actor may not view is refused', function (): void {
        $foreign = Institution::factory()->for(Tenant::query()->whereKeyNot($this->tenant->id)->firstOrFail())->archived()->create();

        asUser($this->admin)->post(route('institutions.predecessors.store', $this->joint), [
            'predecessor_id' => $foreign->id, 'effective_on' => '2024-11-05',
        ])->assertSessionHasErrors('predecessor_id');

        expect(InstitutionSuccession::query()->exists())->toBeFalse();
    });

    test('someone who may not edit the successor neither links nor unlinks', function (): void {
        succeedInstitution($this->former, $this->joint);
        $link = InstitutionSuccession::query()->sole();
        $outsider = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, Tenant::query()->whereKeyNot($this->tenant->id)->firstOrFail());

        asUser($outsider)->post(route('institutions.predecessors.store', $this->joint), [
            'predecessor_id' => $this->former->id, 'effective_on' => '2025-01-01',
        ])->assertForbidden();
        asUser($outsider)->delete(route('institutions.predecessors.destroy', [$this->joint, $link->id]))->assertForbidden();

        expect(InstitutionSuccession::query()->count())->toBe(1);
    });

    test('a link of another institution is not reachable', function (): void {
        $other = Institution::factory()->for($this->tenant)->create();
        succeedInstitution($this->former, $other);

        asUser($this->admin)->delete(route('institutions.predecessors.destroy', [$this->joint, InstitutionSuccession::query()->sole()->id]))
            ->assertNotFound();
    });

    test('impossible links are refused', function (Closure $payload): void {
        succeedInstitution($this->former, $this->joint);
        $next = Institution::factory()->for($this->tenant)->create();
        succeedInstitution($this->joint, $next, '2025-02-01');

        asUser($this->admin)->post(route('institutions.predecessors.store', $this->joint), $payload->call($this, $next))->assertSessionHasErrors();

        expect(InstitutionSuccession::query()->count())->toBe(2);
    })->with([
        'itself' => [fn () => ['predecessor_id' => $this->joint->id, 'effective_on' => '2024-11-05']],
        'the same link twice' => [fn () => ['predecessor_id' => $this->former->id, 'effective_on' => '2024-11-05']],
        'its own successor on the same day' => [fn (Institution $next) => ['predecessor_id' => $next->id, 'effective_on' => '2025-02-01']],
        'a future date' => [fn (Institution $next) => ['predecessor_id' => $next->id, 'effective_on' => today()->addDay()->toDateString()]],
    ]);

    test('a reader sees only the linked institutions they may open', function (): void {
        succeedInstitution($this->former, $this->joint);
        $reader = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, Tenant::query()->whereKeyNot($this->tenant->id)->firstOrFail());

        asUser($reader)->get(route('institutions.show', $this->joint))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('readOnly', true)->where('successions', []));
    });
});

test('merging repoints successions and drops links between the merged institutions', function (): void {
    $source = Institution::factory()->for($this->tenant)->create();
    $next = Institution::factory()->for($this->tenant)->create();
    succeedInstitution($this->former, $source);
    succeedInstitution($this->former, $this->joint);
    succeedInstitution($source, $next, '2025-02-01');
    succeedInstitution($source, $this->joint, '2023-01-01');

    asUser(makeAdminUser($this->tenant))->post(route('institutions.mergeInstitutions'), [
        'target_institution_id' => $this->joint->id, 'source_institution_ids' => [$source->id],
    ])->assertSessionHasNoErrors();

    expect(InstitutionSuccession::query()->orderBy('effective_on')->get()->map(fn (InstitutionSuccession $link): array => [$link->predecessor_id, $link->successor_id])->all())
        ->toBe([[$this->former->id, $this->joint->id], [$this->joint->id, $next->id]]);
});

test('unarchiving a succeeded institution asks first', function (): void {
    succeedInstitution($this->former, $this->joint);

    asUser($this->admin)->patch(route('institutions.unarchive', $this->former))->assertSessionHasErrors('successor');
    expect($this->former->fresh()->isArchived())->toBeTrue();

    asUser($this->admin)->patch(route('institutions.unarchive', $this->former), ['acknowledge_successor' => true])->assertSessionHasNoErrors();
    expect($this->former->fresh()->isArchived())->toBeFalse();
});

describe('the public page', function (): void {
    test('leads to the single successor', function (string $route, string $locale): void {
        succeedInstitution($this->former, $this->joint);

        $this->get(formerCommitteeUrl($this->former, $route, $locale))->assertRedirect($this->joint->publicUrl($locale));
    })->with(['contacts.alias', 'contacts.institution'])->with(['lt', 'en']);

    test('follows a chain and an old alias to the institution working now', function (): void {
        $middle = Institution::factory()->for($this->tenant)->archived()->create();
        succeedInstitution($this->former, $middle);
        succeedInstitution($middle, $this->joint, '2025-02-01');
        app(PublicUrlService::class)->recordLegacyUrl($this->former, 'lt', Institution::publicBaseUrl($this->tenant).'/older-committee');

        $this->get(formerCommitteeUrl($this->former))->assertRedirect($this->joint->publicUrl('lt'));
        expect(app(PublicUrlService::class)->institutionAliasDestination('older-committee', 'lt'))->toBe($this->joint->publicUrl('lt'));
    });

    test('is not found without one clear public successor', function (Closure $arrange): void {
        $arrange->call($this);

        $this->get(formerCommitteeUrl($this->former))->assertNotFound();
    })->with([
        'none' => [fn () => null],
        'several' => [function (): void {
            succeedInstitution($this->former, $this->joint);
            succeedInstitution($this->former, Institution::factory()->for($this->tenant)->create());
        }],
        'hidden' => [function (): void {
            $this->joint->update(['is_public' => false]);
            succeedInstitution($this->former, $this->joint);
        }],
        'looping' => [function (): void {
            $this->joint->forceFill(['archived_at' => now()])->save();
            succeedInstitution($this->former, $this->joint);
            succeedInstitution($this->joint, $this->former, '2025-02-01');
        }],
    ]);
});
