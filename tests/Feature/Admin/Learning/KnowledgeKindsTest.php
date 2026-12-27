<?php

use App\Enums\KnowledgeItemKind;
use App\Models\KnowledgeItem;
use App\Models\KnowledgeSection;
use App\Models\Permission;
use App\Models\Tenant;
use App\Models\User;
use App\Services\KnowledgeBasePresenter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

function wikiEditor(): User
{
    $user = makeUser(Tenant::query()->firstOrFail());
    foreach (['create', 'update'] as $ability) {
        $user->givePermissionTo(Permission::findOrCreate("knowledgeItems.{$ability}.*", 'web'));
    }

    return $user;
}

function articlePayload(array $overrides = []): array
{
    return [
        'title' => ['lt' => 'Kvorumas', 'en' => 'Quorum'],
        'summary' => ['lt' => '<strong>Kvorumas</strong> – mažiausias narių skaičius.', 'en' => ''],
        'description' => ['lt' => '', 'en' => ''],
        'is_active' => true,
        ...$overrides,
    ];
}

test('a dated section can hold terms and material in section order', function (): void {
    $user = wikiEditor();
    $payload = ['title' => ['lt' => 'Tema', 'en' => 'Topic']];

    asUser($user)->post(route('knowledgeSections.store'), [...$payload, 'date' => '2026-09-20'])->assertRedirect();
    $section = KnowledgeSection::query()->sole();
    expect($section->date->toDateString())->toBe('2026-09-20');

    foreach (KnowledgeItemKind::cases() as $kind) {
        asUser($user)->post(route('knowledgeItems.store'), articlePayload(['kind' => $kind->value, 'knowledge_section_id' => $section->id]))->assertRedirect();
    }
    asUser($user)->get(route('knowledgeSections.show', $section))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('pages', 2)->where('pages.0.kind', 'term')->where('pages.1.kind', 'material'));

    asUser($user)->patch(route('knowledgeSections.update', $section), [...$payload, 'date' => null])->assertRedirect();
    expect($section->fresh()->date)->toBeNull();
});

test('the summary keeps inline marks and wiki links, other links keep only their text', function (): void {
    $user = wikiEditor();
    $item = KnowledgeItem::factory()->create();
    $target = KnowledgeItem::factory()->create();
    $wikiLink = "<a href=\"/mano/knowledge/{$target->id}\" data-knowledge-id=\"{$target->id}\">SKVC</a>";

    asUser($user)->put(route('knowledgeItems.update', $item), articlePayload(['summary' => ['lt' => "<p><strong>Kvorumas</strong><script>x</script> pagal {$wikiLink} ir <a href=\"https://x.test\">tvarką</a>.</p>"]]))->assertRedirect();

    expect($item->fresh()->getTranslation('summary', 'lt'))->toBe("<strong>Kvorumas</strong> pagal {$wikiLink} ir tvarką.")
        ->and($item->outgoingLinks()->sole()->is($target))->toBeTrue();
});

test('the summary length counts text, not tags', function (): void {
    $user = wikiEditor();
    $item = KnowledgeItem::factory()->create();
    $bold = '<strong>'.str_repeat('a', 10).'</strong>'.str_repeat('b', 190);

    asUser($user)->put(route('knowledgeItems.update', $item), articlePayload(['summary' => ['lt' => "<p>{$bold}</p>"]]))->assertRedirect();
    expect($item->fresh()->getTranslation('summary', 'lt'))->toBe($bold);

    asUser($user)->put(route('knowledgeItems.update', $item), articlePayload(['summary' => ['lt' => "<strong>a</strong>{$bold}"]]))->assertInvalid('summary.lt');
});

test('articles are ordered on their section page by its editors only', function (): void {
    $user = wikiEditor();
    $section = KnowledgeSection::factory()->create();
    [$first, $second] = KnowledgeItem::factory()->count(2)->sequence(['order' => 0], ['order' => 1])->create(['knowledge_section_id' => $section->id]);
    $foreign = KnowledgeItem::factory()->create();

    asUser($user)->get(route('knowledgeSections.show', $section))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Admin/Knowledge/ShowKnowledgeSection')->where('section.id', $section->id)
        ->where('pages.0.id', $first->id)->where('canReorder', true));

    asUser($user)->post(route('knowledgeSections.items.reorder', $section), ['items' => [$second->id, $foreign->id]])->assertInvalid('items');
    asUser($user)->post(route('knowledgeSections.items.reorder', $section), ['items' => [$second->id, $first->id]])->assertRedirect();
    expect($second->fresh()->order)->toBe(0)->and($first->fresh()->order)->toBe(1);

    $reader = makeUser(Tenant::query()->firstOrFail());
    asUser($reader)->get(route('knowledgeSections.show', $section))->assertOk()->assertInertia(fn (Assert $page) => $page->where('canReorder', false));
    asUser($reader)->post(route('knowledgeSections.items.reorder', $section), ['items' => [$first->id, $second->id]])->assertForbidden();
});

test('material may be about an active term, and the term lists it with the viewer\'s unit first', function (): void {
    $user = wikiEditor();
    $tenant = Tenant::query()->firstOrFail();
    $term = KnowledgeItem::factory()->create();
    $otherMaterial = KnowledgeItem::factory()->material()->create(['tenant_id' => Tenant::factory()->create()->id]);
    $ownMaterial = KnowledgeItem::factory()->material()->create(['tenant_id' => $tenant->id]);
    $inactiveTerm = KnowledgeItem::factory()->create(['is_active' => false]);

    foreach ([$otherMaterial, $inactiveTerm] as $notATerm) {
        asUser($user)->put(route('knowledgeItems.subjects.sync', $ownMaterial), ['subjects' => [['type' => 'knowledge_item', 'id' => $notATerm->id]]])->assertInvalid('subjects.0.id');
    }
    foreach ([$otherMaterial, $ownMaterial] as $material) {
        asUser($user)->put(route('knowledgeItems.subjects.sync', $material), ['subjects' => [['type' => 'knowledge_item', 'id' => $term->id]]])->assertRedirect();
    }

    $materials = KnowledgeBasePresenter::materials($term, 'lt', $user);
    expect(array_column($materials, 'id'))->toBe([$ownMaterial->id, $otherMaterial->id])
        ->and(array_column($materials, 'mine'))->toBe([true, false]);
});

test('Rodyklė A–Ž lists terms only, while search covers material too', function (): void {
    $user = makeUser(Tenant::query()->firstOrFail());
    $term = KnowledgeItem::factory()->create();
    KnowledgeItem::factory()->material()->create();

    asUser($user)->get(route('knowledgeItems.alphabet'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('index', 1)->where('index.0.id', $term->id));
    asUser($user)->get(route('knowledgeBase.show'))->assertOk()->assertInertia(fn (Assert $page) => $page->has('index', 2));
});

test('every reader can load the article index the command palette searches', function (): void {
    $reader = makeUser(Tenant::query()->firstOrFail());
    $term = KnowledgeItem::factory()->create();
    KnowledgeItem::factory()->create(['is_active' => false]);

    asUser($reader)->getJson(route('knowledgeItems.linkOptions'))->assertOk()->assertJsonCount(1)->assertJsonPath('0.id', $term->id);
});

test('a section page offers its own editor only to those who may edit it', function (): void {
    $section = KnowledgeSection::factory()->create();

    asUser(wikiEditor())->get(route('knowledgeSections.show', $section))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('editing.options', 1)->where('editing.options.0.id', $section->id)->has('editing.scopes.update'));
    asUser(makeUser(Tenant::query()->firstOrFail()))->get(route('knowledgeSections.show', $section))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('editing', null));
});
