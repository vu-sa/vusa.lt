<?php

use App\Models\Calendar;
use App\Models\Document;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\News;
use App\Models\Page;
use App\Models\PublicInstitution;
use App\Models\PublicNews;
use App\Models\PublicPage;
use App\Models\Resource;
use App\Models\User;
use App\Services\Typesense\TypesenseCollectionConfig;
use App\Services\Typesense\TypesenseManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Scout\EngineManager;
use Laravel\Scout\Engines\NullEngine;

pest()->use(RefreshDatabase::class);

test('typesense manager detects proper configuration', function (): void {
    // With proper API key, should be configured
    config(['scout.typesense.client-settings.api_key' => 'test-api-key-123']);
    expect(TypesenseManager::isConfigured())->toBeTrue();

    // With empty API key, should not be configured
    config(['scout.typesense.client-settings.api_key' => '']);
    expect(TypesenseManager::isConfigured())->toBeFalse();

    // With null API key, should not be configured
    config(['scout.typesense.client-settings.api_key' => null]);
    expect(TypesenseManager::isConfigured())->toBeFalse();
});

test('a calendar event is indexed with the moment it ends', function (): void {
    $start = now()->subDay()->startOfSecond();
    $ongoing = Calendar::factory()->create(['is_draft' => false, 'date' => $start, 'end_date' => $start->copy()->addDays(3)]);
    $single = Calendar::factory()->create(['is_draft' => false, 'date' => $start, 'end_date' => null]);

    expect($ongoing->toSearchableArray()['ends_at'])->toBe($start->copy()->addDays(3)->timestamp)
        ->and($single->toSearchableArray()['ends_at'])->toBe($start->timestamp);
});

test('active documents and published calendar events are searchable', function (): void {
    // Test News model searchability logic
    $news = News::factory()->create([
        'draft' => false,
        'publish_time' => now()->subHour(),
    ]);
    expect($news->shouldBeSearchable())->toBeTrue();

    // Test Page model searchability logic
    $page = Page::factory()->create(['is_active' => true]);
    expect($page->shouldBeSearchable())->toBeTrue();

    // Test Document model searchability logic
    $document = Document::factory()->active()->create();
    expect($document->shouldBeSearchable())->toBeTrue();

    // Test Calendar model searchability logic
    $calendar = Calendar::factory()->create(['is_draft' => false]);
    expect($calendar->shouldBeSearchable())->toBeTrue();
});

test('search arrays contain required fields', function (): void {
    $news = News::factory()->create([
        'draft' => false,
        'publish_time' => now()->subHour(),
    ]);
    $searchArray = $news->toSearchableArray();

    expect($searchArray)->toHaveKey('id')
        ->and($searchArray)->toHaveKey('title')
        ->and($searchArray)->toHaveKey('lang');

    $document = Document::factory()->active()->create();
    $docSearchArray = $document->toSearchableArray();

    expect($docSearchArray)->toHaveKey('id')
        ->and($docSearchArray)->toHaveKey('title')
        ->and($docSearchArray)->toHaveKey('language')
        ->and($docSearchArray)->toHaveKey('content_type')
        ->and($docSearchArray)->toHaveKey('tenant_shortname');
});

test('draft/inactive documents and calendar events are not searchable', function (): void {
    // Test that inactive documents are not searchable
    $inactiveDocument = Document::factory()->inactive()->create();
    expect($inactiveDocument->shouldBeSearchable())->toBeFalse();

    // Test that draft calendar events are not searchable
    $draftCalendar = Calendar::factory()->create(['is_draft' => true]);
    expect($draftCalendar->shouldBeSearchable())->toBeFalse()
        ->and($draftCalendar->toSearchableArray())->toBe([]);
});

test('the admin news index includes drafts and scheduled articles', function (): void {
    // News (admin index) covers everything non-trashed, regardless of publish status —
    // that's what makes drafts/scheduled articles findable in admin search and the
    // "other language" picker. PublicNews carries the actual publication gating.
    $published = News::factory()->create(['draft' => false, 'publish_time' => now()->subHour()]);
    $draft = News::factory()->create(['draft' => true]);
    $scheduled = News::factory()->create(['draft' => false, 'publish_time' => now()->addDay()]);

    expect($published->shouldBeSearchable())->toBeTrue()
        ->and($draft->shouldBeSearchable())->toBeTrue()
        ->and($scheduled->shouldBeSearchable())->toBeTrue();
});

test('the public news index excludes drafts and scheduled articles', function (): void {
    $published = News::factory()->create(['draft' => false, 'publish_time' => now()->subHour()]);
    $draft = News::factory()->create(['draft' => true]);
    $scheduled = News::factory()->create(['draft' => false, 'publish_time' => now()->addDay()]);

    expect(PublicNews::find($published->id)->shouldBeSearchable())->toBeTrue()
        ->and(PublicNews::find($draft->id)->shouldBeSearchable())->toBeFalse()
        ->and(PublicNews::find($scheduled->id)->shouldBeSearchable())->toBeFalse();
});

