<?php

use App\Models\News;
use App\Models\Page;
use App\Models\PublicNews;
use App\Models\PublicPage;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

test('highlights are sanitized and limited on create and update', function (string $model, string $publicModel): void {
    $record = $model::factory()->for(Tenant::first())->create([
        'highlights' => [
            2 => '<p></p>',
            3 => '<em>&nbsp;</em>',
            5 => 12,
            6 => '0',
            7 => '<p><strong onclick="bad()">Žinios</strong></p><script>bad()</script>',
            8 => '<p><em>Antra</em></p>',
            9 => '<u>Trečia</u>',
            10 => 'Fourth',
        ],
    ])->refresh();

    $expected = ['<strong>Žinios</strong>', '<em>Antra</em>', '<u>Trečia</u>'];
    expect($record->highlights)->toBe($expected)
        ->and(json_decode($record->getRawOriginal('highlights'), true))->toBe($expected)
        ->and($record->toArray()['highlights'])->toBe($expected)
        ->and($publicModel::findOrFail($record->id)->highlights)->toBe($expected)
        ->and($record->fill(['highlights' => $expected])->isDirty('highlights'))->toBeFalse();

    $record->update(['highlights' => ['<p>New <a href="/news" onclick="bad()">link</a></p>', '&nbsp;', '<p><script>bad()</script></p>']]);

    expect($record->refresh()->highlights)->toBe(['New <a href="/news" rel="noopener noreferrer nofollow">link</a>']);

    $record->update(['highlights' => null]);

    expect($record->refresh()->highlights)->toBe([])
        ->and($record->getRawOriginal('highlights'))->toBeNull();
})->with([
    'news' => [News::class, PublicNews::class],
    'pages' => [Page::class, PublicPage::class],
]);

test('the news article abstract exposes plain text from highlights', function (): void {
    $news = News::factory()->for(Tenant::first())->create([
        'highlights' => ['<p><strong>Žinios</strong> &amp; renginiai</p>', '<a href="/news">A &lt; B</a>'],
    ]);

    expect($news->toNewsArticleSchema()->toArray()['abstract'])->toBe('Žinios & renginiai • A < B');
});
