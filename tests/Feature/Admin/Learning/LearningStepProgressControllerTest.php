<?php

use App\Enums\LearningImportance;
use App\Enums\ResponsibilityPurpose;
use App\Models\InstitutionType;
use App\Models\LearningAudience;
use App\Models\LearningProgress;
use App\Models\LearningStep;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

test('a member can tick skip and clear their own step progress', function (): void {
    $user = makeUser(Tenant::query()->firstOrFail());
    $step = LearningStep::factory()->create();
    $url = route('learningSteps.progress', $step);
    asUser($user)->from(route('learningPath.show'))->post($url, ['status' => 'done'])->assertRedirect(route('learningPath.show'));
    $this->assertDatabaseHas('learning_progress', ['user_id' => $user->id, 'progressable_type' => $step->getMorphClass(), 'progressable_id' => $step->id, 'status' => 'done']);
    asUser($user)->post($url, ['status' => 'skipped'])->assertRedirect();
    $this->assertDatabaseHas('learning_progress', ['user_id' => $user->id, 'progressable_type' => $step->getMorphClass(), 'progressable_id' => $step->id, 'status' => 'skipped']);
    asUser($user)->post($url, ['status' => null])->assertRedirect();
    $this->assertDatabaseMissing('learning_progress', ['user_id' => $user->id, 'progressable_type' => $step->getMorphClass(), 'progressable_id' => $step->id]);
});

test('skipping an essential step returns 422', function (): void {
    $user = makeUser(Tenant::query()->firstOrFail());
    $step = LearningStep::factory()->audience(['importance' => LearningImportance::Essential])->create();
    asUser($user)->postJson(route('learningSteps.progress', $step), ['status' => 'skipped'])->assertUnprocessable()->assertJsonValidationErrors('status');
    $this->assertDatabaseMissing('learning_progress', ['user_id' => $user->id, 'progressable_type' => $step->getMorphClass(), 'progressable_id' => $step->id]);
});

test('a member cannot change progress outside their path', function (): void {
    $user = makeUser(Tenant::query()->firstOrFail());
    $step = LearningStep::factory()->forTenant()->create();
    asUser($user)->post(route('learningSteps.progress', $step), ['status' => 'done'])->assertForbidden();
    $this->assertDatabaseMissing('learning_progress', ['user_id' => $user->id, 'progressable_type' => $step->getMorphClass(), 'progressable_id' => $step->id]);
});

test('meeting preparation cannot receive progress and returns 422', function (): void {
    $user = makeUser(Tenant::query()->firstOrFail());
    $duty = $user->current_or_upcoming_duties()->firstOrFail();
    $type = InstitutionType::factory()->create();
    $duty->institution->types()->attach($type);
    $step = LearningStep::factory()->meetingPrep($type)->create();
    asUser($user)->postJson(route('learningSteps.progress', $step), ['status' => 'done'])->assertUnprocessable()->assertJsonValidationErrors('status');
    $this->assertDatabaseMissing('learning_progress', ['progressable_type' => $step->getMorphClass(), 'progressable_id' => $step->id]);
});

test('skipping uses the winning audience importance rather than the first audience', function (): void {
    $user = makeUser(Tenant::query()->firstOrFail());
    $step = LearningStep::factory()->audience(['importance' => LearningImportance::Optional])->create();
    LearningAudience::factory()->for($step, 'audienceable')->create(['importance' => LearningImportance::Essential]);
    asUser($user)->postJson(route('learningSteps.progress', $step), ['status' => 'skipped'])->assertUnprocessable()->assertJsonValidationErrors('status');
    $this->assertDatabaseMissing('learning_progress', ['progressable_type' => $step->getMorphClass(), 'progressable_id' => $step->id, 'user_id' => $user->id]);
});

test('detector steps reject manual done submissions', function (): void {
    $user = makeUser(Tenant::query()->firstOrFail());
    $duty = $user->current_or_upcoming_duties()->firstOrFail();
    grantPurpose($duty, ResponsibilityPurpose::StudentRepresentation);

    $push = LearningStep::query()->where('key', 'browser_push')->firstOrFail();
    $meeting = LearningStep::query()->where('key', 'record_first_meeting')->firstOrFail();

    asUser($user)->postJson(route('learningSteps.progress', $push), ['status' => 'done'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('status');
    $this->assertDatabaseMissing('learning_progress', [
        'progressable_type' => $push->getMorphClass(),
        'progressable_id' => $push->id,
        'user_id' => $user->id,
    ]);

    // Optional detector steps can still be skipped and unskipped.
    asUser($user)->post(route('learningSteps.progress', $push), ['status' => 'skipped'])->assertRedirect();
    asUser($user)->post(route('learningSteps.progress', $push), ['status' => null])->assertRedirect();

    asUser($user)->postJson(route('learningSteps.progress', $meeting), ['status' => 'done'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('status');
    $this->assertDatabaseMissing('learning_progress', [
        'progressable_type' => $meeting->getMorphClass(),
        'progressable_id' => $meeting->id,
        'user_id' => $user->id,
    ]);

    // Persisted detector completion cannot be cleared manually either.
    LearningProgress::factory()->for($user)->create([
        'progressable_type' => $meeting->getMorphClass(),
        'progressable_id' => $meeting->id,
    ]);
    asUser($user)->postJson(route('learningSteps.progress', $meeting), ['status' => null])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('status');
});
