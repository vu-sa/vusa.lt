<?php

/**
 * The {resource}.{action}.{scope} grid
 *
 * Per-controller tests assert their own resource's happy path; nothing asserted the scope
 * semantics themselves uniformly. This walks the grid for a representative set of
 * resources, each chosen because it exercises a different branch of
 * `HasCommonChecks::commonChecker()`:
 *
 * - news         — a plain single-tenant model, the common case
 * - resources    — a single-tenant model whose role also holds a `*`-scoped read
 * - duties       — `own` resolves against the duty itself, not a relation
 * - meetings / documents — `own` resolves via their catalog Duty relation
 * - tags         — globally scoped: no tenant relation at all, so the padalinys branch
 *                  must deny explicitly rather than throw
 */

use App\Models\Banner;
use App\Models\Calendar;
use App\Models\Document;
use App\Models\Duty;
use App\Models\Form;
use App\Models\Goal;
use App\Models\Institution;
use App\Models\MailingList;
use App\Models\Meeting;
use App\Models\News;
use App\Models\Page;
use App\Models\Permission;
use App\Models\Pivots\Dutiable;
use App\Models\Problem;
use App\Models\QuickLink;
use App\Models\Resource;
use App\Models\ResourceCategory;
use App\Models\Role;
use App\Models\StudyProgram;
use App\Models\StudySet;
use App\Models\Survey;
use App\Models\Tag;
use App\Models\Task;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenantA = Tenant::query()->first();
    $this->tenantB = Tenant::query()->where('id', '!=', $this->tenantA->id)->first();
});

/**
 * A user in $tenant whose duty holds exactly $permissions — no more.
 */
function actorGranted(Tenant $tenant, array $permissions): User
{
    $role = Role::firstOrCreate(['name' => 'Matrix '.md5(implode('|', $permissions)), 'guard_name' => 'web']);
    $role->syncPermissions(collect($permissions)->map(
        fn (string $name) => Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web'])
    )->all());

    $user = makeUser($tenant);
    $user->duties()->first()->assignRole($role);

    return $user;
}

function subjectIn(string $resource, Tenant $tenant): mixed
{
    return match ($resource) {
        'news' => News::factory()->create(['tenant_id' => $tenant->id]),
        'resources' => Resource::factory()->create([
            'tenant_id' => $tenant->id,
            'resource_category_id' => ResourceCategory::factory()->create()->id,
        ]),
        'institutions' => Institution::factory()->for($tenant)->create(),
        'documents' => Document::factory()->for(Institution::factory()->for($tenant))->create(),
        'meetings' => Meeting::factory()->hasAttached(Institution::factory()->for($tenant))->create(),
        'calendars' => Calendar::factory()->create(['tenant_id' => $tenant->id]),
        'forms' => Form::factory()->create(['tenant_id' => $tenant->id]),
        'surveys' => Survey::factory()->for($tenant)->create(),
        'banners' => Banner::factory()->create(['tenant_id' => $tenant->id]),
        'problems' => Problem::factory()->create(['tenant_id' => $tenant->id]),
        'studyPrograms' => StudyProgram::factory()->create(['tenant_id' => $tenant->id]),
        'quickLinks' => QuickLink::factory()->create(['tenant_id' => $tenant->id]),
        'tasks' => Task::factory()->hasAttached(makeUser($tenant))
            ->create(['taskable_id' => Institution::factory()->for($tenant)->create()->id]),
        'studySets' => StudySet::factory()->create(['tenant_id' => $tenant->id]),
        'pages' => Page::factory()->create(['tenant_id' => $tenant->id]),
        'mailingLists' => MailingList::factory()->create(['tenant_id' => $tenant->id]),
        'goals' => tap(Goal::factory()->create(['tenant_id' => $tenant->id]), function (): void {
            // Enrol every tenant, so the scope check, not the pilot gate, refuses the other one.
            Tenant::query()->update(['goals_enabled' => true]);
        }),
    };
}

