<?php

use App\Models\Page;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

pest()->use(RefreshDatabase::class);

function dropPageLayoutMigration(): Migration
{
    return require database_path('migrations/2026_12_27_100000_drop_layout_from_pages.php');
}

/** @param  list<array{0: string, 1: string|null}>  $parts */
function pageWithLayout(string $layout, array $parts): Page
{
    $page = Page::factory()->create(['show_table_of_contents' => true]);
    DB::table('pages')->where('id', $page->id)->update(['layout' => $layout]);
    DB::table('content_parts')->where('content_id', $page->content_id)->delete();
    foreach ($parts as $order => [$type, $options]) {
        DB::table('content_parts')->insert([
            'content_id' => $page->content_id, 'type' => $type, 'json_content' => '{}', 'options' => $options, 'order' => $order,
        ]);
    }

    return $page;
}

/** @return list<mixed> */
function partOptions(Page $page): array
{
    return DB::table('content_parts')->where('content_id', $page->content_id)->orderBy('order')->pluck('options')
        ->map(fn (?string $options): mixed => json_decode($options ?? 'null', true))->all();
}

test('wide pages lose the contents list and keep wide text, others stay as they were', function (): void {
    dropPageLayoutMigration()->down();
    $parts = [
        ['tiptap', null],
        ['tiptap', '[]'],
        ['tiptap', '{"width":"prose","verticalSpacing":"compact"}'],
        ['tiptap', '{"width":"content"}'],
        ['shadcn-accordion', '{"title":"Klausimai"}'],
    ];
    $wide = pageWithLayout('wide', $parts);
    $trashed = pageWithLayout('wide', [['tiptap', null]]);
    $trashed->delete();
    $default = pageWithLayout('default', $parts);

    dropPageLayoutMigration()->up();

    expect(Schema::hasColumn('pages', 'layout'))->toBeFalse()
        ->and($wide->fresh()->show_table_of_contents)->toBeFalse()
        ->and(partOptions($wide))->toEqual([
            ['width' => 'content'],
            ['width' => 'content'],
            ['width' => 'content', 'verticalSpacing' => 'compact'],
            ['width' => 'content'],
            ['title' => 'Klausimai'],
        ])
        ->and($trashed->fresh()->show_table_of_contents)->toBeFalse()
        ->and(partOptions($trashed))->toEqual([['width' => 'content']])
        ->and($default->fresh()->show_table_of_contents)->toBeTrue()
        ->and(partOptions($default))->toEqual([null, [], ['width' => 'prose', 'verticalSpacing' => 'compact'], ['width' => 'content'], ['title' => 'Klausimai']]);
});
