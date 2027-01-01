<?php

use App\Enums\ApprovalDecision;
use App\Enums\NotificationType;
use App\Enums\ResponsibilityPurpose;
use App\Enums\SurveyQuestionType;
use App\Enums\SurveyStatus;
use App\Events\ApprovalRequested;
use App\Jobs\PublishSurveyToLimeSurveyJob;
use App\Jobs\ReconcileReservationReviews;
use App\Models\Role;
use App\Models\Survey;
use App\Models\SurveyQuestion;
use App\Models\SurveySection;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\ApprovalRequestedNotification;
use App\Services\ApprovalService;
use App\Services\Notifications\NotificationAudience;
use App\Tasks\Enums\ActionType;
use App\Tasks\Synchronizers\ReservationReviewTaskSynchronizer;
use App\Tasks\Synchronizers\SurveyReviewTaskSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

function makeSurveySubmitter(Tenant $tenant): User
{
    $user = makeUser($tenant);
    $role = Role::firstOrCreate(['name' => 'Survey submitter', 'guard_name' => 'web']);
    $role->syncPermissions(['surveys.read.padalinys', 'surveys.update.padalinys']);
    $user->current_duties()->firstOrFail()->assignRole($role);

    return $user;
}

function makeSurveyApprover(Tenant $tenant): User
{
    $user = makeUser($tenant);
    grantPurpose($user->current_duties()->firstOrFail(), ResponsibilityPurpose::SurveyApproval);

    return $user;
}

beforeEach(function (): void {
    Queue::fake();
    Notification::fake();
    $this->tenant = Tenant::query()->firstOrFail();
    $this->survey = Survey::factory()->for($this->tenant)->create();
    SurveyQuestion::factory()->for($this->survey)->create();
    $this->approvals = app(ApprovalService::class);
});

test('submitting creates a review task and notifies the current approver', function (): void {
    $submitter = makeSurveySubmitter($this->tenant);
    $approver = makeSurveyApprover($this->tenant);
    $foreignApprover = makeSurveyApprover(Tenant::factory()->create());
    $futureApprover = makeSurveyApprover($this->tenant);
    $futureApprover->dutiables()->firstOrFail()->update(['start_date' => today()->addDay()]);

    asUser($submitter)->post(route('surveys.requestApproval', $this->survey), ['revision' => $this->survey->fresh()->content_revision])
        ->assertRedirect()->assertSessionHas('success');

    $survey = $this->survey->fresh();
    $task = $survey->tasks()->sole();

    expect($survey->status)->toBe(SurveyStatus::PendingApproval)
        ->and($survey->submission)->toBe(1)
        ->and($survey->submitted_by_id)->toBe($submitter->id)
        ->and($survey->getApprovalFlow())->toBeNull()
        ->and($task->taskable_type)->toBe('survey')
        ->and($task->action_type)->toBe(ActionType::Approval)
        ->and($task->users->modelKeys())->toBe([$approver->id])
        ->and(app(NotificationAudience::class)->canReceive($approver, NotificationType::ApprovalRequested))->toBeTrue();

    Notification::assertSentTo($approver, ApprovalRequestedNotification::class,
        fn (ApprovalRequestedNotification $notification): bool => $notification->modelClass() === 'SURVEY'
            && $notification->url() === route('surveys.show', $survey));
    Notification::assertNotSentTo([$submitter, $futureApprover, $foreignApprover], ApprovalRequestedNotification::class);

    asUser($approver)->get(route('surveys.show', $survey))->assertOk();
});

