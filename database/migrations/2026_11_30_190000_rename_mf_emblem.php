<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const array TEXTS = [
        'name' => 'MF SA ženklas',
        'description' => 'Dvi medicinos figūros iš istorinio MF SA logotipo.',
        'hung_line' => 'pakabino MF SA ženklą',
    ];

    public function up(): void
    {
        $emblem = DB::table('emblems')->where('alias', 'mf')->first(array_keys(self::TEXTS));

        if ($emblem === null) {
            return;
        }

        $changes = [];

        foreach (self::TEXTS as $column => $text) {
            $translations = json_decode((string) $emblem->{$column}, true, flags: JSON_THROW_ON_ERROR);

            // By word, not whole text: the seeded wording differs between databases.
            if (str_contains($translations['lt'] ?? '', 'slaugytoj')) {
                $changes[$column] = json_encode([...$translations, 'lt' => $text], JSON_THROW_ON_ERROR);
            }
        }

        if ($changes !== []) {
            DB::table('emblems')->where('alias', 'mf')->update([...$changes, 'updated_at' => now()]);
        }
    }
};
