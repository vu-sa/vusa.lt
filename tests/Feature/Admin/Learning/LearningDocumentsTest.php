<?php

use App\Enums\DocumentStatus;
use App\Enums\LearningProgressStatus;
use App\Enums\LearningStepKind;
use App\Models\Document;
use App\Models\KnowledgeItem;
use App\Models\KnowledgeSection;
use App\Models\LearningProgress;
use App\Models\LearningStep;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

test('the former reading list and its old wiki views redirect permanently to the learning path', function (string $route, array $parameters): void {
    asUser(makeUser(Tenant::query()->firstOrFail()))->get(route($route, $parameters))
        ->assertStatus(301)->assertRedirect(route('learningPath.show'));
})->with([
    ['knowledgeBase.mine', []],
    ['knowledgeBase.show', ['view' => 'importance']],
    ['knowledgeBase.show', ['view' => 'sections']],
    ['knowledgeBase.show', ['view' => 'mine']],
]);

test('wiki separates self-learned articles from path progress and marks completed active articles in both indexes', function (): void {
    $this->freezeSecond();
    $user = makeUser(Tenant::query()->firstOrFail());
    $otherUser = makeUser(Tenant::query()->firstOrFail());
    $selfLearned = KnowledgeItem::factory()->withoutAudiences()->create();
    $pathDone = KnowledgeItem::factory()->create();
    $pathSkipped = KnowledgeItem::factory()->create();
    KnowledgeItem::factory()->create();
    $inactive = KnowledgeItem::factory()->withoutAudiences()->create(['is_active' => false]);
    $otherUsersArticle = KnowledgeItem::factory()->withoutAudiences()->create();
    foreach ([$selfLearned, $pathDone, $inactive] as $item) {
        $item->progress()->create(['user_id' => $user->id, 'status' => 'done', 'completed_at' => now()]);
    }
    $pathSkipped->progress()->create(['user_id' => $user->id, 'status' => 'skipped', 'completed_at' => now()]);
    $otherUsersArticle->progress()->create(['user_id' => $otherUser->id, 'status' => 'done', 'completed_at' => now()]);
    $step = LearningStep::factory()->create(['id' => $otherUsersArticle->id]);
    $step->progress()->create(['user_id' => $user->id, 'status' => 'done', 'completed_at' => now()]);
    $doneIds = collect([$selfLearned->id, $pathDone->id])->sort()->values()->all();

    asUser($user)->get(route('learningPath.show'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('reading.selfLearned', 1)
        ->where('reading.selfLearned.0.id', $selfLearned->id)
        ->where('reading.selfLearned.0.importance', null)
        ->where('reading.selfLearned.0.state', 'done')
        ->where('reading.selfLearned.0.skippable', false)
        ->where('reading.selfLearned.0.completedAt', now()->toIso8601String())
        ->whereType('reading.selfLearned.0.title', 'string')
        ->whereType('reading.selfLearned.0.insightsCount', 'integer')
        ->has('reading.items', 3));
    asUser($user)->get(route('knowledgeBase.show'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('reading', ['done' => 2, 'total' => 3])
        ->where('doneIds', fn ($ids): bool => $ids->sort()->values()->all() === $doneIds));
    asUser($user)->get(route('knowledgeItems.alphabet'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('doneIds', fn ($ids): bool => $ids->sort()->values()->all() === $doneIds));
});

test('self-learned articles are ordered by latest completion with their section and source payloads', function (): void {
    $this->freezeSecond();
    $user = makeUser(Tenant::query()->firstOrFail());
    $section = KnowledgeSection::factory()->create();
    $older = KnowledgeItem::factory()->withoutAudiences()->create();
    $newer = KnowledgeItem::factory()->withoutAudiences()->create(['knowledge_section_id' => $section->id]);
    $newer->sources()->create(['locale' => 'lt', 'url' => 'https://example.test/self-learning']);
    $older->progress()->create(['user_id' => $user->id, 'status' => 'done', 'completed_at' => now()->subDay()]);
    $newer->progress()->create(['user_id' => $user->id, 'status' => 'done', 'completed_at' => now()]);

    asUser($user)->get(route('learningPath.show'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('reading.selfLearned', 2)
        ->where('reading.selfLearned.0.id', $newer->id)
        ->where('reading.selfLearned.1.id', $older->id)
        ->where('reading.selfLearned.0.section.id', $section->id)
        ->where('reading.selfLearned.0.source.url', 'https://example.test/self-learning'));
});

test('documents contains only knowledge in the members resolved path with progress and sources', function (): void {
    $this->freezeTime();
    $member = makeUser(Tenant::query()->firstOrFail());
    LearningStep::query()->update(['is_active' => false]);
    $document = Document::factory()->create(['status' => DocumentStatus::Published, 'anonymous_url' => 'https://example.test/guide', 'sharepoint_modified_at' => null]);
    $knowledge = KnowledgeItem::factory()->create();
    $knowledge->sources()->create(['locale' => 'lt', 'document_id' => $document->id]);
    LearningProgress::factory()->for($member)->create([
        'progressable_type' => $knowledge->getMorphClass(), 'progressable_id' => $knowledge->id, 'status' => LearningProgressStatus::Done, 'completed_at' => now(),
    ]);
    LearningStep::factory()->create(['kind' => LearningStepKind::Action]);
    KnowledgeItem::factory()->forTenant(Tenant::factory()->create())->create();
    KnowledgeItem::factory()->create(['is_active' => false]);

    asUser($member)->get(route('learningPath.show'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Admin/Learning/ShowLearningPath')
        ->has('reading.items', 1)
        ->where('reading.items.0.id', $knowledge->id)
        ->whereType('reading.items.0.audienceLabel', 'string')
        ->whereType('reading.items.0.title', 'string')
        ->whereType('reading.items.0.description', 'string')
        ->where('reading.items.0.state', 'done')
        ->where('reading.items.0.source.url', route('documents.show', $document))
        ->missing('learningNavigation'));
});

test('hidden sources open through the knowledge item and the path can be empty', function (): void {
    $member = makeUser(Tenant::query()->firstOrFail());
    LearningStep::query()->update(['is_active' => false]);
    $hidden = Document::factory()->create(['status' => DocumentStatus::Hidden, 'anonymous_url' => null]);
    $step = KnowledgeItem::factory()->create();
    $step->sources()->create(['locale' => 'lt', 'document_id' => $hidden->id]);

    asUser($member)->get(route('learningPath.show'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('reading.items', 1)->where('reading.items.0.source.url', route('knowledgeItems.openSource', $step))->where('reading.items.0.source.private', true));

    $step->update(['is_active' => false]);
    asUser($member)->get(route('learningPath.show'))->assertOk()->assertInertia(fn (Assert $page) => $page->where('reading.items', []));
});

test('reading payload carries each documents section', function (): void {
    $member = makeUser(Tenant::query()->firstOrFail());
    LearningStep::query()->update(['is_active' => false]);
    $section = KnowledgeSection::factory()->create(['order' => 4]);
    $document = KnowledgeItem::factory()->create(['knowledge_section_id' => $section->id]);
    $ungrouped = KnowledgeItem::factory()->create();
    $response = asUser($member)->get(route('learningPath.show'))->assertOk();
    $props = $response->viewData('page')['props'];

    $documents = collect($props['reading']['items'])->keyBy('id');
    expect($documents[$document->id]['section'])->toBe(['id' => $section->id, 'title' => 'Įvadiniai mokymai'])
        ->and($documents[$ungrouped->id]['section'])->toBeNull();
});

test('updated source clears learned marks across wiki views and off-path records', function (): void {
    $this->freezeSecond();
    $user = makeUser(Tenant::query()->firstOrFail());
    foreach ([true, false] as $inPath) {
        $item = $inPath ? KnowledgeItem::factory()->create() : KnowledgeItem::factory()->withoutAudiences()->create();
        $document = Document::factory()->create(['sharepoint_modified_at' => now()]);
        $item->sources()->create(['locale' => 'lt', 'document_id' => $document->id]);
        $item->progress()->create(['user_id' => $user->id, 'status' => 'done', 'completed_at' => now()->subDay()]);
        asUser($user)->get(route('knowledgeItems.show', $item))->assertOk()->assertInertia(fn (Assert $page) => $page->where('item.state', 'updated'));
    }
    asUser($user)->get(route('knowledgeBase.show'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('doneIds', [])->where('reading', ['done' => 0, 'total' => 1]));
    asUser($user)->get(route('knowledgeItems.alphabet'))->assertOk()->assertInertia(fn (Assert $page) => $page->where('doneIds', []));
    asUser($user)->get(route('learningPath.show'))->assertOk()->assertInertia(fn (Assert $page) => $page->where('reading.selfLearned', []));
});
