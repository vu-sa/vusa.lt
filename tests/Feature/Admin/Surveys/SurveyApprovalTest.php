<?php

use App\Enums\ApprovalDecision;
use App\Enums\NotificationType;
use App\Enums\ResponsibilityPurpose;
use App\Enums\SurveyStatus;
use App\Events\ApprovalRequested;
use App\Jobs\PublishSurveyToLimeSurveyJob;
use App\Models\Role;
use App\Models\Survey;
use App\Models\SurveyQuestion;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\ApprovalRequestedNotification;
use App\Services\ApprovalService;
use App\Services\Notifications\NotificationAudience;
use App\Tasks\Enums\ActionType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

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

    asUser($submitter)->post(route('surveys.requestApproval', $this->survey))
        ->assertRedirect()->assertSessionHas('success');

    $survey = $this->survey->fresh();
    $task = $survey->tasks()->sole();

    expect($survey->status)->toBe(SurveyStatus::PendingApproval)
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

test('a survey without questions cannot be submitted', function (): void {
    Event::fake([ApprovalRequested::class]);
    makeSurveyApprover($this->tenant);
    $empty = Survey::factory()->for($this->tenant)->create();

    asUser(makeSurveySubmitter($this->tenant))->post(route('surveys.requestApproval', $empty))
        ->assertRedirect()->assertSessionHas('error', __('surveys.flash.no_questions'));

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

    asUser($submitter)->post(route('surveys.requestApproval', $this->survey))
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

    $decision = $this->approvals->approve($this->survey, $approver, ApprovalDecision::Approved);

    expect($decision->approvable_type)->toBe('survey')
        ->and($this->survey->fresh()->status)->toBe(SurveyStatus::Approved)
        ->and($this->survey->fresh()->sync_status)->toBe('pending');

    expect(fn () => $this->approvals->approve($staleSurvey, $secondApprover, ApprovalDecision::Approved))
        ->toThrow(InvalidArgumentException::class);
    expect($this->survey->approvals()->count())->toBe(1);

    Queue::assertPushed(PublishSurveyToLimeSurveyJob::class,
        fn (PublishSurveyToLimeSurveyJob $job): bool => $job->afterCommit === true);
    Queue::assertPushed(PublishSurveyToLimeSurveyJob::class, 1);
});

test('a draft cannot receive a decision', function (): void {
    $approver = makeSurveyApprover($this->tenant);

    expect(fn () => $this->approvals->approve($this->survey, $approver, ApprovalDecision::Approved))
        ->toThrow(InvalidArgumentException::class);
    expect($this->survey->approvals()->exists())->toBeFalse();
});

test('the author, the submitter and an unassigned super admin cannot decide', function (): void {
    $author = makeAdminUser($this->tenant);
    $submitter = makeSurveyApprover($this->tenant);
    $unassignedAdmin = makeAdminUser($this->tenant);
    $reader = makeSurveySubmitter($this->tenant);
    grantPurpose($author->current_duties()->firstOrFail(), ResponsibilityPurpose::SurveyApproval);
    makeSurveyApprover($this->tenant);

    $this->survey->forceFill([
        'status' => SurveyStatus::PendingApproval,
        'created_by_id' => $author->id,
        'submitted_by_id' => $submitter->id,
    ])->save();

    foreach ([$author, $submitter, $unassignedAdmin, $reader] as $actor) {
        expect(fn () => $this->approvals->approve($this->survey, $actor, ApprovalDecision::Approved))
            ->toThrow(InvalidArgumentException::class);
    }

    asUser($author)->post(route('approvals.resolve'), [
        'approvable_type' => 'survey',
        'approvable_ids' => [$this->survey->id],
    ])->assertRedirect()->assertSessionHas('error');

    asUser($author)->post(route('approvals.bulkStore'), [
        'approvable_type' => 'survey',
        'approvable_ids' => [$this->survey->id],
        'decision' => 'approved',
    ])->assertRedirect()->assertSessionHas('error');

    expect($this->survey->approvals()->exists())->toBeFalse();
    Queue::assertNotPushed(PublishSurveyToLimeSurveyJob::class);
});

test('a bulk decision cannot use a different step', function (): void {
    $approver = makeSurveyApprover($this->tenant);
    $this->survey->forceFill(['status' => SurveyStatus::PendingApproval])->save();

    asUser($approver)->post(route('approvals.bulkStore'), [
        'approvable_type' => 'survey',
        'approvable_ids' => [$this->survey->id],
        'decision' => 'rejected',
        'step' => 2,
    ])->assertRedirect()->assertSessionHas('error');

    expect($this->survey->approvals()->exists())->toBeFalse();
});

test('resubmission clears the earlier decision and the same approver may review again', function (
    ApprovalDecision $decision,
    SurveyStatus $afterDecision,
): void {
    $approver = makeSurveyApprover($this->tenant);
    $submitter = makeSurveySubmitter($this->tenant);

    asUser($submitter)->post(route('surveys.requestApproval', $this->survey))->assertSessionHas('success');
    $earlier = $this->approvals->approve($this->survey, $approver, $decision);

    expect($this->survey->fresh()->status)->toBe($afterDecision)
        ->and($this->survey->fresh()->isEditable())->toBeTrue()
        ->and($this->survey->tasks()->sole()->completed_at)->not->toBeNull();
    Queue::assertNotPushed(PublishSurveyToLimeSurveyJob::class);

    asUser($submitter)->post(route('surveys.requestApproval', $this->survey))->assertSessionHas('success');

    $resubmitted = $this->survey->fresh();
    $reverted = $earlier->fresh();
    expect($reverted->reverted_at)->not->toBeNull()
        ->and($reverted->reverted_by_id)->toBe($submitter->id)
        ->and($resubmitted->getFinalDecision())->toBeNull()
        ->and($resubmitted->canBeApprovedBy($approver))->toBeTrue();

    $this->approvals->approve($resubmitted, $approver, ApprovalDecision::Approved);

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