describe('padalinys scope', function (): void {
    test('grants the actors own tenant and refuses every other one', function (string $resource, string $ability): void {
        $permission = "{$resource}.{$ability}.padalinys";
        $actor = actorGranted($this->tenantA, [$permission]);

        expect(Gate::forUser($actor)->allows($ability, subjectIn($resource, $this->tenantA)))->toBeTrue()
            ->and(Gate::forUser($actor)->allows($ability, subjectIn($resource, $this->tenantB)))->toBeFalse();
    })->with([
        ['news', 'update'],
        ['news', 'delete'],
        ['resources', 'update'],
        ['resources', 'delete'],
        ['institutions', 'update'],
        ['documents', 'update'],
        ['documents', 'delete'],
        ['meetings', 'update'],
        ['meetings', 'delete'],
        ['calendars', 'update'],
        ['calendars', 'delete'],
        ['forms', 'update'],
        ['forms', 'delete'],
        ['surveys', 'update'],
        ['surveys', 'delete'],
        ['banners', 'update'],
        ['banners', 'delete'],
        ['problems', 'update'],
        ['problems', 'delete'],
        ['studyPrograms', 'update'],
        ['studyPrograms', 'delete'],
        ['quickLinks', 'update'],
        ['quickLinks', 'delete'],
        ['tasks', 'update'],
        ['tasks', 'delete'],
        ['studySets', 'update'],
        ['studySets', 'delete'],
        ['institutions', 'delete'],
        ['pages', 'update'],
        ['pages', 'delete'],
        ['mailingLists', 'update'],
        ['mailingLists', 'delete'],
        ['goals', 'update'],
        ['goals', 'delete'],
    ]);

    test('reads through the padalinys scope', function (string $resource): void {
        $actor = actorGranted($this->tenantA, ["{$resource}.read.padalinys"]);

        expect(Gate::forUser($actor)->allows('view', subjectIn($resource, $this->tenantA)))->toBeTrue()
            ->and(Gate::forUser($actor)->allows('view', subjectIn($resource, $this->tenantB)))->toBeFalse();
    })->with(['news', 'calendars', 'forms', 'surveys', 'banners', 'studyPrograms', 'quickLinks', 'studySets', 'pages', 'mailingLists']);

    test('restores with delete and permanently deletes with forceDelete', function (string $resource, string $ability, string $action): void {
        $actor = actorGranted($this->tenantA, ["{$resource}.{$action}.padalinys"]);

        expect(Gate::forUser($actor)->allows($ability, subjectIn($resource, $this->tenantA)))->toBeTrue()
            ->and(Gate::forUser($actor)->allows($ability, subjectIn($resource, $this->tenantB)))->toBeFalse();
    })->with([
        ['news', 'restore', 'delete'],
        ['news', 'forceDelete', 'forceDelete'],
        ['surveys', 'restore', 'delete'],
        ['surveys', 'forceDelete', 'forceDelete'],
        ['pages', 'restore', 'delete'],
        ['problems', 'restore', 'delete'],
        ['problems', 'forceDelete', 'forceDelete'],
        ['calendars', 'restore', 'delete'],
    ]);

    test('a different action at the same scope is not granted', function (): void {
        $actor = actorGranted($this->tenantA, ['news.update.padalinys']);

        expect(Gate::forUser($actor)->allows('update', subjectIn('news', $this->tenantA)))->toBeTrue()
            ->and(Gate::forUser($actor)->allows('delete', subjectIn('news', $this->tenantA)))->toBeFalse();
    });
});

describe('all (*) scope', function (): void {
    test('reaches every tenant', function (string $resource, string $ability): void {
        $actor = actorGranted($this->tenantA, ["{$resource}.{$ability}.*"]);

        expect(Gate::forUser($actor)->allows($ability, subjectIn($resource, $this->tenantA)))->toBeTrue()
            ->and(Gate::forUser($actor)->allows($ability, subjectIn($resource, $this->tenantB)))->toBeTrue();
    })->with([
        ['news', 'update'],
        ['news', 'delete'],
        ['resources', 'update'],
        ['institutions', 'update'],
        ['documents', 'update'],
        ['documents', 'delete'],
        ['meetings', 'update'],
        ['meetings', 'delete'],
        ['calendars', 'update'],
        ['calendars', 'delete'],
        ['forms', 'update'],
        ['forms', 'delete'],
        ['surveys', 'update'],
        ['surveys', 'delete'],
        ['surveys', 'forceDelete'],
        ['banners', 'update'],
        ['banners', 'delete'],
        ['problems', 'update'],
        ['problems', 'delete'],
        ['studyPrograms', 'update'],
        ['studyPrograms', 'delete'],
        ['quickLinks', 'update'],
        ['quickLinks', 'delete'],
        ['tasks', 'update'],
        ['tasks', 'delete'],
        ['studySets', 'update'],
        ['studySets', 'delete'],
    ]);

    test('one resources global scope does not reach another resource', function (): void {
        $actor = actorGranted($this->tenantA, ['resources.read.*', 'news.update.padalinys']);

        expect(Gate::forUser($actor)->allows('update', subjectIn('news', $this->tenantB)))->toBeFalse();
    });
});

