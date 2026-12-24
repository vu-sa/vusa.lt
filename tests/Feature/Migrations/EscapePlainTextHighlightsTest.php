<?php

use App\Models\ContentEditorDraft;
use App\Models\News;
use App\Models\Page;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

pest()->use(RefreshDatabase::class);

test('legacy highlights display as literal text and roll back without changing timestamps', function (string $model): void {
    $tenant = Tenant::first();
    $trashed = $model::factory()->for($tenant)->create(['deleted_at' => '2026-01-02 12:00:00']);
    $empty = $model::factory()->for($tenant)->create(['highlights' => []]);
    $missing = $model::factory()->for($tenant)->create(['highlights' => null]);
    $table = $trashed->getTable();
    $legacy = ['Žinios & renginiai', '<strong>plain</strong> &amp;'];
    $updatedAt = '2026-01-01 12:00:00';
    DB::table($table)->where('id', $trashed->id)->update([
        'highlights' => json_encode($legacy, JSON_THROW_ON_ERROR),
        'updated_at' => $updatedAt,
    ]);
    $row = fn () => DB::table($table)->where('id', $trashed->id)->first();
    $migration = require database_path('migrations/2026_12_24_000100_escape_plain_text_highlights.php');

    $migration->up();

    $escaped = $row();
    expect(json_decode($escaped->highlights, true))->toBe(['Žinios &amp; renginiai', '&lt;strong&gt;plain&lt;/strong&gt; &amp;amp;'])
        ->and($escaped->updated_at)->toBe($updatedAt)
        ->and($empty->fresh()->getRawOriginal('highlights'))->toBe('[]')
        ->and($missing->fresh()->getRawOriginal('highlights'))->toBeNull();

    $migration->down();

    $restored = $row();
    expect(json_decode($restored->highlights, true))->toBe($legacy)
        ->and($restored->updated_at)->toBe($updatedAt);
})->with([News::class, Page::class]);

test('the highlights migration skips malformed JSON', function (): void {
    if (DB::getDriverName() !== 'sqlite') {
        $this->markTestSkipped('SQLite permits malformed JSON in this column.');
    }

    $page = Page::factory()->for(Tenant::first())->create();
    DB::table('pages')->where('id', $page->id)->update(['highlights' => '{broken']);
    $migration = require database_path('migrations/2026_12_24_000100_escape_plain_text_highlights.php');

    $migration->up();
    $migration->down();

    expect($page->fresh()->getRawOriginal('highlights'))->toBe('{broken');
});

test('unsaved copies on the server are escaped with the records', function (): void {
    $draft = ContentEditorDraft::create([
        'user_id' => makeUser(Tenant::first())->id, 'kind' => 'pages', 'identity' => 'record-1', 'revision' => 3,
        'snapshot' => ['title' => 'A & B', 'highlights' => ['<b>one</b> & two']],
    ]);

    (require database_path('migrations/2026_12_24_000100_escape_plain_text_highlights.php'))->up();

    expect($draft->fresh()->snapshot)->toBe(['title' => 'A & B', 'highlights' => ['&lt;b&gt;one&lt;/b&gt; &amp; two']])
        ->and($draft->fresh()->revision)->toBe(3);
});