test('the admin pages index includes inactive pages', function (): void {
    $active = Page::factory()->create(['is_active' => true]);
    $inactive = Page::factory()->create(['is_active' => false]);

    expect($active->shouldBeSearchable())->toBeTrue()
        ->and($inactive->shouldBeSearchable())->toBeTrue();
});

test('the admin pages document supports short tenant names and title sorting', function (): void {
    $page = Page::factory()->create(['is_active' => true]);

    $document = $page->toSearchableArray();
    $publicDocument = PublicPage::findOrFail($page->id)->toSearchableArray();
    $fields = collect(config('scout.typesense.model-settings.'.Page::class.'.collection-schema.fields'));

    expect($document['tenant_shortname'])->toBe($page->tenant->shortname)
        ->and($publicDocument)->not->toHaveKey('tenant_shortname')
        ->and($fields->firstWhere('name', 'title')['sort'])->toBeTrue()
        ->and($fields->firstWhere('name', 'tenant_shortname'))->not->toBeNull();
});

test('the public pages index excludes inactive pages', function (): void {
    $active = Page::factory()->create(['is_active' => true]);
    $inactive = Page::factory()->create(['is_active' => false]);

    expect(PublicPage::find($active->id)->shouldBeSearchable())->toBeTrue()
        ->and(PublicPage::find($inactive->id)->toSearchableArray())->toBe([]);
});

test('inactive institutions emit no public search payload for an upsert', function (): void {
    $institution = Institution::factory()->archived()->create();

    expect(PublicInstitution::findOrFail($institution->id)->toSearchableArray())->toBe([]);
});

test('duty search array carries index-aligned member ids for current and previous members', function (): void {
    $duty = Duty::factory()->create();

    $current = User::factory()->create(['name' => 'Current Member']);
    $previous = User::factory()->create(['name' => 'Previous Member']);

    $current->duties()->attach($duty->id, ['start_date' => now()->subMonth(), 'end_date' => null]);
    $previous->duties()->attach($duty->id, ['start_date' => now()->subYear(), 'end_date' => now()->subMonth()]);

    $array = $duty->fresh()->toSearchableArray();

    expect($array)->toHaveKey('current_user_names')
        ->and($array)->toHaveKey('current_user_ids')
        ->and($array)->toHaveKey('previous_user_names')
        ->and($array)->toHaveKey('previous_user_ids')
        ->and($array['current_user_names'])->toContain('Current Member')
        ->and($array['current_user_ids'])->toContain((string) $current->id)
        // Names and ids share the same index so the detail pane can zip them into links.
        ->and($array['current_user_ids'])->toHaveSameSize($array['current_user_names'])
        ->and($array['previous_user_ids'])->toContain((string) $previous->id);
});

test('duty, institution and resource search arrays coalesce a missing lt name to an empty string, not null', function (): void {
    // Typesense's name_lt field is required (non-optional) for these collections. A
    // null value here 500s the whole import job with "Field `name_lt` must be a
    // string" — hit in production by soft-deleted legacy duties/institutions whose
    // `name` column was never populated, reindexed via Institution::reindexDuties().
    $duty = Duty::factory()->create();
    DB::table('duties')->where('id', $duty->id)->update(['name' => null]);
    expect($duty->fresh()->toSearchableArray()['name_lt'])->toBe('');

    $institution = Institution::factory()->create();
    DB::table('institutions')->where('id', $institution->id)->update(['name' => null]);
    expect($institution->fresh()->toSearchableArray()['name_lt'])->toBe('');

    $resource = Resource::factory()->create();
    DB::table('resources')->where('id', $resource->id)->update(['name' => '{}']);
    expect($resource->fresh()->toSearchableArray()['name_lt'])->toBe('');
});

test('user search array carries current and previous duties with aligned ids', function (): void {
    $user = User::factory()->create();

    $currentDuty = Duty::factory()->create();
    $previousDuty = Duty::factory()->create();

    $user->duties()->attach($currentDuty->id, ['start_date' => now()->subMonth(), 'end_date' => null]);
    $user->duties()->attach($previousDuty->id, ['start_date' => now()->subYear(), 'end_date' => now()->subMonth()]);

    $array = $user->fresh()->toSearchableArray();

    expect($array)->toHaveKey('current_duty_names')
        ->and($array)->toHaveKey('current_duty_ids')
        ->and($array)->toHaveKey('previous_duty_names')
        ->and($array)->toHaveKey('previous_duty_ids')
        ->and($array['current_duty_ids'])->toContain((string) $currentDuty->id)
        ->and($array['current_duty_ids'])->toHaveSameSize($array['current_duty_names'])
        ->and($array['previous_duty_ids'])->toContain((string) $previousDuty->id)
        // The current duty must not leak into the previous-duty buckets.
        ->and($array['previous_duty_ids'])->not->toContain((string) $currentDuty->id)
        // Raw term dates stay index-aligned so the client can derive the active-years span.
        ->and($array['term_start_dates'])->toEqualCanonicalizing([now()->subMonth()->toDateString(), now()->subYear()->toDateString()])
        ->and($array['term_end_dates'])->toEqualCanonicalizing(['', now()->subMonth()->toDateString()]);
});

