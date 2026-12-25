<?php

use App\Enums\MeetingType;
use App\Models\Comment;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\InstitutionLink;
use App\Models\Meeting;
use App\Models\Permission;
use App\Models\Pivots\AgendaItem;
use App\Models\Problem;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->inRandomOrder()->first();

    // A coordinator with read + update on agenda items within the tenant.
    $this->coordinator = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->tenant);

    $this->institution = Institution::factory()->for($this->tenant)->create();

    $this->meeting = Meeting::create([
        'title' => 'Auth test meeting',
        'start_time' => Carbon::now()->addDay()->format('Y-m-d H:i'),
        'type' => MeetingType::InPerson,
    ]);
    $this->meeting->institutions()->attach($this->institution->id);

    $this->agendaItem = AgendaItem::factory()->create([
        'meeting_id' => $this->meeting->id,
    ]);

    // Sees the meeting through a linked institution, so view-only: members of the
    // meeting's own institution edit it.
    $linkedInstitution = Institution::factory()->for($this->tenant)->create();
    InstitutionLink::factory()->create(['source_institution_id' => $linkedInstitution->id, 'target_institution_id' => $this->institution->id]);
    $duty = Duty::factory()->for($linkedInstitution)->create();
    $this->viewer = User::factory()->create();
    $this->viewer->duties()->attach($duty, ['start_date' => now()->subDay(), 'end_date' => null]);

    // Someone with no relationship to the meeting at all.
    $this->outsider = makeUser(
        Tenant::query()->where('id', '!=', $this->tenant->id)->inRandomOrder()->first() ?? $this->tenant
    );
});

describe('agenda item view is broader than update', function (): void {
    test('a coordinator can both view and update', function (): void {
        expect(Gate::forUser($this->coordinator)->allows('view', $this->agendaItem))->toBeTrue()
            ->and(Gate::forUser($this->coordinator)->allows('update', $this->agendaItem))->toBeTrue();
    });

    test('a meeting participant without permission can view but not update', function (): void {
        expect(Gate::forUser($this->viewer)->allows('view', $this->agendaItem))->toBeTrue()
            ->and(Gate::forUser($this->viewer)->allows('update', $this->agendaItem))->toBeFalse();
    });

    test('an outsider can neither view nor update', function (): void {
        expect(Gate::forUser($this->outsider)->allows('view', $this->agendaItem))->toBeFalse()
            ->and(Gate::forUser($this->outsider)->allows('update', $this->agendaItem))->toBeFalse();
    });
});

describe('comment policy follows the parent', function (): void {
    beforeEach(function (): void {
        $this->actingAs($this->viewer);
        $this->viewerComment = $this->agendaItem->comment('<p>From the view-only participant</p>');

        $this->actingAs($this->coordinator);
        $this->coordinatorComment = $this->agendaItem->comment('<p>From the coordinator</p>');
    });

    test('anyone who can view the parent can read and react but plain comments cannot be resolved', function (): void {
        foreach ([$this->viewer, $this->coordinator] as $user) {
            expect(Gate::forUser($user)->allows('view', $this->coordinatorComment))->toBeTrue()
                ->and(Gate::forUser($user)->allows('react', $this->coordinatorComment))->toBeTrue()
                ->and(Gate::forUser($user)->allows('resolve', $this->coordinatorComment))->toBeFalse();
        }
    });

    test('an outsider cannot read, react or resolve', function (): void {
        expect(Gate::forUser($this->outsider)->allows('view', $this->coordinatorComment))->toBeFalse()
            ->and(Gate::forUser($this->outsider)->allows('react', $this->coordinatorComment))->toBeFalse()
            ->and(Gate::forUser($this->outsider)->allows('resolve', $this->coordinatorComment))->toBeFalse();
    });

    test('only the author can edit their comment', function (): void {
        expect(Gate::forUser($this->viewer)->allows('update', $this->viewerComment))->toBeTrue()
            ->and(Gate::forUser($this->coordinator)->allows('update', $this->viewerComment))->toBeFalse();
    });

    test('the author or a parent-moderator can delete a comment', function (): void {
        // Author deletes own.
        expect(Gate::forUser($this->viewer)->allows('delete', $this->viewerComment))->toBeTrue();

        // Coordinator (update on parent) moderates the view-only user's comment.
        expect(Gate::forUser($this->coordinator)->allows('delete', $this->viewerComment))->toBeTrue();

        // The view-only participant cannot delete someone else's comment.
        expect(Gate::forUser($this->viewer)->allows('delete', $this->coordinatorComment))->toBeFalse();
    });
});

