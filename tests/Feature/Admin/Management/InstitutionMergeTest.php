<?php

use App\Actions\Duties\CreateDuty;
use App\Actions\Institutions\MergeInstitutions;
use App\Enums\AgendaItemType;
use App\Enums\InstitutionScope;
use App\Enums\MailingListSourceType;
use App\Jobs\CleanMergedInstitutionMedia;
use App\Models\Cadence;
use App\Models\Document;
use App\Models\Duty;
use App\Models\FileableFile;
use App\Models\Institution;
use App\Models\InstitutionActivityRequest;
use App\Models\InstitutionCheckIn;
use App\Models\InstitutionFollow;
use App\Models\InstitutionLink;
use App\Models\InstitutionType;
use App\Models\KnowledgeItem;
use App\Models\MailingList;
use App\Models\MailingListSource;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\Pivots\Dutiable;
use App\Models\ResponsibilityExemption;
use App\Models\ResponsibilityGrant;
use App\Models\Role;
use App\Models\Task;
use App\Models\Tenant;
use App\Models\Vote;
use App\Services\PublicUrlService;
use App\Services\RepStatisticsCache;
use App\Settings\MeetingSettings;
use App\Tasks\Enums\ActionType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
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

test('rejects an archived target', function (): void {
    $this->target->forceFill(['archived_at' => now()])->saveQuietly();
    $duty = Duty::factory()->for($this->source)->createQuietly();

    asUser($this->admin)->post(route('institutions.mergeInstitutions'), $this->payload)
        ->assertSessionHasErrors('target_institution_id');
    expect(fn () => MergeInstitutions::execute($this->target->id, [$this->source->id], $this->admin))
        ->toThrow(ValidationException::class, __('institutions.merge.target_archived'))
        ->and($duty->fresh()->institution_id)->toBe($this->source->id)
        ->and($this->source->fresh())->not->toBeNull();
});

test('a restored archived institution without types merges into the live VU SA primary institution', function (): void {
    $tenant = Tenant::query()->where('alias', 'vusa')->firstOrFail();
    $type = InstitutionType::factory()->withGovernanceScope(InstitutionScope::Vusa)->create();
    $target = Institution::factory()->for($tenant)->create(['name' => 'VU SA', 'is_public' => true]);
    $target->types()->attach($type);
    $tenant->update(['primary_institution_id' => $target->id]);
    app(MeetingSettings::class)->fill(['public_meeting_institution_type_ids' => [$type->id]])->save();
    $source = Institution::factory()->for($tenant)->archived()->create(['name' => 'VU SA (ankstesnė)', 'is_public' => false]);
    $source->delete();
    $source->restore();
    expect($source->isArchived())->toBeTrue()
        ->and($source->types()->count())->toBe(0);

    Bus::fake([CleanMergedInstitutionMedia::class]);
    Storage::fake('spatieMediaLibrary');
    $photo = stageImage($this->admin);
    $photo->model()->associate($source);
    $photo->collection_name = 'logo';
    $photo->save();
    $file = FileableFile::factory()->for($source, 'fileable')->create();
    $meeting = Meeting::factory()->create(['start_time' => today()->subWeek()]);
    $meeting->institutions()->attach($source);
    $item = AgendaItem::factory()->for($meeting)->create(['type' => AgendaItemType::Voting]);
    Vote::factory()->for($item)->create(['decision' => 'positive']);
    $task = $meeting->tasks()->save(Task::factory()->make([
        'action_type' => ActionType::AgendaCompletion,
        'completed_at' => null,
    ]));
    $url = route('publicMeetings.show', [
        'subdomain' => 'www', 'lang' => 'lt', 'meetingsString' => 'posedziai', 'meeting' => $meeting->id,
    ]);
    $this->get($url)->assertNotFound();

    asUser($this->admin)->patch(route('institutions.update', $source), [])->assertForbidden();
    asUser($this->admin)->post(route('institutions.mergeInstitutions'), [
        'target_institution_id' => $target->id, 'source_institution_ids' => [$source->id],
    ])->assertRedirect(route('institutions.show', $target))->assertSessionHasNoErrors();

    expect(Institution::withTrashed()->find($source->id))->toBeNull()
        ->and($target->fresh()->isArchived())->toBeFalse()
        ->and($target->types()->pluck('institution_types.id')->all())->toBe([$type->id])
        ->and($tenant->fresh()->primary_institution_id)->toBe($target->id)
        ->and($file->fresh()->fileable_id)->toBe($target->id)
        ->and($file->fresh()->sharepoint_id)->toBe($file->sharepoint_id)
        ->and($task->fresh()->completed_at)->not->toBeNull();
    Bus::assertDispatched(CleanMergedInstitutionMedia::class, fn (CleanMergedInstitutionMedia $job): bool => $job->sourceId === $source->id && $job->mediaIds === [$photo->id]);
    $this->get($url)->assertOk();
});

