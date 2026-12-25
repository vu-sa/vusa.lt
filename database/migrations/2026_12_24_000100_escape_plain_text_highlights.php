<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->convertHighlights(static fn (string $text): string => e($text));
    }

    public function down(): void
    {
        $this->convertHighlights(static fn (string $html): string => html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    /** @param  callable(string): string  $convert */
    private function convertHighlights(callable $convert): void
    {
        foreach (['news', 'pages'] as $table) {
            DB::table($table)->select('id', 'highlights')->whereNotNull('highlights')
                ->chunkById(200, function (Collection $rows) use ($table, $convert): void {
                    foreach ($rows as $row) {
                        $highlights = json_decode($row->highlights, true);
                        if (! is_array($highlights)) {
                            continue;
                        }

                        $converted = array_map(static fn (mixed $item): mixed => is_string($item) ? $convert($item) : $item, $highlights);
                        if ($converted === $highlights) {
                            continue;
                        }

                        DB::table($table)->where('id', $row->id)->update([
                            'highlights' => json_encode($converted, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                            'updated_at' => DB::raw('updated_at'),
                        ]);
                    }
                });
        }

        $this->convertDrafts($convert);

        Cache::tags(['pages'])->flush();
    }

    /** @param  callable(string): string  $convert */
    private function convertDrafts(callable $convert): void
    {
        DB::table('content_editor_drafts')->select('id', 'snapshot')
            ->chunkById(200, function (Collection $rows) use ($convert): void {
                foreach ($rows as $row) {
                    $snapshot = json_decode($row->snapshot, true);
                    if (! is_array($snapshot['highlights'] ?? null)) {
                        continue;
                    }

                    $highlights = $snapshot['highlights'];
                    $snapshot['highlights'] = array_map(static fn (mixed $item): mixed => is_string($item) ? $convert($item) : $item, $highlights);
                    if ($snapshot['highlights'] === $highlights) {
                        continue;
                    }

                    DB::table('content_editor_drafts')->where('id', $row->id)->update([
                        'snapshot' => json_encode($snapshot, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                        'updated_at' => DB::raw('updated_at'),
                    ]);
                }
            });
    }
};
