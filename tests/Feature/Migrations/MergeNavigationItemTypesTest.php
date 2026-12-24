<?php

use App\Models\Navigation;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

test('every item becomes the type it already looked like', function (array $attributes, ?string $expected): void {
    $item = Navigation::factory()->create(['parent_id' => 5, 'extra_attributes' => $attributes + ['column' => 2]]);

    (require database_path('migrations/2026_12_24_000000_merge_navigation_item_types.php'))->up();

    expect($item->refresh()->extra_attributes['type'] ?? null)->toBe($expected)
        ->and($item->extra_attributes['column'])->toBe(2);
})->with([
    'plain link' => [['type' => 'link'], 'link'],
    'link drawn as a card' => [['type' => 'link', 'image' => '/a.jpg'], 'card'],
    'untyped item drawn as a card' => [['image' => '/a.jpg'], 'card'],
    'untyped link' => [[], null],
    'thumbnail' => [['type' => 'link', 'image' => '/a.jpg', 'image_render' => 'thumbnail'], 'link'],
    'full height' => [['type' => 'full-height-background-link', 'image' => '/a.jpg'], 'card'],
    'full height without an image' => [['type' => 'full-height-background-link'], 'link'],
    'link with context' => [['type' => 'block-link'], 'link'],
    'category' => [['type' => 'category-link', 'icon' => 'book-20-regular'], 'heading'],
    'footer column' => [['type' => 'category-link', 'location' => 'footer'], 'heading'],
    'divider' => [['type' => 'divider'], 'divider'],
]);