test('a public meeting becomes hidden after merging into a tenantless target', function (): void {
    $this->target->update(['tenant_id' => null, 'is_public' => false]);
    $type = InstitutionType::factory()->create();
    $this->source->types()->attach($type);
    app(MeetingSettings::class)->fill(['public_meeting_institution_type_ids' => [$type->id]])->save();
    $meeting = Meeting::factory()->create();
    $meeting->institutions()->attach($this->source);
    $jointMeeting = Meeting::factory()->create();
    $joint = Institution::factory()->for($this->tenant)->create();
    $joint->types()->attach($type);
    $jointMeeting->institutions()->attach([$this->source->id, $joint->id]);
    $url = route('publicMeetings.show', [
        'subdomain' => 'www', 'lang' => 'lt', 'meetingsString' => 'posedziai', 'meeting' => $meeting->id,
    ]);
    $this->get($url)->assertOk();

    asUser($this->admin)->post(route('institutions.mergeInstitutions'), $this->payload)
        ->assertRedirect(route('institutions.show', $this->target))->assertSessionHasNoErrors();

    $this->get($url)->assertNotFound();
    expect($this->target->fresh()->isPubliclyVisible())->toBeFalse()
        ->and($jointMeeting->fresh()->isPubliclyVisible())->toBeTrue();
});

test('a tenantless source requires global merge access', function (): void {
    $this->source->update(['tenant_id' => null]);
    $localAdmin = makeUser($this->tenant);
    $localAdmin->givePermissionTo(['institutions.update.padalinys', 'institutions.forceDelete.padalinys']);

    asUser($localAdmin)->post(route('institutions.mergeInstitutions'), $this->payload)->assertForbidden();
    asUser($this->admin)->post(route('institutions.mergeInstitutions'), $this->payload)
        ->assertRedirect(route('institutions.show', $this->target))->assertSessionHasNoErrors();

    expect(Institution::withTrashed()->find($this->source->id))->toBeNull();
});

test('a tenantless target cannot merge sources from two different tenants', function (): void {
    $this->target->update(['tenant_id' => null]);
    $outside = Institution::factory()->create();

    asUser($this->admin)->post(route('institutions.mergeInstitutions'), [
        ...$this->payload, 'source_institution_ids' => [$this->source->id, $outside->id],
    ])->assertSessionHasErrors(['source_institution_ids' => __('institutions.merge.tenant')]);

    expect($this->source->fresh())->not->toBeNull()->and($outside->fresh())->not->toBeNull();
});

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

test('keeps both directions and their passes when merging institution links', function (bool $alreadyKept): void {
    $third = Institution::factory()->for($this->tenant)->create();
    $passes = ['evaluation' => []];
    $outgoing = InstitutionLink::factory()->create([
        'source_institution_id' => $this->target->id, 'target_institution_id' => $third->id,
        'mutual' => ! $alreadyKept, 'passes' => $passes,
    ]);
    $incoming = InstitutionLink::factory()->create([
        'source_institution_id' => $third->id, 'target_institution_id' => ($alreadyKept ? $this->target : $this->source)->id,
        'mutual' => ! $alreadyKept, 'passes' => $passes,
    ]);

    asUser($this->admin)->post(route('institutions.mergeInstitutions'), $this->payload)->assertSessionHasNoErrors();

    expect($outgoing->fresh()->passes)->toBe($passes)
        ->and($incoming->fresh()->target_institution_id)->toBe($this->target->id)
        ->and($incoming->fresh()->passes)->toBe($passes);
})->with(['opposite mutual links across records' => false, 'existing opposite directional links' => true]);

test('preserves inherited and individual duty archive dates after merging', function (): void {
    $duty = Duty::factory()->for($this->source)->create();
    $archivedDuty = Duty::factory()->for($this->source)->create(['archived_at' => today()->subMonth()]);
    $archiveDate = today()->subWeek();
    $this->source->forceFill(['archived_at' => $archiveDate])->saveQuietly();

    asUser($this->admin)->post(route('institutions.mergeInstitutions'), $this->payload)->assertSessionHasNoErrors();

    expect($duty->fresh()->archiveInstitution->id)->toBe($this->target->id)
        ->and($duty->fresh()->archived_at->toDateString())->toBe($archiveDate->toDateString())
        ->and($archivedDuty->fresh()->archived_at->toDateString())->toBe(today()->subMonth()->toDateString())
        ->and($this->target->fresh()->isArchived())->toBeFalse();
});

