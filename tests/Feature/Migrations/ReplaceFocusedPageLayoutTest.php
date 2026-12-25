<?php

use App\Models\Page;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

pest()->use(RefreshDatabase::class);

test('focused pages keep their hidden table of contents and original timestamp', function (): void {
    $tenant = Tenant::first();
    $focused = Page::factory()->for($tenant)->create(['deleted_at' => '2026-01-02 12:00:00']);
    $wide = Page::factory()->for($tenant)->create(['layout' => 'wide', 'show_table_of_contents' => true]);
    $default = Page::factory()->for($tenant)->create(['layout' => 'default', 'show_table_of_contents' => true]);
    $updatedAt = '2026-01-01 12:00:00';
    DB::table('pages')->where('id', $focused->id)->update([
        'layout' => 'focused',
        'show_table_of_contents' => true,
        'updated_at' => $updatedAt,
    ]);
    $migration = require database_path('migrations/2026_12_24_000200_replace_focused_page_layout.php');

    $migration->up();

    $converted = Page::withTrashed()->findOrFail($focused->id);
    expect($converted->layout)->toBe('default')
        ->and($converted->show_table_of_contents)->toBeFalse()
        ->and($converted->getRawOriginal('updated_at'))->toBe($updatedAt)
        ->and($wide->fresh()->layout)->toBe('wide')
        ->and($wide->fresh()->show_table_of_contents)->toBeTrue()
        ->and($default->fresh()->show_table_of_contents)->toBeTrue();

    $migration->down();

    expect($converted->refresh()->layout)->toBe('default')
        ->and($converted->show_table_of_contents)->toBeFalse();
});
