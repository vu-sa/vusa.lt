<?php

use App\Models\Tag;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);
use App\Models\News;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->user = makeUser($this->tenant);
    $this->admin = makeTagAdmin($this->tenant);

    $this->tag = Tag::factory()->create([
        'name' => ['lt' => 'Testas', 'en' => 'Test'],
        'description' => ['lt' => 'Testo aprašymas', 'en' => 'Test description'],
        'alias' => 'test-alias',
    ]);
});

function makeTagAdmin($tenant): User
{
    $user = makeUser($tenant);
    $user->duties()->first()->assignRole(ResponsibilitySeeder::FULL_ADMIN);

    return $user;
}

test('rejects an array in a scalar tag merge id', function (bool $targetIsArray, string $field): void {
    $source = Tag::factory()->create();

    asUser($this->admin)->postJson(route('tags.processMerge'), [
        'target_tag_id' => $targetIsArray ? [$this->tag->id] : $this->tag->id,
        'source_tag_ids' => $targetIsArray ? [$source->id] : [[$source->id]],
    ])->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([
    'target id' => [true, 'target_tag_id'],
    'source id' => [false, 'source_tag_ids.0'],
]);

describe('auth: simple user without permissions', function (): void {
    test('cannot index tags', function (): void {
        asUser($this->user)
            ->get(route('tags.index'))
            ->assertStatus(403);
    });

    test('cannot access tag create page', function (): void {
        asUser($this->user)
            ->get(route('tags.create'))
            ->assertStatus(403);
    });

    test('cannot store new tag', function (): void {
        $tagData = [
            'name' => ['lt' => 'Nauja žyma', 'en' => 'New tag'],
            'description' => ['lt' => 'Aprašymas', 'en' => 'Description'],
            'alias' => 'new-tag',
        ];

        asUser($this->user)
            ->post(route('tags.store'), $tagData)
            ->assertStatus(403);
    });

    test('cannot edit existing tag', function (): void {
        asUser($this->user)
            ->get(route('tags.edit', $this->tag))
            ->assertStatus(403);
    });

    test('cannot update existing tag', function (): void {
        $updateData = [
            'name' => ['lt' => 'Atnaujinta žyma', 'en' => 'Updated tag'],
            'description' => ['lt' => 'Atnaujintas aprašymas', 'en' => 'Updated description'],
            'alias' => 'updated-tag',
        ];

        asUser($this->user)
            ->patch(route('tags.update', $this->tag), $updateData)
            ->assertStatus(403);
    });

    test('cannot delete tag', function (): void {
        asUser($this->user)
            ->delete(route('tags.destroy', $this->tag))
            ->assertStatus(403);
    });
});

describe('auth: admin user with permissions', function (): void {
    test('can index tags', function (): void {
        $expectedCount = Tag::query()->count();

        asUserWithInertia($this->admin)
            ->get(route('tags.index'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Taxonomies/IndexTag')
                ->where('abilities.update', true)
                ->where('abilities.delete', true)
                ->has('tags', $expectedCount)
                ->where('deletedCount', 0)
                ->missing('filters')
                ->missing('sorting')
                ->missing('initialSorting')
                ->missing('showDeleted')
            );
    });

    test('trash view lists only deleted tags and keeps deletedCount accurate in both views', function (): void {
        $liveTag = Tag::factory()->create(['alias' => 'live-tag']);
        $this->tag->delete();

        asUserWithInertia($this->admin)
            ->get(route('tags.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Taxonomies/IndexTag')
                ->where('deletedCount', 1)
                ->where('tags', fn ($rows): bool => collect($rows)->pluck('id')->contains($liveTag->id)
                    && ! collect($rows)->pluck('id')->contains($this->tag->id))
            );

        asUserWithInertia($this->admin)
            ->get(route('tags.index', ['showDeleted' => 'true']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Taxonomies/IndexTag')
                ->where('deletedCount', 1)
                ->has('tags', 1)
                ->where('tags.0.id', $this->tag->id)
            );
    });

    test('old create links open the create sheet on the list', function (): void {
        asUser($this->admin)
            ->get(route('tags.create'))
            ->assertRedirect(route('tags.index', ['create' => 1]));
    });

    test('can store new tag', function (): void {
        $tagData = [
            'name' => ['lt' => 'Nauja žyma', 'en' => 'New tag'],
            'description' => ['lt' => 'Aprašymas', 'en' => 'Description'],
            'alias' => 'new-tag',
        ];

        asUser($this->admin)
            ->post(route('tags.store'), $tagData)
            ->assertStatus(302);

        $tag = Tag::where('alias', 'new-tag')->first();
        expect($tag)->not->toBeNull()
            ->and($tag->getTranslations('name'))->toBe(['lt' => 'Nauja žyma', 'en' => 'New tag'])
            ->and($tag->getTranslations('description'))->toBe(['lt' => 'Aprašymas', 'en' => 'Description'])
            ->and($tag->alias)->toBe('new-tag');
    });

    test('can store a tag flagged as a topic', function (): void {
        $tagData = [
            'name' => ['lt' => 'Tema', 'en' => 'Topic'],
            'description' => ['lt' => '', 'en' => ''],
            'alias' => 'tema-tag',
            'is_topic' => true,
        ];

        asUser($this->admin)
            ->post(route('tags.store'), $tagData)
            ->assertStatus(302);

        $tag = Tag::where('alias', 'tema-tag')->firstOrFail();
        expect($tag->is_topic)->toBeTrue();
    });

    test('old edit links open the tag in the sheet on the list', function (): void {
        asUser($this->admin)
            ->get(route('tags.edit', $this->tag))
            ->assertRedirect(route('tags.index', ['edit' => $this->tag->id]));

        $this->tag->update(['is_topic' => true]);

        asUserWithInertia($this->admin)
            ->get(route('tags.index', ['edit' => $this->tag->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('linkedTag.id', $this->tag->id)
                ->where('linkedTag.name', ['lt' => 'Testas', 'en' => 'Test'])
                ->whereType('linkedTag.public_url', 'string')
                ->whereType('tags.0.public_url', 'string|null')
            );
    });

    test('lists a topic tag with its public page and a plain tag without one', function (): void {
        $topic = Tag::factory()->create(['alias' => 'stipendijos', 'is_topic' => true]);

        asUserWithInertia($this->admin)
            ->get(route('tags.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('tags', function ($tags) use ($topic): bool {
                    $rows = collect($tags)->keyBy('id');

                    return str_contains((string) $rows[$topic->id]['public_url'], '/tema/stipendijos')
                        && $rows[$this->tag->id]['public_url'] === null;
                })
            );
    });

    test('can update existing tag', function (): void {
        $updateData = [
            'name' => ['lt' => 'Atnaujinta žyma', 'en' => 'Updated tag'],
            'description' => ['lt' => 'Atnaujintas aprašymas', 'en' => 'Updated description'],
            'alias' => 'updated-tag',
        ];

        asUser($this->admin)
            ->patch(route('tags.update', $this->tag), $updateData)
            ->assertStatus(302);

        $this->tag->refresh();
        expect($this->tag->getTranslation('name', 'lt'))->toBe('Atnaujinta žyma')
            ->and($this->tag->getTranslation('name', 'en'))->toBe('Updated tag')
            ->and($this->tag->getTranslation('description', 'lt'))->toBe('Atnaujintas aprašymas')
            ->and($this->tag->getTranslation('description', 'en'))->toBe('Updated description')
            ->and($this->tag->alias)->toBe('updated-tag');
    });

    test('can delete tag', function (): void {
        $tagId = $this->tag->id;

        asUser($this->admin)
            ->delete(route('tags.destroy', $this->tag))
            ->assertStatus(302)
            ->assertRedirect(route('tags.index'));

        $this->assertSoftDeleted('tags', ['id' => $tagId]);
    });
});

describe('validation', function (): void {
    test('name is required for both languages', function (): void {
        $invalidData = [
            'name' => ['lt' => '', 'en' => ''],
            'description' => ['lt' => 'Aprašymas', 'en' => 'Description'],
        ];

        asUser($this->admin)
            ->post(route('tags.store'), $invalidData)
            ->assertStatus(302)
            ->assertSessionHasErrors(['name.lt', 'name.en']);
    });

    test('alias must be unique', function (): void {
        $existingTag = Tag::factory()->create(['alias' => 'unique-alias']);

        $invalidData = [
            'name' => ['lt' => 'Nauja žyma', 'en' => 'New tag'],
            'alias' => 'unique-alias',
        ];

        asUser($this->admin)
            ->post(route('tags.store'), $invalidData)
            ->assertStatus(302)
            ->assertSessionHasErrors(['alias']);
    });

    test('can update tag with same alias', function (): void {
        $updateData = [
            'name' => ['lt' => 'Atnaujinta žyma', 'en' => 'Updated tag'],
            'alias' => $this->tag->alias, // Same alias
        ];

        asUser($this->admin)
            ->patch(route('tags.update', $this->tag), $updateData)
            ->assertStatus(302)
            ->assertSessionDoesntHaveErrors();
    });
});

describe('model functionality', function (): void {
    test('tag translations work correctly', function (): void {
        $tag = Tag::factory()->create([
            'name' => ['lt' => 'Lietuviškas pavadinimas', 'en' => 'English name'],
            'description' => ['lt' => 'Lietuviškas aprašymas', 'en' => 'English description'],
        ]);

        expect($tag->getTranslation('name', 'lt'))->toBe('Lietuviškas pavadinimas')
            ->and($tag->getTranslation('name', 'en'))->toBe('English name')
            ->and($tag->getTranslation('description', 'lt'))->toBe('Lietuviškas aprašymas')
            ->and($tag->getTranslation('description', 'en'))->toBe('English description');

        // Test toFullArray returns translation objects
        $fullArray = $tag->toFullArray();
        expect($fullArray)->toMatchArray(['name' => ['lt' => 'Lietuviškas pavadinimas', 'en' => 'English name'], 'description' => ['lt' => 'Lietuviškas aprašymas', 'en' => 'English description']]);
    });
});

describe('tag merging', function (): void {
    test('legacy merge tags route redirects to the index', function (): void {
        asUser($this->admin)
            ->get(route('tags.merge'))
            ->assertRedirect(route('tags.index'))
            ->assertSessionHas('info');
    });

    test('admin can merge tags successfully', function (): void {
        // Create additional tags
        $targetTag = Tag::factory()->create([
            'name' => ['lt' => 'Tikslinė žyma', 'en' => 'Target tag'],
            'alias' => 'target-tag',
        ]);

        $sourceTag1 = Tag::factory()->create([
            'name' => ['lt' => 'Šaltinio žyma 1', 'en' => 'Source tag 1'],
            'alias' => 'source-tag-1',
        ]);

        $sourceTag2 = Tag::factory()->create([
            'name' => ['lt' => 'Šaltinio žyma 2', 'en' => 'Source tag 2'],
            'alias' => 'source-tag-2',
        ]);

        // Create news and attach source tags
        $news1 = News::factory()->create();
        $news2 = News::factory()->create();

        $sourceTag1->news()->attach($news1->id);
        $sourceTag2->news()->attach($news2->id);

        $mergeData = [
            'target_tag_id' => $targetTag->id,
            'source_tag_ids' => [$sourceTag1->id, $sourceTag2->id],
        ];

        asUser($this->admin)
            ->post(route('tags.processMerge'), $mergeData)
            ->assertRedirect(route('tags.index'))
            ->assertSessionHas('success');

        // Verify source tags are soft-deleted and hidden from normal queries
        $this->assertSoftDeleted('tags', ['id' => $sourceTag1->id]);
        $this->assertSoftDeleted('tags', ['id' => $sourceTag2->id]);
        expect(Tag::find($sourceTag1->id))->toBeNull()
            ->and(Tag::find($sourceTag2->id))->toBeNull();

        // Verify target tag still exists
        expect(Tag::find($targetTag->id))->not->toBeNull();

        // Verify news are now attached to target tag
        $targetTag->refresh();
        expect($targetTag->news)->toHaveCount(2)
            ->and($targetTag->news->pluck('id')->toArray())->toContain($news1->id, $news2->id);
    });

    test('rejects duplicate source tag ids without deleting the source', function (): void {
        $targetTag = Tag::factory()->create(['alias' => 'target-distinct']);
        $sourceTag = Tag::factory()->create(['alias' => 'source-distinct']);

        asUser($this->admin)
            ->post(route('tags.processMerge'), [
                'target_tag_id' => $targetTag->id,
                'source_tag_ids' => [$sourceTag->id, $sourceTag->id],
            ])
            ->assertSessionHasErrors('source_tag_ids.1');

        expect($sourceTag->fresh()->trashed())->toBeFalse();
    });

    test('merging a news already on the target does not create a duplicate', function (): void {
        $targetTag = Tag::factory()->create(['alias' => 'target-dedup']);
        $sourceTag = Tag::factory()->create(['alias' => 'source-dedup']);

        // The same news is attached to BOTH the target and the source.
        $sharedNews = News::factory()->create();
        $targetTag->news()->attach($sharedNews->id);
        $sourceTag->news()->attach($sharedNews->id);

        asUser($this->admin)
            ->post(route('tags.processMerge'), [
                'target_tag_id' => $targetTag->id,
                'source_tag_ids' => [$sourceTag->id],
            ])
            ->assertRedirect(route('tags.index'));

        $targetTag->refresh();
        // No duplicate pivot row for the shared news.
        expect($targetTag->news)->toHaveCount(1);
        expect($targetTag->news->first()->id)->toBe($sharedNews->id);
        $this->assertSoftDeleted('tags', ['id' => $sourceTag->id]);
        expect(Tag::find($sourceTag->id))->toBeNull();
    });

    test('cannot merge tag into itself', function (): void {
        $tag = Tag::factory()->create();

        $mergeData = [
            'target_tag_id' => $tag->id,
            'source_tag_ids' => [$tag->id],
        ];

        asUser($this->admin)
            ->post(route('tags.processMerge'), $mergeData)
            ->assertRedirect()
            ->assertSessionHasErrors(['source_tag_ids']);
    });

    test('legacy merge tags route redirects for a simple user', function (): void {
        asUser($this->user)
            ->get(route('tags.merge'))
            ->assertRedirect(route('tags.index'));
    });

    test('simple user cannot process tag merge', function (): void {
        $mergeData = [
            'target_tag_id' => $this->tag->id,
            'source_tag_ids' => [Tag::factory()->create()->id],
        ];

        asUser($this->user)
            ->post(route('tags.processMerge'), $mergeData)
            ->assertStatus(403);
    });
});
