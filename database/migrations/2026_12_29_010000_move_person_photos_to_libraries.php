<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const array SLOTS = [
        'users' => ['profile_photo_media_id'],
        'dutiables' => ['photo_media_id', 'curators_photo_media_id'],
    ];

    public function up(): void
    {
        foreach (self::SLOTS as $table => $columns) {
            foreach ($columns as $column) {
                if (DB::getDriverName() === 'sqlite') {
                    // Inline references avoid rebuilding parent tables during a SQLite transaction.
                    DB::statement("ALTER TABLE {$table} ADD COLUMN {$column} INTEGER REFERENCES media(id) ON DELETE SET NULL");
                    Schema::table($table, fn (Blueprint $blueprint) => $blueprint->index($column));
                } else {
                    Schema::table($table, fn (Blueprint $blueprint) => $blueprint
                        ->foreignId($column)->nullable()->index()->constrained('media')->nullOnDelete());
                }
            }
        }

        DB::table('media')->join('users', 'users.id', '=', 'media.model_id')
            ->whereIn('media.model_type', ['user', 'App\\Models\\User'])
            ->where('media.collection_name', 'profile_photo')
            ->select('media.id', 'users.id as person_id')
            ->chunkById(1000, function ($photos): void {
                foreach ($photos as $photo) {
                    $this->move($photo->id, 'user', $photo->person_id, 'photos');
                    $this->reference('users', $photo->person_id, 'profile_photo_media_id', $photo->id);
                }
            }, 'media.id', 'id');

        DB::table('media')
            ->join('dutiables', 'dutiables.id', '=', 'media.model_id')
            ->join('users', 'users.id', '=', 'dutiables.dutiable_id')
            ->whereIn('media.model_type', ['dutiable', 'App\\Models\\Pivots\\Dutiable'])
            ->whereIn('dutiables.dutiable_type', ['user', 'App\\Models\\User'])
            ->where('media.collection_name', 'photo')
            ->select('media.id', 'users.id as person_id', 'dutiables.id as term_id')
            ->chunkById(1000, function ($photos): void {
                foreach ($photos as $photo) {
                    $this->move($photo->id, 'user', $photo->person_id, 'photos');
                    $this->reference('dutiables', $photo->term_id, 'photo_media_id', $photo->id);
                }
            }, 'media.id', 'id');
    }

    public function down(): void
    {
        // Once moved back, a shared photo is skipped by later slots, so the profile wins.
        $this->restore('users', 'profile_photo_media_id', 'user', 'profile_photo');
        $this->restore('dutiables', 'photo_media_id', 'dutiable', 'photo');
        $this->restore('dutiables', 'curators_photo_media_id', 'dutiable', 'photo');

        foreach (self::SLOTS as $table => $columns) {
            Schema::table($table, function (Blueprint $blueprint) use ($columns): void {
                foreach ($columns as $column) {
                    if (DB::getDriverName() !== 'sqlite') {
                        $blueprint->dropForeign([$column]);
                    }
                    $blueprint->dropIndex([$column]);
                    $blueprint->dropColumn($column);
                }
            });
        }
    }

    private function restore(string $table, string $column, string $type, string $collection): void
    {
        DB::table($table)->whereNotNull($column)->select('id', $column)
            ->chunkById(1000, function ($owners) use ($table, $column, $type, $collection): void {
                foreach ($owners as $owner) {
                    if ($table === 'dutiables' && DB::table('media')->where('model_type', $type)
                        ->where('model_id', $owner->id)->where('collection_name', $collection)->exists()) {
                        continue;
                    }

                    DB::table('media')->where('id', $owner->{$column})
                        ->where('model_type', 'user')->where('collection_name', 'photos')
                        ->update($this->ownership($type, $owner->id, $collection));
                }
            });
    }

    private function move(int $id, string $type, string $owner, string $collection): void
    {
        DB::table('media')->where('id', $id)->update($this->ownership($type, $owner, $collection));
    }

    private function ownership(string $type, string $id, string $collection): array
    {
        return [
            'model_type' => $type,
            'model_id' => $id,
            'collection_name' => $collection,
            'updated_at' => DB::raw('updated_at'),
        ];
    }

    private function reference(string $table, string $owner, string $column, int $media): void
    {
        DB::table($table)->where('id', $owner)->whereNull($column)->update([
            $column => $media,
            'updated_at' => DB::raw('updated_at'),
        ]);
    }
};
