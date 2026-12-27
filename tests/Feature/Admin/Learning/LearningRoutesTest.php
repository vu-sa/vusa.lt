<?php

use App\Models\KnowledgeItem;
use App\Models\LearningStep;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

test('members can open learning pages with their typed payloads', function (string $routeName, string $component, string $prop): void {
    $user = makeUser(Tenant::query()->firstOrFail());
    asUser($user)->get(route($routeName))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component($component)->has($prop)->missing('canSeeReps')->missing('learningNavigation'));
})->with([
    'path' => ['learningPath.show', 'Admin/Learning/ShowLearningPath', 'path.stages'],
    'documents' => ['knowledgeBase.show', 'Admin/Knowledge/ShowKnowledgeBase', 'knowledge'],
    'articles for you' => ['knowledgeBase.mine', 'Admin/Knowledge/ShowKnowledgeForYou', 'knowledge'],
    'alphabet' => ['knowledgeItems.alphabet', 'Admin/Knowledge/IndexKnowledgeAlphabet', 'index'],
]);

test('a member can open a library step and its presenter contract', function (): void {
    $user = makeUser(Tenant::query()->firstOrFail());
    $step = LearningStep::factory()->create();
    asUser($user)->get(route('learningSteps.show', $step))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Admin/Learning/ShowLearningStep')->has('coordinators')->where('step.id', $step->id)
        ->whereType('step.title', 'string')->missing('step.insightsCount')->missing('step.source'));
});

test('members without step rights receive a direct 403 for the step editor', function (): void {
    $user = makeUser(Tenant::query()->firstOrFail());
    asUser($user)->get(route('learningSteps.create'))->assertForbidden();
});

test('an article record exposes its abbreviation, summary and the members own progress eligibility', function (): void {
    $user = makeUser(Tenant::query()->firstOrFail());
    $item = KnowledgeItem::factory()->create([
        'reviewed_at' => '2026-11-01',
        'abbreviation' => ['lt' => 'SKVC', 'en' => 'SKVC'],
        'summary' => ['lt' => 'Vertina studijų kryptis.', 'en' => 'Assesses study fields.'],
    ]);

    asUser($user)->get(route('knowledgeItems.show', $item))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('inPath', true)
        ->where('item.reviewedAt', '2026-11-01')
        ->where('item.abbreviation', 'SKVC')
        ->where('item.summary', 'Vertina studijų kryptis.')
        ->has('linkedPages')->has('related')->has('subjects'));
});

test('a step description previews the wiki articles it links to', function (): void {
    $user = makeUser(Tenant::query()->firstOrFail());
    $article = KnowledgeItem::factory()->withoutAudiences()->create(['summary' => ['lt' => 'Trumpai.', 'en' => 'Briefly.']]);
    $step = LearningStep::factory()->create(['description' => ['lt' => '<p><a href="/x" data-knowledge-id="'.$article->id.'">Straipsnis</a></p>', 'en' => '']]);

    asUser($user)->get(route('learningSteps.show', $step))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where("linkedPages.{$article->id}.summary", 'Trumpai.'));
});

test('library records outside a members path do not offer personal progress', function (): void {
    $user = makeUser(Tenant::query()->firstOrFail());
    $step = LearningStep::factory()->forTenant(Tenant::factory()->create())->create();
    asUser($user)->get(route('learningSteps.show', $step))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('inPath', false)->where('step.reviewedAt', null));
});

test('the former Wiki map redirects permanently to the alphabetical index', function (): void {
    asUser(makeUser(Tenant::query()->firstOrFail()))->get(route('knowledgeBase.graph'))
        ->assertStatus(301)->assertRedirect(route('knowledgeItems.alphabet'));
});
