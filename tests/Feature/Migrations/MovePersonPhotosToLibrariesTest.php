<?php

use App\Models\Pivots\Dutiable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

pest()->use(RefreshDatabase::class);

test('legacy photos move without changing their IDs, caches or timestamps and roll back to their original slots', function (): void {
    $time = '2025-01-02 12:00:00';
    $person = User::factory()->create(['profile_photo_path' => '/profile.webp', 'profile_photo_focal_point' => '40% 60%']);
    $legacy = User::factory()->create(['profile_photo_path' => '/legacy.webp']);
    $named = User::factory()->create(['profile_photo_path' => 'VU Fotoklubas', 'profile_photo_focal_point' => '50% 50%']);
    $term = Dutiable::factory()->forUser($person)->create([
        'end_date' => '2025-01-01', 'additional_photo' => '/term.webp', 'additional_photo_focal_point' => '70% 30%',
    ]);
    $orphan = Dutiable::factory()->forDuty($term->duty)->create(['dutiable_id' => (string) Str::ulid()]);
    $migration = require database_path('migrations/2026_12_29_010000_move_person_photos_to_libraries.php');
    $migration->down();

    DB::table('users')->where('id', $person->id)->update(['deleted_at' => $time, 'updated_at' => $time]);
    DB::table('users')->where('id', $named->id)->update(['updated_at' => $time]);
    DB::table('dutiables')->where('id', $term->id)->update(['updated_at' => $time]);

    $media = fn (string $type, string $owner, string $slot) => DB::table('media')->insertGetId([
        'model_type' => $type, 'model_id' => $owner, 'collection_name' => $slot,
        'name' => 'Photo', 'file_name' => 'photo.webp', 'disk' => 'spatieMediaLibrary',
        'conversions_disk' => 'spatieMediaLibrary', 'size' => 80, 'manipulations' => '[]',
        'custom_properties' => '{}', 'generated_conversions' => '{}', 'responsive_images' => '[]', 'updated_at' => $time,
    ]);
    $profile = $media('user', $person->id, 'profile_photo');
    $assignment = $media('dutiable', $term->id, 'photo');
    $unmatched = $media('dutiable', $orphan->id, 'photo');

    $migration->up();

    foreach ([$profile, $assignment] as $id) {
        $this->assertDatabaseHas('media', [
            'id' => $id, 'model_type' => 'user', 'model_id' => $person->id, 'collection_name' => 'photos', 'updated_at' => $time,
        ]);
    }
    $this->assertDatabaseHas('media', ['id' => $unmatched, 'model_type' => 'dutiable', 'model_id' => $orphan->id, 'collection_name' => 'photo']);
    $this->assertDatabaseHas('users', [
        'id' => $person->id, 'profile_photo_media_id' => $profile, 'profile_photo_path' => '/profile.webp',
        'profile_photo_focal_point' => '40% 60%', 'updated_at' => $time,
    ]);
    $this->assertDatabaseHas('users', [
        'id' => $named->id, 'profile_photo_path' => null, 'profile_photo_focal_point' => null, 'updated_at' => $time,
    ]);
    $this->assertDatabaseHas('media', ['id' => $profile, 'uploaded_by' => null]);
    $this->assertDatabaseHas('users', ['id' => $legacy->id, 'profile_photo_media_id' => null, 'profile_photo_path' => '/legacy.webp']);
    $this->assertDatabaseHas('dutiables', [
        'id' => $term->id, 'photo_media_id' => $assignment, 'additional_photo' => '/term.webp',
        'additional_photo_focal_point' => '70% 30%', 'updated_at' => $time,
    ]);

    DB::table('dutiables')->where('id', $term->id)->update(['curator_lead_photo_media_id' => $profile, 'updated_at' => $time]);
    try {
        $migration->down();
        expect(Schema::hasColumn('users', 'profile_photo_media_id'))->toBeFalse()
            ->and(Schema::hasColumn('dutiables', 'curator_lead_photo_media_id'))->toBeFalse()
            ->and(Schema::hasColumn('media', 'uploaded_by'))->toBeFalse();
        $this->assertDatabaseHas('media', [
            'id' => $profile, 'model_id' => $person->id, 'collection_name' => 'profile_photo', 'updated_at' => $time,
        ]);
        $this->assertDatabaseHas('media', [
            'id' => $assignment, 'model_id' => $term->id, 'collection_name' => 'photo', 'updated_at' => $time,
        ]);
    } finally {
        $migration->up();
    }
});
