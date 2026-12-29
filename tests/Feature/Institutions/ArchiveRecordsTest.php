<?php

use App\Actions\ActivityRequests\AnswerInstitutionActivityRequest;
use App\Actions\MergeDuties;
use App\Enums\InstitutionActivityAnswer;
use App\Models\Cadence;
use App\Models\Comment;
use App\Models\Duty;
use App\Models\FileableFile;
use App\Models\Goal;
use App\Models\Institution;
use App\Models\InstitutionActivityRequest;
use App\Models\InstitutionCheckIn;
use App\Models\InstitutionLink;
use App\Models\InstitutionType;
use App\Models\Meeting;
use App\Models\Pivots\Dutiable;
use App\Models\Task;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Archive\ArchiveLock;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;

pest()->use(RefreshDatabase::class);

test('archiving ends terms and cancels open tasks while unarchive only lifts the inherited lock', function (): void {
    $institution = Institution::factory()->create();
    $duty = Duty::factory()->for($institution)->create();
    $alreadyArchived = Duty::factory()->for($institution)->archived()->create();
    $term = Dutiable::factory()->forDuty($duty)->active()->create(['start_date' => today()->subMonth()]);
    $task = Task::factory()->for($institution, 'taskable')->create();
    $done = Task::factory()->for($institution, 'taskable')->completed()->create();
    $actor = makeAdminUser();

    asUser($actor)->patch(route('institutions.archive', $institution))->assertSessionHasNoErrors();
    expect($institution->fresh()->isArchived())->toBeTrue()
        ->and($duty->fresh()->isArchived())->toBeTrue()
        ->and(Duty::query()->archived()->whereKey($duty->id)->exists())->toBeTrue()
        ->and(Duty::query()->notArchived()->whereKey($duty->id)->exists())->toBeFalse()
        ->and($term->fresh()->end_date->toDateString())->toBe(today()->subDay()->toDateString())
        ->and($term->fresh()->ended_by_institution_deactivation)->toBeTrue()
        ->and($task->fresh()->cancelled_at)->not->toBeNull()
        ->and($task->fresh()->completed_at)->not->toBeNull()
        ->and($done->fresh()->cancelled_at)->toBeNull();

    asUser($actor)->patch(route('institutions.unarchive', $institution))->assertSessionHasNoErrors();
    expect($duty->fresh()->isArchived())->toBeFalse()
        ->and(Duty::query()->notArchived()->whereKey($duty->id)->exists())->toBeTrue()
        ->and($alreadyArchived->fresh()->isArchived())->toBeTrue()
        ->and($term->fresh()->end_date->toDateString())->toBe(today()->subDay()->toDateString())
        ->and($task->fresh()->cancelled_at)->not->toBeNull();
});

test('the archive summary reports upcoming meetings and the action refuses them', function (): void {
    $institution = Institution::factory()->create();
    $duty = Duty::factory()->for($institution)->create();
    $term = Dutiable::factory()->forDuty($duty)->active()->create(['start_date' => today()->subMonth()]);
    $meeting = Meeting::factory()->create(['start_time' => today()->addWeek()]);
    $meeting->institutions()->attach($institution);
    $actor = makeAdminUser();

    asUser($actor)->getJson(route('api.v1.admin.institutions.status', $institution))
        ->assertOk()
        ->assertJsonPath('data.archive.endingCount', 1)
        ->assertJsonPath('data.archive.blockers.0.id', $meeting->id);
    asUser($actor)->patch(route('institutions.archive', $institution))
        ->assertSessionHasErrors(['archived_at' => __('common.archive.upcoming_meetings')]);

    expect($institution->fresh()->isArchived())->toBeFalse()->and($term->fresh()->end_date)->toBeNull();
});

test('joint meetings stay editable while one institution is open', function (): void {
    $archived = Institution::factory()->archived()->create();
    $open = Institution::factory()->create(['is_public' => false]);
    $meeting = Meeting::factory()->create(['start_time' => now()->subWeek()]);
    $meeting->institutions()->attach([$archived->id, $open->id]);
    $actor = makeAdminUser();
    $start = now()->subDays(3)->startOfHour();

    asUser($actor)->patch(route('meetings.update', $meeting), ['start_time' => $start->toDateTimeString()])
        ->assertSessionHasNoErrors();
    expect($meeting->fresh()->start_time->toDateTimeString())->toBe($start->toDateTimeString());

    $open->forceFill(['archived_at' => now()])->save();
    asUser($actor)->patch(route('meetings.update', $meeting), ['start_time' => now()->subDay()->toDateTimeString()])
        ->assertForbidden();
    asUser($actor)->post(route('meetings.calendarEvent.store', $meeting))->assertForbidden();
});

