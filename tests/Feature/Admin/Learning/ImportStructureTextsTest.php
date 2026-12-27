<?php

use App\Models\KnowledgeItem;
use App\Models\KnowledgeItemStructureNode;
use App\Services\KnowledgeBasePresenter;
use App\Support\StructureGraphs;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

test('the old graph texts become hidden articles in both languages, once', function (): void {
    $senate = KnowledgeItem::factory()->create();
    $senate->structureNodes()->create(['graph' => 'vu', 'node' => 'node-senatas']);

    $this->artisan('wiki:import-structure-texts --dry-run')->assertSuccessful();
    expect(KnowledgeItem::query()->where('key', 'like', 'structure:%')->count())->toBe(0);

    $this->artisan('wiki:import-structure-texts')->assertSuccessful();
    $drafts = KnowledgeItem::query()->where('key', 'like', 'structure:%')->with('structureNodes')->get();

    expect($drafts)->toHaveCount(95)
        ->and($drafts->where('is_active', true))->toBeEmpty()
        ->and($senate->structureNodes()->count())->toBe(1);
    foreach ($drafts as $draft) {
        foreach (['lt', 'en'] as $locale) {
            $summary = KnowledgeBasePresenter::plain($draft->getTranslation('summary', $locale, false));
            expect(mb_strlen($summary))->toBeGreaterThan(10)->toBeLessThanOrEqual(200);
        }
        foreach ($draft->structureNodes as $place) {
            expect(StructureGraphs::hasNode($place->graph, (string) $place->node))->toBeTrue();
        }
    }
    expect($drafts->firstWhere('key', 'structure:seimas:node-seimas')->structureNodes)->toHaveCount(3);

    $this->artisan('wiki:import-structure-texts')->assertSuccessful();
    expect(KnowledgeItem::query()->where('key', 'like', 'structure:%')->count())->toBe(95);
});

test('a graph node carries its article\'s short description, and a hidden article shows nothing', function (): void {
    $item = KnowledgeItem::factory()->create(['title' => ['lt' => 'Senatas', 'en' => 'Senate'], 'summary' => ['lt' => '<strong>Senatas</strong> – savivaldos organas.', 'en' => '<strong>The Senate</strong> is a governing body.']]);
    KnowledgeItemStructureNode::create(['knowledge_item_id' => $item->id, 'graph' => 'vu', 'node' => 'node-senatas', 'order' => 0]);

    expect(KnowledgeBasePresenter::graphLinks('vu', 'lt')['node-senatas'])->toMatchArray(['title' => 'Senatas', 'summary' => 'Senatas – savivaldos organas.'])
        ->and(KnowledgeBasePresenter::graphLinks('vu', 'en')['node-senatas'])->toMatchArray(['title' => 'Senate', 'summary' => 'The Senate is a governing body.']);

    $item->update(['is_active' => false]);
    expect(KnowledgeBasePresenter::graphLinks('vu', 'lt'))->toBeEmpty();
});
