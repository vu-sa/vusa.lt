<?php

use App\Models\User;
use App\Support\MorphMap;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const array KEYS = ['password', 'remember_token', 'microsoft_token'];

    /** Old entries logged password hashes. Removed in SQL, so no value is ever read into PHP. */
    public function up(): void
    {
        $paths = collect(self::KEYS)->flatMap(fn (string $key): array => ["'$.attributes.{$key}'", "'$.old.{$key}'"])->implode(', ');

        DB::table('activity_log')
            ->select('id')
            ->where('subject_type', MorphMap::alias(User::class))
            ->where(function (Builder $query): void {
                foreach (self::KEYS as $key) {
                    $query->orWhere('attribute_changes', 'like', '%"'.$key.'"%');
                }
            })
            ->chunkById(500, function (Collection $entries) use ($paths): void {
                DB::table('activity_log')->whereIn('id', $entries->pluck('id'))->update([
                    'attribute_changes' => DB::raw("JSON_REMOVE(attribute_changes, {$paths})"),
                    'updated_at' => DB::raw('updated_at'),
                ]);
            });
    }

    public function down(): void {}
};