test('user search array dates the last term only once every term has an end', function (): void {
    $user = User::factory()->create();
    $lastTermDay = fn (): int => $user->fresh()->toSearchableArray()['last_term_day'];
    $farFuture = 253402214400;

    expect($lastTermDay())->toBe($farFuture);

    $user->duties()->attach(Duty::factory()->create()->id, ['start_date' => '2019-07-01', 'end_date' => '2020-06-30']);
    $user->duties()->attach(Duty::factory()->create()->id, ['start_date' => '2018-07-01', 'end_date' => '2019-06-30']);
    expect(gmdate('Y-m-d H:i', $lastTermDay()))->toBe('2020-06-30 00:00');

    $user->duties()->attach(Duty::factory()->create()->id, ['start_date' => '2021-07-01', 'end_date' => null]);
    expect($lastTermDay())->toBe($farFuture);
});

test('user search array exposes non-indexed profile_photo_url from media thumb or cached column without exposing users publicly', function (): void {
    Storage::fake('spatieMediaLibrary');

    $withoutPhoto = User::factory()->create(['profile_photo_path' => null]);
    $withCachedPath = User::factory()->create(['profile_photo_path' => '/uploads/media/legacy-thumb.webp']);
    $withMedia = User::factory()->create(['profile_photo_path' => null]);
    $media = $withMedia->addMedia(UploadedFile::fake()->image('avatar.jpg', 200, 200))
        ->toMediaCollection(User::PHOTOS);
    $media->markAsConversionGenerated('thumb');
    $withMedia->forceFill(['profile_photo_media_id' => $media->id])->save();

    $userFields = collect(config('scout.typesense.model-settings.'.User::class.'.collection-schema.fields'));
    $photoField = $userFields->firstWhere('name', 'profile_photo_url');

    expect($withoutPhoto->toSearchableArray()['profile_photo_url'])->toBeNull()
        ->and($withCachedPath->toSearchableArray()['profile_photo_url'])->toBe('/uploads/media/legacy-thumb.webp')
        ->and($withMedia->fresh()->toSearchableArray()['profile_photo_url'])->toBe($media->getUrl('thumb'))
        ->and($photoField)->toMatchArray(['name' => 'profile_photo_url', 'type' => 'string', 'optional' => true, 'index' => false])
        ->and(TypesenseCollectionConfig::getPublicCollections())->not->toHaveKey('users')
        ->and(array_column(TypesenseCollectionConfig::getPublicCollections(), 'model'))->not->toContain(User::class);
});

test('updating a user profile photo media reindexes the user unless soft-deleted', function (): void {
    $writes = [];
    $engine = new class($writes) extends NullEngine
    {
        /** @param list<string> $writes */
        public function __construct(public array &$writes) {}

        public function update($models): void
        {
            foreach ($models as $model) {
                $this->writes[] = $model->searchableAs().':'.$model->getScoutKey();
            }
        }
    };
    $manager = app(EngineManager::class);
    $manager->extend('typesense', fn () => $engine);
    $manager->forgetEngines();

    $live = User::factory()->create();
    $trashed = User::factory()->create();
    $trashed->delete();
    $writes = [];

    $live->afterImageMediaChanged('profile_photo');
    $trashed->afterImageMediaChanged('profile_photo');

    expect($writes)->toContain($live->searchableAs().':'.$live->id)
        ->and($writes)->not->toContain($trashed->searchableAs().':'.$trashed->id);
});

test('document search array carries non-indexed has_thumbnail boolean', function (): void {
    $withoutThumbnail = Document::factory()->active()->create(['thumbnail_path' => null]);
    $withThumbnail = Document::factory()->active()->create(['thumbnail_path' => 'document-thumbnails/1.webp']);

    $docFields = collect(config('scout.typesense.model-settings.'.Document::class.'.collection-schema.fields'));
    $thumbField = $docFields->firstWhere('name', 'has_thumbnail');

    expect($withoutThumbnail->toSearchableArray()['has_thumbnail'])->toBeFalse()
        ->and($withThumbnail->toSearchableArray()['has_thumbnail'])->toBeTrue()
        ->and($thumbField)->toMatchArray(['name' => 'has_thumbnail', 'type' => 'bool', 'optional' => true, 'index' => false]);
});
