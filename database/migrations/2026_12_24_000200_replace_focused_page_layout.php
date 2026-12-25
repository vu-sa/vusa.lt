<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $updated = DB::table('pages')->where('layout', 'focused')->update([
            'layout' => 'default',
            'show_table_of_contents' => false,
            'updated_at' => DB::raw('updated_at'),
        ]);

        if ($updated > 0) {
            Cache::tags(['pages'])->flush();
        }
    }

    public function down(): void
    {
        // Converted pages cannot be distinguished from pages that already used the default layout.
    }
};