test('archive denial wins for secondary arguments and is shown on an Inertia redirect', function (): void {
    $institution = Institution::factory()->archived()->create();
    $actor = makeAdminUser();

    foreach ([
        ['createFor', [Meeting::class, $institution]],
        ['create', [InstitutionCheckIn::class, $institution]],
        ['update', [new Goal, $institution]],
    ] as [$ability, $arguments]) {
        $response = Gate::forUser($actor)->inspect($ability, $arguments);
        expect($response->denied())->toBeTrue()
            ->and($response->code())->toBe(ArchiveLock::CODE);
    }

    asUser($actor)->from(route('institutions.show', $institution))
        ->withHeader('X-Inertia', 'true')
        ->patch(route('institutions.update', $institution), ['name' => ['lt' => 'Pakeista']])
        ->assertRedirect(route('institutions.show', $institution))
        ->assertSessionHas('error', __('common.archive.locked'));
});

test('a hidden institution stays editable but both public routes give a 404', function (): void {
    $institution = Institution::factory()->for(Tenant::main())->create();
    $actor = makeAdminUser();

    asUser($actor)->patch(route('institutions.update', $institution), [
        'name' => $institution->getTranslations('name'),
        'tenant_id' => $institution->tenant_id,
        'is_public' => false,
        'is_active' => false,
    ])->assertSessionHasNoErrors();

    expect($institution->fresh()->isArchived())->toBeFalse()
        ->and($institution->fresh()->is_public)->toBeFalse()
        ->and($actor->can('update', $institution->fresh()))->toBeTrue();
    $this->get(route('contacts.institution', ['subdomain' => 'www', 'lang' => 'lt', 'institution' => $institution->id]))->assertNotFound();
    $this->get($institution->publicUrl('lt'))->assertNotFound();
});

test('payload operations refuse archived parents even for a historical term', function (): void {
    $actor = makeAdminUser();
    $member = User::factory()->create();
    $open = Institution::factory()->create();
    $archived = Institution::factory()->create();
    $closedDuty = Duty::factory()->for($archived)->create();
    $duty = Duty::factory()->for($open)->create();
    $meeting = Meeting::factory()->create(['start_time' => today()->subWeek()]);
    $meeting->institutions()->attach($open);
    $cadence = Cadence::factory()->create();
    $startRecord = $open->cadenceStarts()->create(['cadence_id' => $cadence->id, 'date' => $cadence->start_date]);
    $archived->forceFill(['archived_at' => now()])->save();

    $dutyInput = ['name' => ['lt' => 'Pareigybė'], 'institution_id' => $archived->id, 'contacts_grouping' => 'none'];
    $start = today()->subYear()->toDateString();
    $end = today()->subMonth()->toDateString();
    $termInput = ['user_id' => $member->id, 'start_date' => $start, 'end_date' => $end];

    asUser($actor)->post(route('duties.store'), $dutyInput)->assertSessionHasErrors('institution_id');
    asUser($actor)->patch(route('duties.update', $duty), $dutyInput)->assertSessionHasErrors('institution_id');
    asUser($actor)->post(route('meetings.store'), ['institution_id' => $archived->id, 'start_time' => $start])->assertSessionHasErrors('institution_id');
    asUser($actor)->post(route('meetings.institutions.attach', $meeting), ['institution_id' => $archived->id])->assertSessionHasErrors('institution_id');
    asUser($actor)->post(route('dutiables.store'), [...$termInput, 'duty_id' => $closedDuty->id])->assertForbidden();
    asUser($actor)->post(route('duties.batchUpdateUsers', $closedDuty), ['user_changes' => [[...$termInput, 'action' => 'add']]])->assertForbidden();
    asUser($actor)->post(route('tasks.store'), [
        'taskable_id' => $archived->id, 'taskable_type' => $archived->getMorphClass(),
        'name' => 'Užduotis', 'due_date' => now()->addDay()->getTimestampMs(),
    ])->assertForbidden();
    asUser($actor)->getJson(route('api.v1.admin.comments.index', ['commentableType' => 'institution', 'commentableId' => $archived->id]))
        ->assertOk()->assertJsonPath('meta.me.can_comment', false);
    asUser($actor)->postJson(route('api.v1.admin.comments.store', ['commentableType' => 'institution', 'commentableId' => $archived->id]),
        ['body' => '<p>Pastaba</p>'])->assertForbidden();
    asUser($actor)->post(route('fileableFiles.store', ['type' => 'Institution', 'id' => $archived->id]),
        ['files' => [['file' => UploadedFile::fake()->create('record.pdf'), 'type' => FileableFile::TYPE_OTHER, 'date' => $start]]])->assertForbidden();
    asUser($actor)->post(route('institutions.cadenceStarts.store', $archived), [
        'cadence_id' => $cadence->id, 'date' => $start,
    ])->assertForbidden();
    asUser($actor)->patch(route('institutions.cadenceStarts.update', [$archived, $startRecord]), [
        'cadence_id' => $cadence->id, 'date' => $start,
    ])->assertNotFound();
    asUser($actor)->post(route('institutions.links.store', $open), [
        'other_institution_id' => $archived->id, 'direction' => 'outgoing', 'kind' => 'related', 'mutual' => false,
    ])->assertSessionHasErrors('other_institution_id');
    asUser($actor)->post(route('institutions.reorderDuties'), ['duties' => [['id' => $closedDuty->id, 'order' => 999]]])->assertForbidden();
    asUser($actor)->put(route('institutions.secretaries.update', $archived), ['cadence_id' => $cadence->id, 'user_ids' => [$member->id]])->assertForbidden();

    expect($archived->duties()->pluck('id')->all())->toBe([$closedDuty->id])
        ->and($closedDuty->dutiables()->exists())->toBeFalse()
        ->and($archived->meetings()->exists())->toBeFalse()
        ->and($archived->tasks()->exists())->toBeFalse()
        ->and($archived->cadenceStarts()->exists())->toBeFalse()
        ->and($archived->secretaries()->exists())->toBeFalse()
        ->and(Comment::whereMorphedTo('commentable', $archived)->exists())->toBeFalse()
        ->and(FileableFile::whereMorphedTo('fileable', $archived)->exists())->toBeFalse()
        ->and(InstitutionLink::where('target_institution_id', $archived->id)->exists())->toBeFalse()
        ->and($duty->fresh()->institution_id)->toBe($open->id)
        ->and($startRecord->fresh()->institution_id)->toBe($open->id);
});