test('refreshes tenant caches and realigns check-ins and ex officio seats after a tenant change', function (): void {
    $tenant = Tenant::main();
    $this->target->update(['tenant_id' => $tenant->id]);
    $this->source->update(['tenant_id' => null]);
    $tenant->update(['primary_institution_id' => $this->source->id]);
    $checkIn = InstitutionCheckIn::factory()->for($this->source)->create();
    $root = Duty::factory()->for($this->source)->create();
    $seatDuty = Duty::factory()->for($this->target)->create();
    $seatDuty->assignableTenants()->attach($tenant);
    $root->exOfficioTargetDuties()->attach($seatDuty);
    $term = Dutiable::factory()->forDuty($root)->active()->create();
    $seat = $term->derivedDutiables()->sole();
    expect($seat->tenant_id)->toBeNull();

    $scope = 'institution-merge';
    RepStatisticsCache::remember($scope, fn () => 'before');
    expect(Tenant::main()->primary_institution_id)->toBe($this->source->id)
        ->and(Tenant::forAlias($tenant->alias)->primary_institution_id)->toBe($this->source->id)
        ->and(Tenant::allCached()->find($tenant->id)->primary_institution_id)->toBe($this->source->id);
    $seasonKey = 'season:padalinys-green:v1:'.$tenant->id;
    Cache::put($seasonKey, true, 600);

    asUser($this->admin)->post(route('institutions.mergeInstitutions'), $this->payload)->assertSessionHasNoErrors();

    expect(Tenant::main()->primary_institution_id)->toBe($this->target->id)
        ->and(Tenant::forAlias($tenant->alias)->primary_institution_id)->toBe($this->target->id)
        ->and(Tenant::allCached()->find($tenant->id)->primary_institution_id)->toBe($this->target->id)
        ->and(RepStatisticsCache::remember($scope, fn () => 'after'))->toBe('after')
        ->and(Cache::has($seasonKey))->toBeFalse()
        ->and($checkIn->fresh()->tenant_id)->toBe($tenant->id)
        ->and($seat->fresh()->tenant_id)->toBe($tenant->id);
});

test('deduplicates open gap tasks and closes the surviving task when the merged institution has an upcoming meeting', function (): void {
    $kept = Task::factory()->for($this->target, 'taskable')->withActionType(ActionType::PeriodicityGap)->create();
    $duplicate = Task::factory()->for($this->source, 'taskable')->withActionType(ActionType::PeriodicityGap)->create();
    $question = InstitutionActivityRequest::factory()->for($this->source)->expired()->create(['task_id' => $duplicate->id]);
    $meeting = Meeting::factory()->create(['start_time' => today()->addDay(), 'end_time' => today()->addDay()->addHour()]);
    $meeting->institutions()->attach($this->source);

    asUser($this->admin)->post(route('institutions.mergeInstitutions'), $this->payload)->assertSessionHasNoErrors();

    expect($kept->fresh()->completed_at)->not->toBeNull()
        ->and($kept->fresh()->cancelled_at)->toBeNull()
        ->and($duplicate->fresh()->cancelled_at)->not->toBeNull()
        ->and($duplicate->fresh()->taskable_id)->toBe($this->target->id)
        ->and($question->fresh()->task_id)->toBe($kept->id);
});

test('deduplicates equivalent institution mailing sources and preserves different filters', function (): void {
    $list = MailingList::factory()->create();
    $sources = MailingListSource::factory()->for($list)->state(['type' => MailingListSourceType::Institution, 'email' => null]);
    $kept = $sources->create(['source_id' => $this->target->id]);
    $duplicate = $sources->create(['source_id' => $this->source->id]);
    $filtered = $sources->create(['source_id' => $this->source->id, 'filters' => ['tenant_ids' => [$this->tenant->id]]]);
    DB::table('mailing_list_sources')->where('id', $filtered->id)->update(['source_id' => strtoupper($this->source->id)]);

    asUser($this->admin)->post(route('institutions.mergeInstitutions'), $this->payload)->assertSessionHasNoErrors();

    expect($duplicate->fresh())->toBeNull()
        ->and($kept->fresh()->source_id)->toBe(strtolower($this->target->id))
        ->and($filtered->fresh()->source_id)->toBe(strtolower($this->target->id))
        ->and($filtered->fresh()->filters)->toBe(['tenant_ids' => [$this->tenant->id]]);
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
