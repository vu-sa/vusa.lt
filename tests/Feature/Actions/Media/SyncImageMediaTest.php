<?php

use App\Actions\Media\AddImageMedia;
use App\Actions\Media\SyncImageMedia;
use App\Models\Banner;
use App\Models\Institution;
use App\Models\News;
use App\Models\Page;
use App\Models\PendingUpload;
use App\Models\Pivots\Dutiable;
use App\Models\Role;
use App\Models\Tenant;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('spatieMediaLibrary');
    $this->tenant = Tenant::query()->first();
    $this->admin = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->tenant);
    $this->banner = Banner::factory()->for($this->tenant)->create();
});

test('a staged upload moves onto the record without copying its files', function (): void {
    $staged = stageImage($this->admin);
    $path = $staged->getPathRelativeToRoot();

    app(SyncImageMedia::class)->execute($this->banner, 'image', ['id' => $staged->id, 'alt' => 'Partnerio logotipas'], $this->admin);

    $media = $this->banner->refresh()->getFirstMedia('image');

    expect($media->id)->toBe($staged->id)
        ->and($media->getCustomProperty('alt'))->toBe('Partnerio logotipas')
        ->and(PendingUpload::query()->count())->toBe(0);
    Storage::disk('spatieMediaLibrary')->assertExists($path);
});

test('a new image replaces the previous one', function (): void {
    $first = stageImage($this->admin);
    app(SyncImageMedia::class)->execute($this->banner, 'image', ['id' => $first->id], $this->admin);

    $second = stageImage($this->admin, 'new.png');
    app(SyncImageMedia::class)->execute($this->banner, 'image', ['id' => $second->id], $this->admin);

    expect($this->banner->refresh()->getMedia('image')->pluck('id')->all())->toBe([$second->id])
        ->and(Media::query()->find($first->id))->toBeNull();
});

test('a rolled-back replacement keeps the previous image\'s files', function (): void {
    $first = stageImage($this->admin);
    app(SyncImageMedia::class)->execute($this->banner, 'image', ['id' => $first->id], $this->admin);
    $path = $first->refresh()->getPathRelativeToRoot();

    DB::beginTransaction();
    app(SyncImageMedia::class)->execute($this->banner, 'image', ['id' => stageImage($this->admin, 'new.png')->id], $this->admin);
    DB::rollBack();

    expect($this->banner->refresh()->getFirstMedia('image')->id)->toBe($first->id);
    Storage::disk('spatieMediaLibrary')->assertExists($path);
});

test('another person\'s staged upload cannot be claimed', function (): void {
    $staged = stageImage(makeUser($this->tenant));

    app(SyncImageMedia::class)->execute($this->banner, 'image', ['id' => $staged->id], $this->admin);
})->throws(ValidationException::class);

test('an image of a record the actor cannot see is not copied', function (): void {
    $otherBanner = Banner::factory()->for(Tenant::query()->whereKeyNot($this->tenant->id)->first())->create();
    $foreign = app(AddImageMedia::class)->execute($otherBanner, UploadedFile::fake()->image('x.png'), 'image');

    expect(fn () => app(SyncImageMedia::class)->execute($this->banner, 'image', ['id' => $foreign->id], $this->admin))
        ->toThrow(ValidationException::class)
        ->and($otherBanner->getMedia('image'))->toHaveCount(1);
});

test('an image of a record the actor can see is copied, not moved', function (): void {
    $source = Banner::factory()->for($this->tenant)->create();
    $original = app(AddImageMedia::class)->execute($source, UploadedFile::fake()->image('x.png'), 'image');

    app(SyncImageMedia::class)->execute($this->banner, 'image', ['id' => $original->id], $this->admin);

    $copy = $this->banner->refresh()->getFirstMedia('image');

    expect($copy->id)->not->toBe($original->id)
        ->and($source->refresh()->getFirstMedia('image')->id)->toBe($original->id);
});

test('null removes the image', function (): void {
    $staged = stageImage($this->admin);
    app(SyncImageMedia::class)->execute($this->banner, 'image', ['id' => $staged->id], $this->admin);

    app(SyncImageMedia::class)->execute($this->banner, 'image', null, $this->admin);

    expect($this->banner->refresh()->getMedia('image'))->toBeEmpty();
});

