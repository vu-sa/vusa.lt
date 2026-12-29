<?php

use App\Actions\Duties\CreateDuty;
use App\Actions\Institutions\MergeInstitutions;
use App\Models\Cadence;
use App\Models\Document;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\InstitutionFollow;
use App\Models\InstitutionLink;
use App\Models\KnowledgeItem;
use App\Models\Meeting;
use App\Models\Pivots\Dutiable;
use App\Models\ResponsibilityExemption;
use App\Models\ResponsibilityGrant;
use App\Models\Role;
use App\Models\Tenant;
use App\Services\PublicUrlService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->firstOrFail();
    $this->admin = makeAdminUser($this->tenant);
    $this->target = Institution::factory()->for($this->tenant)->create(['alias' => 'kept-council']);
    $this->source = Institution::factory()->for($this->tenant)->create(['alias' => 'former-council']);
    $this->payload = ['target_institution_id' => $this->target->id, 'source_institution_ids' => [$this->source->id]];
});

test('moves history and shared relations to the surviving institution', function (): void {
    $duty = Duty::factory()->for($this->source)->create();
    $term = Dutiable::factory()->forDuty($duty)->ended()->create();
    $trashedDuty = Duty::factory()->for($this->source)->create(['base_duty_id' => $duty->id]);
    $trashedDuty->delete();
    $document = Document::factory()->for($this->source)->create();
    $meeting = Meeting::factory()->create();
    $meeting->institutions()->syncWithoutDetaching([$this->source->id, $this->target->id]);
    $this->tenant->update(['primary_institution_id' => $this->source->id]);
    $actor = $this->admin;
    $actor->followedInstitutions()->attach([$this->source->id, $this->target->id]);
    InstitutionLink::factory()->create(['source_institution_id' => $this->source->id, 'target_institution_id' => $this->target->id]);

    asUser($actor)->post(route('institutions.mergeInstitutions'), $this->payload)
        ->assertRedirect(route('institutions.show', $this->target))->assertSessionHas('success');

    expect(Institution::withTrashed()->find($this->source->id))->toBeNull()
        ->and($duty->fresh()->institution_id)->toBe($this->target->id)
        ->and($term->fresh()->duty_id)->toBe($duty->id)
        ->and($trashedDuty->fresh()->institution_id)->toBe($this->target->id)
        ->and($trashedDuty->fresh()->trashed())->toBeTrue()
        ->and($trashedDuty->fresh()->base_duty_id)->toBe($duty->id)
        ->and($document->fresh()->institution_id)->toBe($this->target->id)
        ->and($meeting->institutions()->whereKey($this->target->id)->count())->toBe(1)
        ->and(InstitutionFollow::where('institution_id', $this->target->id)->where('user_id', $actor->id)->count())->toBe(1)
        ->and($this->tenant->fresh()->primary_institution_id)->toBe($this->target->id)
        ->and($this->target->incomingLinks()->count())->toBe(0)
        ->and($this->target->fresh()->alias)->toBe('kept-council')
        ->and(app(PublicUrlService::class)->institutionAliasDestination('former-council', 'en'))->toBe($this->target->publicUrl('en'));
    $this->assertDatabaseHas('activity_log', ['subject_id' => $this->target->id, 'causer_id' => $actor->id, 'event' => 'institutions_merged']);
    asUser($actor)->post(route('institutions.mergeInstitutions'), $this->payload)
        ->assertSessionHasErrors('source_institution_ids.0');

    expect(fn () => app(CreateDuty::class)->execute([
        'institution_id' => $this->source->id,
        'name' => ['lt' => 'Nauja pareigybė'],
        'contacts_grouping' => 'none',
    ], $actor))->toThrow(ValidationException::class);
    $this->assertDatabaseMissing('duties', ['institution_id' => $this->source->id]);
});

