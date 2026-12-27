<?php

use App\Models\Activity;
use App\Models\KnowledgeItem;
use App\Models\KnowledgeSection;
use App\Models\LearningAudience;
use App\Models\LearningStep;
use App\Models\Permission;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

function historyEditor(): User
{
    $user = makeUser(Tenant::query()->firstOrFail());
    foreach (['knowledgeItems', 'learningSteps'] as $resource) {
        $user->givePermissionTo(Permission::findOrCreate("{$resource}.update.*", 'web'));
    }

    return $user;
}

function historyPayload(KnowledgeItem $item, array $overrides = []): array
{
    return [
        'kind' => $item->kind->value,
        'title' => $item->getTranslations('title') + ['en' => ''],
        'summary' => ['lt' => '<strong>Senatas</strong> – valdymo organas.', 'en' => ''],
        'description' => ['lt' => '', 'en' => ''],
        'is_active' => true,
        ...$overrides,
    ];
}

function history(User $user, string $type, string $id): array
{
    return asUser($user)->getJson(route('api.v1.admin.activityLog.index', ['subjectType' => $type, 'subjectId' => $id]))->assertOk()->json('data');
}

test('an article\'s history names the audience, source, subject and place that changed', function (): void {
    $user = historyEditor();
    $item = KnowledgeItem::factory()->create();
    LearningAudience::factory()->for($item, 'audienceable')->create(['type' => 'everyone', 'importance' => 'essential', 'stage' => null]);
    $term = KnowledgeItem::factory()->create(['title' => ['lt' => 'Senatas', 'en' => 'Senate']]);

    asUser($user)->put(route('knowledgeItems.update', $item), historyPayload($item, [
        'audiences' => [],
        'sources' => ['lt' => ['url' => 'https://vu.lt/nuostatai']],
        'structure' => [['graph' => 'vu', 'node' => 'node-senatas']],
    ]))->assertValid();
    asUser($user)->put(route('knowledgeItems.subjects.sync', $item), ['subjects' => [['type' => 'knowledge_item', 'id' => $term->id]]])->assertValid();

    $changes = collect(history($user, 'knowledgeItem', $item->id))->pluck('relation_change')->filter()->keyBy('relation');

    expect($changes['audiences']['label'])->toBe(ucfirst(__('entities.knowledgeItem.audiences')))
        ->and(array_column($changes['audiences']['detached'], 'label'))->toContain(__('learning.audience_types.everyone').' · '.__('learning.importance.essential'))
        ->and($changes['audiences']['attached'])->toBeEmpty()
        ->and($changes['sources']['attached'][0]['label'])->toBe('LT · https://vu.lt/nuostatai')
        ->and($changes['subjects']['attached'][0]['label'])->toBe('Senatas')
        ->and($changes['structure']['attached'][0]['label'])->toContain('Senatas');
});

test('saving the same subjects or structure again adds nothing to the history', function (): void {
    $user = historyEditor();
    $item = KnowledgeItem::factory()->create();
    $payload = historyPayload($item, ['structure' => [['graph' => 'vu', 'node' => null]]]);
    asUser($user)->put(route('knowledgeItems.update', $item), $payload)->assertValid();
    $count = Activity::forSubject($item)->count();

    asUser($user)->put(route('knowledgeItems.update', $item), $payload)->assertValid();

    expect(Activity::forSubject($item)->count())->toBe($count);
});

test('an English-only edit is logged and reordering is not', function (): void {
    $item = KnowledgeItem::factory()->create();
    $before = Activity::forSubject($item)->count();

    $item->update(['order' => 7]);
    expect(Activity::forSubject($item)->count())->toBe($before);

    $item->setTranslation('description', 'en', '<p>New text</p>')->save();
    expect(Activity::forSubject($item)->count())->toBe($before + 1);

    $change = collect(history(historyEditor(), 'knowledgeItem', $item->id))->firstWhere('event', 'updated')['changes'][0];
    expect($change['key'])->toBe('description.en')->and($change['new_display'])->toBe('New text');
});

test('steps and sections have a history of their own', function (): void {
    $user = historyEditor();
    $step = LearningStep::factory()->create();
    $section = KnowledgeSection::factory()->create();

    expect(collect(history($user, 'learningStep', $step->id))->pluck('event'))->toContain('created')
        ->and(collect(history($user, 'knowledgeSection', $section->id))->pluck('event'))->toContain('created');
});

test('the article says who changed it last', function (): void {
    $user = historyEditor();
    $item = KnowledgeItem::factory()->create();
    asUser($user)->put(route('knowledgeItems.update', $item), historyPayload($item))->assertValid();

    asUser($user)->get(route('knowledgeItems.show', $item))
        ->assertInertia(fn (Assert $page) => $page->where('lastChange.name', $user->name)->has('lastChange.date'));
});