test('without an id the current image is kept and only its properties change', function (): void {
    $staged = stageImage($this->admin);
    app(SyncImageMedia::class)->execute($this->banner, 'image', ['id' => $staged->id], $this->admin);

    app(SyncImageMedia::class)->execute($this->banner, 'image', ['id' => null, 'alt' => 'Naujas aprašas'], $this->admin);

    $media = $this->banner->refresh()->getFirstMedia('image');

    expect($media->id)->toBe($staged->id)
        ->and($media->getCustomProperty('alt'))->toBe('Naujas aprašas');
});

test('a non-super-admin can copy an assignment photo only within their granted tenant scope', function (): void {
    $role = Role::create(['name' => 'Assignment photo reader', 'guard_name' => 'web']);
    $role->givePermissionTo('dutiables.read.padalinys');
    $duty = $this->admin->duties()->first();
    $duty->assignRole($role);
    $source = Dutiable::factory()->forDuty($duty)->forUser($this->admin)->create();
    $destination = Dutiable::factory()->forDuty($duty)->forUser($this->admin)->create();
    $original = app(AddImageMedia::class)->execute($source, UploadedFile::fake()->image('assignment.png'), 'photo');

    app(SyncImageMedia::class)->execute($destination, 'photo', ['id' => $original->id], $this->admin);

    expect($this->admin->isSuperAdmin())->toBeFalse()
        ->and($destination->fresh()->getFirstMedia('photo')->id)->not->toBe($original->id)
        ->and($source->fresh()->getFirstMedia('photo')->id)->toBe($original->id);

    $foreign = Dutiable::factory()->create();
    $foreignImage = app(AddImageMedia::class)->execute($foreign, UploadedFile::fake()->image('foreign.png'), 'photo');
    expect(fn () => app(SyncImageMedia::class)->execute($destination, 'photo', ['id' => $foreignImage->id], $this->admin))
        ->toThrow(ValidationException::class);
});

test('image upload, metadata edits, replacement and removal still work', function (string $model, string $collection): void {
    $owner = $model::factory()->for($this->tenant)->create();
    $first = stageImage($this->admin);
    $sync = app(SyncImageMedia::class);

    $sync->execute($owner, $collection, ['id' => $first->id, 'author' => 'Jonas'], $this->admin);

    expect($owner->fresh()->imageData($collection)['id'])->toBe($first->id)
        ->and($owner->fresh()->imageData($collection)['author'])->toBe('Jonas');
    Storage::disk('spatieMediaLibrary')->assertExists($first->fresh()->getPathRelativeToRoot());

    $sync->execute($owner, $collection, ['id' => null, 'author' => 'Ona', 'focal_point' => '40% 60%'], $this->admin);

    expect($owner->fresh()->imageData($collection)['author'])->toBe('Ona')
        ->and($owner->fresh()->imageData($collection)['focal_point'])->toBe('40% 60%');

    $second = stageImage($this->admin, 'replacement.png');
    $sync->execute($owner, $collection, ['id' => $second->id], $this->admin);

    expect($owner->fresh()->getMedia($collection)->modelKeys())->toBe([$second->id]);
    $this->assertModelMissing($first);

    $sync->execute($owner, $collection, null, $this->admin);

    expect($owner->fresh()->imageData($collection))->toBeNull();
    $this->assertModelMissing($second);
})->with([
    'news' => [News::class, 'image'],
    'banner' => [Banner::class, 'image'],
    'institution' => [Institution::class, 'image'],
    'page' => [Page::class, 'featured_image'],
]);

test('properties without an image change nothing', function (string $model): void {
    $owner = $model::factory()->for($this->tenant)->create();

    app(SyncImageMedia::class)->execute($owner, 'image', ['id' => null, 'author' => 'Ona', 'focal_point' => '40% 60%'], $this->admin);

    expect($owner->fresh()->imageData('image'))->toBeNull();
    $this->assertModelExists($owner);
})->with([News::class, Institution::class]);