describe('own scope', function (): void {
    test('duties: grants the granting duty and excludes a sibling duty in the same tenant', function (): void {
        $actor = actorGranted($this->tenantA, ['duties.update.own']);

        $ownDuty = $actor->duties()->first();
        $siblingDuty = Duty::factory()->for(Institution::factory()->for($this->tenantA))->create();

        expect(Gate::forUser($actor)->allows('update', $ownDuty))->toBeTrue()
            ->and(Gate::forUser($actor)->allows('update', $siblingDuty))->toBeFalse();
    });

    test('duty terms: a legacy own grant alone enables neither term management nor quota selection', function (): void {
        $actor = actorGranted($this->tenantA, ['dutiables.update.own']);
        $duty = $actor->duties()->firstOrFail();
        $term = Dutiable::query()->where('duty_id', $duty->id)->firstOrFail();
        $gate = Gate::forUser($actor);

        expect($gate->allows('manageDutiable', $term))->toBeFalse()
            ->and($gate->allows('assignQuota', [Dutiable::class, $duty]))->toBeFalse();
    });

    test('duty terms: term management and quota selection require separate grants', function (string $scope, bool $canAssignQuota): void {
        $actor = actorGranted($this->tenantA, ['duties.update.own', "dutiables.update.{$scope}"]);
        $duty = $actor->duties()->firstOrFail();
        $term = Dutiable::query()->where('duty_id', $duty->id)->firstOrFail();
        $gate = Gate::forUser($actor);

        expect($gate->allows('manageDutiable', $term))->toBeTrue()
            ->and($gate->allows('assignQuota', [Dutiable::class, $duty]))->toBe($canAssignQuota);
    })->with([
        'legacy own' => ['own', false],
        'unit-wide' => ['padalinys', true],
        'global' => ['*', true],
    ]);

    test('meetings: grants own institution meetings outside the term and excludes a sibling institution\'s', function (): void {
        $actor = actorGranted($this->tenantA, ['meetings.update.own', 'meetings.create.own']);

        $ownInstitution = $actor->duties()->first()->institution;
        $siblingInstitution = Institution::factory()->for($this->tenantA)->create();

        // Dated years before the actor's term so baseline `hadMemberAtTheTime` does not mask the `.own` check.
        $ownMeeting = Meeting::factory()->hasAttached($ownInstitution)->create(['start_time' => now()->subYears(3)]);
        $siblingMeeting = Meeting::factory()->hasAttached($siblingInstitution)->create(['start_time' => now()->subYears(3)]);

        expect(Gate::forUser($actor)->allows('update', $ownMeeting))->toBeTrue()
            ->and(Gate::forUser($actor)->allows('update', $siblingMeeting))->toBeFalse()
            ->and(Gate::forUser($actor)->allows('createFor', [Meeting::class, $ownInstitution]))->toBeTrue()
            ->and(Gate::forUser($actor)->allows('createFor', [Meeting::class, $siblingInstitution]))->toBeFalse();
    });

    test('documents: grants own institution documents and excludes a sibling institution\'s', function (): void {
        $actor = actorGranted($this->tenantA, ['documents.update.own', 'documents.create.own']);

        $ownInstitution = $actor->duties()->first()->institution;
        $siblingInstitution = Institution::factory()->for($this->tenantA)->create();

        $ownDocument = Document::factory()->for($ownInstitution)->create();
        $siblingDocument = Document::factory()->for($siblingInstitution)->create();

        expect(Gate::forUser($actor)->allows('create', Document::class))->toBeTrue()
            ->and(Gate::forUser($actor)->allows('update', $ownDocument))->toBeTrue()
            ->and(Gate::forUser($actor)->allows('update', $siblingDocument))->toBeFalse();
    });

    test('own does not imply the tenant or grant unlisted own permissions', function (): void {
        $actor = actorGranted($this->tenantA, ['goals.update.own']);
        $goal = subjectIn('goals', $this->tenantA);

        expect(Gate::forUser($actor)->allows('update', $goal))->toBeFalse();
    });
});

describe('globally scoped resources', function (): void {
    test('tags are reachable only through the global scope', function (): void {
        $globalActor = actorGranted($this->tenantA, ['tags.update.*']);
        $tenantActor = actorGranted($this->tenantA, ['tags.update.padalinys']);
        $tag = Tag::factory()->create();

        expect(Gate::forUser($globalActor)->allows('update', $tag))->toBeTrue()
            // Tag has no tenant relation; the padalinys branch must deny, not throw.
            ->and(Gate::forUser($tenantActor)->allows('update', $tag))->toBeFalse();
    });
});

describe('no permission at all', function (): void {
    test('a duty in the tenant grants nothing on its own', function (string $resource, string $ability): void {
        $actor = makeUser($this->tenantA);

        expect(Gate::forUser($actor)->allows($ability, subjectIn($resource, $this->tenantA)))->toBeFalse();
    })->with([
        ['news', 'update'],
        ['news', 'delete'],
        ['resources', 'update'],
        ['institutions', 'update'],
        ['documents', 'update'],
        ['documents', 'delete'],
        ['meetings', 'update'],
        ['meetings', 'delete'],
        ['calendars', 'update'],
        ['calendars', 'delete'],
        ['forms', 'update'],
        ['forms', 'delete'],
        ['surveys', 'update'],
        ['surveys', 'delete'],
        ['banners', 'update'],
        ['banners', 'delete'],
        ['problems', 'update'],
        ['problems', 'delete'],
        ['studyPrograms', 'update'],
        ['studyPrograms', 'delete'],
        ['quickLinks', 'update'],
        ['quickLinks', 'delete'],
        ['tasks', 'update'],
        ['tasks', 'delete'],
        ['studySets', 'update'],
        ['studySets', 'delete'],
    ]);
});