test('an open survey review follows the current purpose holder into their task list and home queue', function (): void {
    $this->freezeTime();
    Bus::fake([ReconcileReservationReviews::class]);
    $submitter = makeSurveySubmitter($this->tenant);
    $original = makeSurveyApprover($this->tenant);
    $replacement = makeUser($this->tenant);
    $reviewDuty = $original->current_duties()->firstOrFail();
    $replacement->dutiables()->create(['duty_id' => $reviewDuty->id, 'start_date' => today()->addDay()]);
    asUser($submitter)->post(route('surveys.requestApproval', $this->survey), ['revision' => $this->survey->fresh()->content_revision])->assertSessionHas('success');
    $task = $this->survey->tasks()->sole();

    $original->dutiables()->where('duty_id', $reviewDuty->id)->firstOrFail()
        ->update(['end_date' => today()->subDay()]);
    $replacement->dutiables()->where('duty_id', $reviewDuty->id)->firstOrFail()
        ->update(['start_date' => today()]);

    Bus::assertDispatched(ReconcileReservationReviews::class, fn (ReconcileReservationReviews $job): bool => $job->afterCommit === true);
    (new ReconcileReservationReviews)->handle(app(ReservationReviewTaskSynchronizer::class));

    expect($this->survey->tasks()->sole()->id)->toBe($task->id)
        ->and($task->fresh()->users->modelKeys())->toBe([$replacement->id]);

    asUser($replacement)->get(route('tasks.index', ['item' => $task->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('linkedTask.taskable_type', 'survey')
            ->where('linkedTask.taskable_id', $this->survey->id)
            ->where('linkedTask.taskable.name', $this->survey->name));
    asUser($replacement)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('upcomingTasks.0.taskable_type', 'survey')
            ->where('upcomingTasks.0.taskable_id', $this->survey->id));
    asUser($replacement)->get(route('surveys.show', $this->survey))->assertOk();
    asUser($original)->get(route('surveys.show', $this->survey))->assertForbidden();
});

test('the survey page names who can decide, leaving out the author and the submitter', function (): void {
    $author = makeSurveySubmitter($this->tenant);
    $colleague = makeSurveySubmitter($this->tenant);
    $approver = makeSurveyApprover($this->tenant);
    makeSurveyApprover(Tenant::factory()->create());
    foreach ([$author, $colleague] as $user) {
        grantPurpose($user->current_duties()->firstOrFail(), ResponsibilityPurpose::SurveyApproval);
    }
    $this->survey->forceFill(['created_by_id' => $author->id])->save();

    $shows = fn (User $viewer, array $expected) => asUser($viewer)->get(route('surveys.show', $this->survey))
        ->assertInertia(fn (Assert $page) => $page->where(
            'survey.approvers',
            fn ($approvers): bool => collect($approvers)->pluck('id')->sort()->values()->all() === collect($expected)->pluck('id')->sort()->values()->all(),
        ));

    $shows($author, [$colleague, $approver]);
    $shows($colleague, [$approver]);

    asUser($colleague)->post(route('surveys.requestApproval', $this->survey), ['revision' => $this->survey->fresh()->content_revision])->assertSessionHas('success');
    $shows($author, [$approver]);

    $this->survey->fresh()->forceFill(['status' => SurveyStatus::Approved])->save();
    asUser($author)->get(route('surveys.show', $this->survey))
        ->assertInertia(fn (Assert $page) => $page->where('survey.approvers', null));
});

test('a survey without questions cannot be submitted', function (): void {
    Event::fake([ApprovalRequested::class]);
    makeSurveyApprover($this->tenant);
    $empty = Survey::factory()->for($this->tenant)->create();

    asUser(makeSurveySubmitter($this->tenant))->post(route('surveys.requestApproval', $empty), ['revision' => $empty->fresh()->content_revision])
        ->assertRedirect()->assertSessionHas('error', __('surveys.flash.empty_sections', ['sections' => $empty->sections()->sole()->title]));

    expect($empty->fresh()->status)->toBe(SurveyStatus::Draft);
    Event::assertNotDispatched(ApprovalRequested::class);
});

test('a survey cannot be submitted when its author and submitter are the only local approvers', function (): void {
    Event::fake([ApprovalRequested::class]);
    $author = makeSurveyApprover($this->tenant);
    $submitter = makeSurveySubmitter($this->tenant);
    grantPurpose($submitter->current_duties()->firstOrFail(), ResponsibilityPurpose::SurveyApproval);
    makeSurveyApprover(Tenant::factory()->create());
    $this->survey->createdBy()->associate($author)->save();

    asUser($submitter)->post(route('surveys.requestApproval', $this->survey), ['revision' => $this->survey->fresh()->content_revision])
        ->assertRedirect()->assertSessionHas('error', __('surveys.flash.no_approver'));

    expect($this->survey->fresh()->status)->toBe(SurveyStatus::Draft)
        ->and($this->survey->fresh()->submitted_by_id)->toBeNull();
    Event::assertNotDispatched(ApprovalRequested::class);
});

test('approving queues publishing after commit and only records one decision', function (): void {
    $approver = makeSurveyApprover($this->tenant);
    $secondApprover = makeSurveyApprover($this->tenant);
    $this->survey->forceFill(['status' => SurveyStatus::PendingApproval])->save();
    $staleSurvey = $this->survey->fresh();

    $decision = $this->approvals->approve($this->survey, $approver, ApprovalDecision::Approved, submission: $this->survey->submission);

    expect($decision->approvable_type)->toBe('survey')
        ->and($this->survey->fresh()->status)->toBe(SurveyStatus::Approved)
        ->and($this->survey->fresh()->sync_status)->toBe('pending');

    expect(fn () => $this->approvals->approve($staleSurvey, $secondApprover, ApprovalDecision::Approved, submission: $staleSurvey->submission))
        ->toThrow(InvalidArgumentException::class);
    expect($this->survey->approvals()->count())->toBe(1);

    Queue::assertPushed(PublishSurveyToLimeSurveyJob::class,
        fn (PublishSurveyToLimeSurveyJob $job): bool => $job->afterCommit === true);
    Queue::assertPushed(PublishSurveyToLimeSurveyJob::class, 1);
});

test('a draft cannot receive a decision', function (): void {
    $approver = makeSurveyApprover($this->tenant);

    expect(fn () => $this->approvals->approve($this->survey, $approver, ApprovalDecision::Approved, submission: $this->survey->submission))
        ->toThrow(InvalidArgumentException::class);
    expect($this->survey->approvals()->exists())->toBeFalse();
});

test('the author, the submitter and a plain editor cannot decide', function (): void {
    $author = makeSurveyApprover($this->tenant);
    $submitter = makeSurveyApprover($this->tenant);
    $reader = makeSurveySubmitter($this->tenant);
    makeSurveyApprover($this->tenant);

    $this->survey->forceFill([
        'status' => SurveyStatus::PendingApproval,
        'created_by_id' => $author->id,
        'submitted_by_id' => $submitter->id,
    ])->save();

    foreach ([$author, $submitter, $reader] as $actor) {
        expect(fn () => $this->approvals->approve($this->survey, $actor, ApprovalDecision::Approved, submission: $this->survey->submission))
            ->toThrow(InvalidArgumentException::class);
    }

    expect($this->survey->approvals()->exists())->toBeFalse();
    Queue::assertNotPushed(PublishSurveyToLimeSurveyJob::class);
});

test('a super admin can submit with nobody to ask and approve their own survey', function (): void {
    $admin = makeAdminUser($this->tenant);
    $this->survey->forceFill(['created_by_id' => $admin->id])->save();

    asUser($admin)->post(route('surveys.requestApproval', $this->survey), ['revision' => $this->survey->fresh()->content_revision])->assertSessionHas('success');
    asUser($admin)->post(route('approvals.store'), [
        'approvable_type' => 'survey',
        'approvable_id' => $this->survey->id,
        'decision' => 'approved',
        'submission' => 1,
    ])->assertSessionHas('success');

    expect($this->survey->fresh()->status)->toBe(SurveyStatus::Approved);
    Queue::assertPushed(PublishSurveyToLimeSurveyJob::class, 1);
});

test('super admins are never asked to review', function (): void {
    $admin = makeAdminUser($this->tenant);
    $approver = makeSurveyApprover($this->tenant);

    asUser(makeSurveySubmitter($this->tenant))->post(route('surveys.requestApproval', $this->survey), ['revision' => $this->survey->fresh()->content_revision])->assertSessionHas('success');

    expect($this->survey->tasks()->sole()->users->modelKeys())->toBe([$approver->id]);
    Notification::assertNotSentTo($admin, ApprovalRequestedNotification::class);
});

test('reconciling a survey nobody can be asked about creates no empty task', function (): void {
    $this->survey->forceFill(['status' => SurveyStatus::PendingApproval])->save();

    app(SurveyReviewTaskSynchronizer::class)->reconcileAll();

    expect($this->survey->tasks()->exists())->toBeFalse();
});

test('the history shows the questions, the submission and the decision with who made them', function (): void {
    $submitter = makeSurveySubmitter($this->tenant);
    $approver = makeSurveyApprover($this->tenant);
    $payload = ['revision' => 0, 'sections' => [[
        'id' => $this->survey->sections()->sole()->id,
        'key' => 'group',
        'title' => ['lt' => 'Grupė'],
        'next' => ['type' => 'end'],
        'decides_by' => null,
        'branches' => [],
        'questions' => [['key' => 'first', 'title' => 'K1', 'type' => 'short_text', 'question' => ['lt' => 'Pirma versija?']]],
    ]]];

    asUser($submitter)->put(route('surveys.syncQuestions', $this->survey), $payload)->assertSessionHasNoErrors();
    $payload['revision'] = 1;
    $payload['sections'][0]['questions'][0]['id'] = $this->survey->questions()->sole()->id;
    asUser($submitter)->put(route('surveys.syncQuestions', $this->survey), $payload)->assertSessionHasNoErrors();
    asUser($submitter)->post(route('surveys.requestApproval', $this->survey), ['revision' => $this->survey->fresh()->content_revision]);
    asUser($approver)->post(route('approvals.store'), [
        'approvable_type' => 'survey', 'approvable_id' => $this->survey->id, 'decision' => 'approved', 'submission' => 1,
    ])->assertSessionHas('success');

    $items = collect(asUser($submitter)->getJson(route('api.v1.admin.activityLog.index', ['subjectType' => 'survey', 'subjectId' => $this->survey->id]))
        ->assertOk()->json('data'));
    $changes = $items->flatMap(fn (array $item): array => array_map(
        fn (array $change): array => [...$change, 'causer' => $item['causer']['id'] ?? null],
        $item['changes'],
    ));

    expect($changes->where('key', 'questions'))->toHaveCount(1)
        ->and($changes->firstWhere('key', 'questions')['new_display'])->toContain('Grupė', 'Pirma versija?', 'apklausos pabaiga')
        ->and($changes->firstWhere('key', 'questions')['causer'])->toBe($submitter->id)
        ->and($changes->where('key', 'status')->pluck('causer', 'new_display')->all())->toBe([
            'Patvirtinta' => $approver->id,
            'Laukia patvirtinimo' => $submitter->id,
        ]);
});

test('a reviewer can only decide on surveys individually', function (string $endpoint, array $decision): void {
    $approver = makeSurveyApprover($this->tenant);
    $this->survey->forceFill(['status' => SurveyStatus::PendingApproval])->save();

    asUser($approver)->post(route($endpoint), [
        'approvable_type' => 'survey',
        'approvable_ids' => [$this->survey->id],
        ...$decision,
    ])->assertRedirect()->assertSessionHas('error', __('surveys.flash.single_decision_only'));

    expect($this->survey->approvals()->exists())->toBeFalse();
})->with([
    'bulk' => ['approvals.bulkStore', ['decision' => 'rejected']],
    'resolve' => ['approvals.resolve', []],
]);

test('a decision requires the current submission even after the author resubmits', function (): void {
    $author = makeSurveySubmitter($this->tenant);
    $firstReviewer = makeSurveyApprover($this->tenant);
    $secondReviewer = makeSurveyApprover($this->tenant);
    $this->survey->createdBy()->associate($author)->save();
    $target = ['approvable_type' => 'survey', 'approvable_id' => $this->survey->id];

    asUser($author)->post(route('surveys.requestApproval', $this->survey), ['revision' => $this->survey->fresh()->content_revision])->assertSessionHas('success');
    asUser($firstReviewer)->get(route('surveys.show', $this->survey))
        ->assertInertia(fn (Assert $page) => $page->where('survey.submission', 1));
    asUser($secondReviewer)->post(route('approvals.store'), $target + ['decision' => 'rejected', 'submission' => 1])
        ->assertSessionHas('success');
    asUser($author)->post(route('surveys.requestApproval', $this->survey), ['revision' => $this->survey->fresh()->content_revision])->assertSessionHas('success');

    asUser($firstReviewer)->post(route('approvals.store'), $target + ['decision' => 'approved', 'submission' => 1])
        ->assertSessionHas('error', __('surveys.flash.stale_submission'));
    asUser($firstReviewer)->post(route('approvals.store'), $target + ['decision' => 'approved'])
        ->assertSessionHas('error', __('surveys.flash.stale_submission'));

    expect($this->survey->fresh()->status)->toBe(SurveyStatus::PendingApproval)
        ->and($this->survey->fresh()->submission)->toBe(2)
        ->and($this->survey->approvals()->count())->toBe(1);
    Queue::assertNotPushed(PublishSurveyToLimeSurveyJob::class);
});

test('resubmission clears the earlier decision and the same approver may review again', function (
    ApprovalDecision $decision,
    SurveyStatus $afterDecision,
): void {
    $approver = makeSurveyApprover($this->tenant);
    $submitter = makeSurveySubmitter($this->tenant);

    asUser($submitter)->post(route('surveys.requestApproval', $this->survey), ['revision' => $this->survey->fresh()->content_revision])->assertSessionHas('success');
    $earlier = $this->approvals->approve($this->survey, $approver, $decision, submission: 1);

    expect($this->survey->fresh()->status)->toBe($afterDecision)
        ->and($this->survey->fresh()->isEditable())->toBeTrue()
        ->and($this->survey->tasks()->sole()->completed_at)->not->toBeNull();
    Queue::assertNotPushed(PublishSurveyToLimeSurveyJob::class);

    asUser($submitter)->post(route('surveys.requestApproval', $this->survey), ['revision' => $this->survey->fresh()->content_revision])->assertSessionHas('success');

    $resubmitted = $this->survey->fresh();
    $reverted = $earlier->fresh();
    expect($reverted->reverted_at)->not->toBeNull()
        ->and($reverted->reverted_by_id)->toBe($submitter->id)
        ->and($resubmitted->getFinalDecision())->toBeNull()
        ->and($resubmitted->canBeApprovedBy($approver))->toBeTrue();

    $this->approvals->approve($resubmitted, $approver, ApprovalDecision::Approved, submission: 2);

    expect($resubmitted->fresh()->status)->toBe(SurveyStatus::Approved)
        ->and($resubmitted->approvals()->count())->toBe(2);
})->with([
    'rejected' => [ApprovalDecision::Rejected, SurveyStatus::Rejected],
    'cancelled' => [ApprovalDecision::Cancelled, SurveyStatus::Draft],
]);

test('a survey reader also sees reviews they can decide in another unit', function (): void {
    $reader = makeSurveySubmitter($this->tenant);
    $reviewTenant = Tenant::factory()->create();
    grantPurpose($reader->current_duties()->firstOrFail(), ResponsibilityPurpose::SurveyApproval, $reviewTenant);
    $review = Survey::factory()->for($reviewTenant)->pendingApproval()->create();
    Survey::factory()->for($reviewTenant)->pendingApproval()->create(['created_by_id' => $reader->id]);
    Survey::factory()->for($reviewTenant)->create();

    asUser($reader)->get(route('surveys.index'))
        ->assertInertia(fn ($page) => $page
            ->has('surveys.data', 2)
            ->where('surveys.data', fn ($rows) => collect($rows)->pluck('id')->contains($review->id)));
});

test('submitting names sections that have no questions or cannot be reached', function (): void {
    $submitter = makeSurveySubmitter($this->tenant);
    makeSurveyApprover($this->tenant);
    $first = $this->survey->sections()->sole();
    $first->update(['ends_survey' => true]);
    $skipped = SurveySection::factory()->for($this->survey)->create(['title' => ['lt' => 'Nepasiekiamas']]);
    SurveyQuestion::factory()->for($this->survey)->create(['survey_section_id' => $skipped->id]);
    SurveySection::factory()->for($this->survey)->create(['title' => ['lt' => 'Tuščias']]);

    asUser($submitter)->post(route('surveys.requestApproval', $this->survey), ['revision' => $this->survey->fresh()->content_revision])->assertSessionHas('error', implode(' ', [
        __('surveys.flash.empty_sections', ['sections' => 'Tuščias']),
        __('surveys.flash.unreachable_sections', ['sections' => 'Nepasiekiamas, Tuščias']),
    ]));

    expect($this->survey->fresh()->status)->toBe(SurveyStatus::Draft);
});

test('submitting rejects a relevance expression longer than LimeSurvey can store', function (): void {
    $submitter = makeSurveySubmitter($this->tenant);
    makeSurveyApprover($this->tenant);
    $options = array_map(
        fn (int $index): array => ['code' => str_repeat('A', 18).str_pad((string) $index, 2, '0', STR_PAD_LEFT), 'label' => ['lt' => 'Variantas']],
        range(0, 49),
    );
    $sources = SurveyQuestion::factory()->count(3)->ofType(SurveyQuestionType::MultipleChoice)->for($this->survey)->create(['options' => $options]);
    SurveyQuestion::factory()->for($this->survey)->create([
        'order' => 1,
        'visible_if' => [
            'match' => 'all',
            'rules' => $sources->map(fn (SurveyQuestion $question): array => ['question_id' => $question->id, 'operator' => 'answered', 'value' => null])->all(),
        ],
    ]);

    asUser($submitter)->post(route('surveys.requestApproval', $this->survey), ['revision' => $this->survey->fresh()->content_revision])
        ->assertSessionHas('error', __('surveys.flash.relevance_too_long'));

    expect($this->survey->fresh()->status)->toBe(SurveyStatus::Draft);
});
