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

    /** The old switch defaults to on, so whoever has both parts off needs it stored again. */
    public function down(): void
    {
        DB::table('users')
            ->where('ui_preferences->background', 'plain')
            ->where('ui_preferences->hero_weather', false)
            ->update(['ui_preferences->seasonal_weather' => false, 'updated_at' => DB::raw('updated_at')]);
    }
};