test('keeps the target start and repoints followers and secretary assignments', function (): void {
    $cadence = Cadence::factory()->forYear(2025)->create();
    $targetStart = $this->target->cadenceStarts()->create(['cadence_id' => $cadence->id, 'date' => '2025-05-18']);
    $duplicate = $this->source->cadenceStarts()->create(['cadence_id' => $cadence->id, 'date' => '2025-06-01']);
    $next = Cadence::factory()->forYear(2026)->create();
    $moved = $this->source->cadenceStarts()->create(['cadence_id' => $next->id, 'date' => '2026-06-01']);
    $this->target->update(['cadence_institution_id' => $this->source->id]);
    $follower = Institution::factory()->for($this->tenant)->create(['cadence_institution_id' => $this->source->id]);
    $duty = Duty::factory()->for($follower)->create(['cadence_institution_id' => $this->source->id]);
    $this->source->secretaryAssignments()->create(['cadence_id' => $cadence->id, 'user_id' => $this->admin->id]);

    asUser($this->admin)->post(route('institutions.mergeInstitutions'), $this->payload)
        ->assertRedirect(route('institutions.show', $this->target));

    expect($targetStart->fresh()->date->toDateString())->toBe('2025-05-18')
        ->and($duplicate->fresh())->toBeNull()
        ->and($moved->fresh()->institution_id)->toBe($this->target->id)
        ->and($this->target->fresh()->cadence_institution_id)->toBeNull()
        ->and($follower->fresh()->cadence_institution_id)->toBe($this->target->id)
        ->and($duty->fresh()->cadence_institution_id)->toBe($this->target->id)
        ->and($this->target->secretaryAssignments()->sole()->cadence_id)->toBe($cadence->id);
});

test('restricts candidate search and submission to super admins and the same unit', function (): void {
    $outside = Institution::factory()->create(['alias' => 'another-council']);
    $url = route('api.v1.admin.mergeCandidates.index', [
        'type' => 'institutions',
        'source_ids' => [$this->source->id],
        'query' => 'council',
    ]);
    $member = makeUser($this->tenant);
    asUser($member)->getJson($url)->assertForbidden();
    asUser($member)->post(route('institutions.mergeInstitutions'), $this->payload)->assertForbidden();
    asUser($this->admin)->getJson($url)->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $this->target->id);
    asUser($this->admin)->post(route('institutions.mergeInstitutions'), [
        ...$this->payload, 'source_institution_ids' => [$outside->id],
    ])->assertSessionHasErrors(['source_institution_ids' => __('institutions.merge.tenant')]);
});

test('rejects duplicate ids, self merges and trashed institutions', function (): void {
    $url = route('institutions.mergeInstitutions');
    asUser($this->admin)->post($url, [...$this->payload, 'source_institution_ids' => [$this->source->id, $this->source->id]])
        ->assertSessionHasErrors('source_institution_ids.1');
    asUser($this->admin)->post($url, [...$this->payload, 'source_institution_ids' => [$this->target->id]])
        ->assertSessionHasErrors('source_institution_ids.0');
    DB::table('institutions')->where('id', $this->source->id)->update(['deleted_at' => now()]);
    asUser($this->admin)->post($url, $this->payload)->assertSessionHasErrors('source_institution_ids.0');
});

test('rejects an archived institution on either side', function (string $side): void {
    $this->{$side}->forceFill(['archived_at' => now()])->saveQuietly();
    $duty = Duty::factory()->for($this->source)->createQuietly();

    asUser($this->admin)->post(route('institutions.mergeInstitutions'), $this->payload)
        ->assertSessionHasErrors($side === 'target' ? 'target_institution_id' : 'source_institution_ids.0');
    expect(fn () => MergeInstitutions::execute($this->target->id, [$this->source->id], $this->admin))
        ->toThrow(ValidationException::class, __('institutions.merge.archived'))
        ->and($duty->fresh()->institution_id)->toBe($this->source->id)
        ->and($this->source->fresh())->not->toBeNull();
})->with(['target', 'source']);

test('rejects conflicting access links and rolls back preceding changes', function (): void {
    $third = Institution::factory()->for($this->tenant)->create();
    $cadence = $this->source->cadenceStarts()->create(['cadence_id' => Cadence::factory()->forYear(2025)->create()->id, 'date' => '2025-05-18']);
    InstitutionLink::factory()->create(['source_institution_id' => $this->source->id, 'target_institution_id' => $third->id, 'mutual' => false]);
    InstitutionLink::factory()->create(['source_institution_id' => $this->target->id, 'target_institution_id' => $third->id, 'mutual' => true]);

    asUser($this->admin)->post(route('institutions.mergeInstitutions'), $this->payload)
        ->assertSessionHasErrors(['source_institution_ids' => __('institutions.merge.links')]);

    expect($cadence->fresh()->institution_id)->toBe($this->source->id)
        ->and($this->source->outgoingLinks()->count())->toBe(1)
        ->and($this->target->outgoingLinks()->count())->toBe(1);
});

