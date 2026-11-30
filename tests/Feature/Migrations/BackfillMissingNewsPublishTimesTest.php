<?php

use App\Models\News;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

test('published legacy news gets a date while drafts keep their original scheduling state', function (): void {
    $created = now()->subDays(2)->startOfSecond();
    $undated = News::factory()->create(['draft' => false, 'publish_time' => null, 'created_at' => $created]);
    $draft = News::factory()->create(['draft' => true, 'publish_time' => null]);
    $scheduled = News::factory()->create(['draft' => false, 'publish_time' => now()->addDay()]);
    $updatedAt = $undated->getRawOriginal('updated_at');
    $migration = require database_path('migrations/2026_11_30_003103_backfill_missing_news_publish_times.php');

    $migration->up();

    expect($undated->fresh()->publish_time?->equalTo($created))->toBeTrue()
        ->and($undated->fresh()->getRawOriginal('updated_at'))->toBe($updatedAt)
        ->and($draft->fresh()->publish_time)->toBeNull()
        ->and($scheduled->fresh()->getRawOriginal('publish_time'))->toBe($scheduled->getRawOriginal('publish_time'));
});
