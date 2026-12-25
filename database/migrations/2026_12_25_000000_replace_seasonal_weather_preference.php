<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Whoever had switched the winter background off keeps a plain page without the weather. */
    public function up(): void
    {
        DB::table('users')->select('id', 'ui_preferences')
            ->where('ui_preferences', 'like', '%seasonal_weather%')
            ->chunkById(200, function ($users): void {
                foreach ($users as $user) {
                    $preferences = json_decode((string) $user->ui_preferences, true);

                    if (! is_array($preferences) || ! array_key_exists('seasonal_weather', $preferences)) {
                        continue;
                    }

                    if ($preferences['seasonal_weather'] === false) {
                        $preferences = ['background' => 'plain', 'hero_weather' => false, ...$preferences];
                    }

                    unset($preferences['seasonal_weather']);

                    DB::table('users')->where('id', $user->id)->update([
                        'ui_preferences' => json_encode($preferences, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        'updated_at' => DB::raw('updated_at'),
                    ]);
                }
            });
    }

    public function down(): void
    {
        // The old switch is not restored: its default was on, and the new choices say more than it did.
    }
};