describe('comment moderation permissions', function (): void {
    /** A duty holding only the given comment permission, so update on the parent cannot be what lets them in. */
    function commentModerator(Tenant $tenant, string $permission): User
    {
        $role = Role::create(['name' => "Moderatorius {$permission}", 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $moderator = makeUser($tenant);
        $moderator->duties()->first()->assignRole($role);

        return $moderator;
    }

    beforeEach(function (): void {
        $this->actingAs($this->viewer);
        $this->meetingComment = $this->meeting->comment('<p>Posėdžio komentaras</p>');
        $this->otherTenant = Tenant::query()->whereKeyNot($this->tenant->id)->firstOrFail();
        $this->foreignProblemComment = Problem::factory()->create(['tenant_id' => $this->otherTenant->id])->comment('<p>Kito padalinio</p>');
    });

    test('a padalinys moderator deletes others\' comments on their padalinys\' records only', function (): void {
        $moderator = commentModerator($this->tenant, 'comments.delete.padalinys');

        expect(Gate::forUser($moderator)->allows('update', $this->meeting))->toBeFalse()
            ->and(Gate::forUser($moderator)->allows('delete', $this->meetingComment))->toBeTrue()
            ->and(Gate::forUser($moderator)->allows('delete', $this->foreignProblemComment))->toBeFalse();
    });

    test('a global moderator deletes others\' comments anywhere', function (): void {
        $moderator = commentModerator($this->tenant, 'comments.delete.*');

        expect(Gate::forUser($moderator)->allows('delete', $this->meetingComment))->toBeTrue()
            ->and(Gate::forUser($moderator)->allows('delete', $this->foreignProblemComment))->toBeTrue();
    });

    test('commenting, editing and deleting one\'s own need no permission, so none can be granted', function (): void {
        expect(Permission::query()->where('name', 'like', 'comments.%')->pluck('name')->sort()->values()->all())
            ->toBe(['comments.delete.*', 'comments.delete.padalinys']);
    });
});

describe('topic moderation', function (): void {
    test('comment moderation permissions can close topics only in their scope', function (string $permission, bool $foreignAllowed): void {
        $moderator = commentModerator($this->tenant, $permission);
        $local = Comment::factory()->topic()->for($this->meeting, 'commentable')->for($this->viewer)->create();
        $otherTenant = Tenant::query()->whereKeyNot($this->tenant->id)->firstOrFail();
        $foreign = Comment::factory()->topic()
            ->for(Problem::factory()->create(['tenant_id' => $otherTenant->id]), 'commentable')->for($this->viewer)->create();

        expect(Gate::forUser($moderator)->allows('resolve', $local))->toBeTrue()
            ->and(Gate::forUser($moderator)->allows('resolve', $foreign))->toBe($foreignAllowed);

        asUser($moderator)->postJson(route('api.v1.admin.comments.resolve', $local))
            ->assertOk()->assertJsonPath('data.can.resolve', true)->assertJsonPath('data.is_closed', true);
        asUser($moderator)->deleteJson(route('api.v1.admin.comments.resolve', $local))
            ->assertOk()->assertJsonPath('data.is_closed', false);
    })->with([['comments.delete.padalinys', false], ['comments.delete.*', true]]);
});