test('moving an exempt duty into the surviving institution preserves the exemption', function (): void {
    $duty = Duty::factory()->for($this->source)->create();
    $peer = Duty::factory()->for($this->target)->create();
    $role = Role::factory()->create();
    ResponsibilityGrant::factory()->forWholeInstitution($this->source)->of($role)->create();
    ResponsibilityGrant::factory()->forWholeInstitution($this->target)->of($role)->create();
    $exemption = ResponsibilityExemption::factory()->for($duty)->for($role)->create();

    asUser($this->admin)->post(route('institutions.mergeInstitutions'), $this->payload)
        ->assertRedirect(route('institutions.show', $this->target))->assertSessionHasNoErrors();

    expect($duty->fresh()->institution_id)->toBe($this->target->id)
        ->and($exemption->fresh()->duty_id)->toBe($duty->id)
        ->and($duty->roles()->whereKey($role->id)->exists())->toBeFalse()
        ->and($peer->roles()->whereKey($role->id)->exists())->toBeTrue();
});

test('wiki articles about the merged institution stay linked once', function (): void {
    [$shared, $own] = KnowledgeItem::factory()->count(2)->create();
    $alias = $this->source->getMorphClass();
    DB::table('knowledge_item_subjects')->insert(array_map(
        fn (array $row): array => ['knowledge_item_id' => $row[0]->id, 'subject_type' => $alias, 'subject_id' => $row[1]->id],
        [[$shared, $this->source], [$shared, $this->target], [$own, $this->source]],
    ));

    asUser($this->admin)->post(route('institutions.mergeInstitutions'), $this->payload)->assertSessionHasNoErrors();

    $subjects = DB::table('knowledge_item_subjects')->where('subject_type', $alias);
    expect((clone $subjects)->where('subject_id', $this->target->id)->pluck('knowledge_item_id')->all())->toEqualCanonicalizing([$shared->id, $own->id])
        ->and((clone $subjects)->where('subject_id', $this->source->id)->exists())->toBeFalse();
});

test('every column that can point at an institution is handled by the merge', function (): void {
    $handled = [
        ...array_map(fn (array $pair): string => implode('.', $pair), MergeInstitutions::REPOINT),
        ...array_map(fn (string $table): string => $table.'.institution_id', array_keys(MergeInstitutions::PIVOTS)),
        // Moved by their own steps of the merge.
        'agenda_item_handoffs.institution_id', 'cadence_starts.institution_id', 'duties.cadence_institution_id', 'institutions.cadence_institution_id',
        'institution_links.source_institution_id', 'institution_links.target_institution_id',
        'activity_log.subject_type', 'activity_log.root_subject_type', 'comments.commentable_type', 'fileable_files.fileable_type',
        'knowledge_item_subjects.subject_type', 'public_urls.urlable_type', 'responsibility_grants.grantee_type',
        'responsibility_grants.scope_type', 'tasks.taskable_type',
        // The kept institution's own types win.
        'institution_institution_type.institution_id',
        // Never an institution.
        'activity_log.causer_type', 'approval_flows.flowable_type', 'approvals.approvable_type', 'dutiables.dutiable_type',
        'learning_audiences.audienceable_type', 'learning_progress.progressable_type', 'media.model_type', 'model_has_permissions.model_type', 'model_has_roles.model_type',
        'notifications.notifiable_type', 'push_subscriptions.subscribable_type', 'taggables.taggable_type',
    ];

    $references = collect(Schema::getTableListing(schemaQualified: false))->flatMap(function (string $table): array {
        $columns = Schema::getColumnListing($table);

        return collect($columns)
            ->filter(fn (string $column): bool => str_ends_with($column, 'institution_id')
                || (str_ends_with($column, '_type') && in_array(substr($column, 0, -5).'_id', $columns, true)))
            ->map(fn (string $column): string => "{$table}.{$column}")->all();
    });

    expect($references->diff($handled)->values()->all())->toBeEmpty();
});