test('a record loaded without its archive columns is still recognised as archived', function (): void {
    $institution = Institution::factory()->create();
    $duty = Duty::factory()->for($institution)->create();
    $institution->forceFill(['archived_at' => now()])->save();

    expect(Institution::query()->select('id', 'name')->findOrFail($institution->id)->isArchived())->toBeTrue()
        ->and(Duty::query()->select('id', 'name')->findOrFail($duty->id)->isArchived())->toBeTrue()
        ->and(Institution::query()->select('id', 'name')->findOrFail($institution->id)->toArray())->not->toHaveKeys(['is_active', 'is_archived']);
});

test('an emailed activity question cannot write to an archived institution', function (): void {
    $institution = Institution::factory()->create();
    $question = InstitutionActivityRequest::factory()->create([
        'institution_id' => $institution->id, 'recipient_id' => User::factory()->create()->id, 'period_start' => today()->subMonth(),
    ]);
    $institution->forceFill(['archived_at' => now()])->save();

    $this->get($question->answerUrl())->assertOk()->assertViewIs('activity-answers.unavailable');
    app(AnswerInstitutionActivityRequest::class)->execute($question, InstitutionActivityAnswer::NotMet);

    expect($question->fresh()->answered_at)->toBeNull()
        ->and($institution->checkIns()->exists())->toBeFalse();
});

test('an archived institution cannot be added to or taken out of a type', function (): void {
    $archived = Institution::factory()->archived()->create();
    $open = Institution::factory()->create();
    $type = InstitutionType::factory()->create();
    $type->institutions()->attach($archived);
    $sync = fn (InstitutionType $type, array $ids) => asUser(makeAdminUser())->put(route('institutionTypes.models.sync', $type), ['models' => $ids]);

    $sync($type, [])->assertForbidden();
    $sync(InstitutionType::factory()->create(), [$archived->id])->assertForbidden();
    $sync($type, [$archived->id, $open->id])->assertSessionHasNoErrors();

    expect($type->institutions()->pluck('institutions.id')->all())->toEqualCanonicalizing([$archived->id, $open->id]);
});

test('a trashed parent still locks what belongs to it', function (): void {
    $institution = Institution::factory()->archived()->create();
    $task = Task::factory()->for($institution, 'taskable')->completed()->create();
    $checkIn = InstitutionCheckIn::factory()->for($institution)->create();
    $institution->delete();

    expect(ArchiveLock::blocks($task->fresh()))->toBeTrue()
        ->and(ArchiveLock::blocks($checkIn->fresh()))->toBeTrue();
});

test('a merge stops when a duty was archived after the request was checked', function (): void {
    $kept = Duty::factory()->create();
    $source = Duty::factory()->create();
    Duty::query()->whereKey($source->id)->update(['archived_at' => now()]);

    expect(fn () => MergeDuties::execute($kept, collect([$source]), makeAdminUser()))->toThrow(AuthorizationException::class)
        ->and(Duty::query()->whereKey($source->id)->exists())->toBeTrue();
});
