<?php

use App\Enums\DocumentStatus;
use App\Models\Document;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Scout\EngineManager;
use Laravel\Scout\Engines\NullEngine;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->engine = new class extends NullEngine
    {
        /** @var array<int, array<string, mixed>> */
        public array $indexed = [];

        public function update($models): void
        {
            foreach ($models as $model) {
                $this->indexed[(int) $model->getKey()] = $model->toSearchableArray();
            }
        }
    };

    $engine = $this->engine;
    $manager = app(EngineManager::class);
    $manager->extend('typesense', fn () => $engine);
    $manager->forgetEngines();
});

test('reindexes published documents whose effective_date or expiration_date flipped today or within catch-up', function (): void {
    Carbon::setTestNow(Carbon::parse('2026-06-10 00:10:00', 'Europe/Vilnius'));

    try {
        $effectiveToday = Document::factory()->create([
            'status' => DocumentStatus::Published,
            'anonymous_url' => 'https://example.test/doc-1',
            'effective_date' => '2026-06-10',
            'expiration_date' => null,
        ]);

        $effectiveCatchUp = Document::factory()->create([
            'status' => DocumentStatus::Published,
            'anonymous_url' => 'https://example.test/doc-2',
            'effective_date' => '2026-06-08',
            'expiration_date' => null,
        ]);

        $expiredYesterday = Document::factory()->create([
            'status' => DocumentStatus::Published,
            'anonymous_url' => 'https://example.test/doc-3',
            'effective_date' => '2026-01-01',
            'expiration_date' => '2026-06-09',
        ]);

        $expiredCatchUp = Document::factory()->create([
            'status' => DocumentStatus::Published,
            'anonymous_url' => 'https://example.test/doc-4',
            'effective_date' => '2026-01-01',
            'expiration_date' => '2026-06-07',
        ]);

        // Still in effect all day today — flips tomorrow.
        $expiresToday = Document::factory()->create([
            'status' => DocumentStatus::Published,
            'anonymous_url' => 'https://example.test/doc-5',
            'effective_date' => '2026-01-01',
            'expiration_date' => '2026-06-10',
        ]);

        // Outside the catch-up window.
        $oldDocument = Document::factory()->create([
            'status' => DocumentStatus::Published,
            'anonymous_url' => 'https://example.test/doc-6',
            'effective_date' => '2025-01-01',
            'expiration_date' => '2026-05-01',
        ]);

        // Unpublished documents are skipped.
        $pendingToday = Document::factory()->create([
            'status' => DocumentStatus::Pending,
            'anonymous_url' => 'https://example.test/doc-7',
            'effective_date' => '2026-06-10',
        ]);

        $this->engine->indexed = [];

        $this->artisan('documents:refresh-effect-status')->assertSuccessful();

        expect(array_keys($this->engine->indexed))
            ->toContain($effectiveToday->id, $effectiveCatchUp->id, $expiredYesterday->id, $expiredCatchUp->id)
            ->not->toContain($expiresToday->id, $oldDocument->id, $pendingToday->id)
            ->and($this->engine->indexed[$effectiveToday->id]['is_in_effect'])->toBeTrue()
            ->and($this->engine->indexed[$effectiveCatchUp->id]['is_in_effect'])->toBeTrue()
            ->and($this->engine->indexed[$expiredYesterday->id]['is_in_effect'])->toBeFalse()
            ->and($this->engine->indexed[$expiredCatchUp->id]['is_in_effect'])->toBeFalse();
    } finally {
        Carbon::setTestNow();
    }
});

test('matches date-only boundary rows with --days=0 and writes accurate is_in_effect', function (): void {
    Carbon::setTestNow(Carbon::parse('2026-06-10 00:10:00', 'Europe/Vilnius'));

    try {
        $effectiveToday = Document::factory()->create([
            'status' => DocumentStatus::Published,
            'anonymous_url' => 'https://example.test/doc-date-1',
        ]);
        $expiredYesterday = Document::factory()->create([
            'status' => DocumentStatus::Published,
            'anonymous_url' => 'https://example.test/doc-date-2',
        ]);
        $expiredTwoDaysAgo = Document::factory()->create([
            'status' => DocumentStatus::Published,
            'anonymous_url' => 'https://example.test/doc-date-3',
        ]);

        // Write pure SQL DATE strings directly so SQLite stores 'YYYY-MM-DD' without a time component.
        DB::table('documents')->where('id', $effectiveToday->id)->update(['effective_date' => '2026-06-10', 'expiration_date' => null]);
        DB::table('documents')->where('id', $expiredYesterday->id)->update(['effective_date' => '2026-01-01', 'expiration_date' => '2026-06-09']);
        DB::table('documents')->where('id', $expiredTwoDaysAgo->id)->update(['effective_date' => '2026-01-01', 'expiration_date' => '2026-06-08']);

        $this->engine->indexed = [];

        $this->artisan('documents:refresh-effect-status', ['--days' => 0])->assertSuccessful();

        expect(array_keys($this->engine->indexed))
            ->toBe([$effectiveToday->id, $expiredYesterday->id])
            ->and($this->engine->indexed[$effectiveToday->id]['is_in_effect'])->toBeTrue()
            ->and($this->engine->indexed[$expiredYesterday->id]['is_in_effect'])->toBeFalse();
    } finally {
        Carbon::setTestNow();
    }
});
