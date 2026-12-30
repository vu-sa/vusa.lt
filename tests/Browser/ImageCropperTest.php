<?php

use App\Actions\Media\AddImageMedia;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

pest()->use(RefreshDatabase::class);

it('changes crop proportions and fits phone and tablet screens', function (): void {
    $user = makeUser(Tenant::query()->first());
    config(['media-library.queue_conversions_by_default' => false]);
    Storage::fake('spatieMediaLibrary', ['url' => '/__profile-photo']);
    $photo = app(AddImageMedia::class)->execute($user, UploadedFile::fake()->image('photo.jpg', 1200, 800), User::PHOTOS);
    $user->forceFill(['profile_photo_media_id' => $photo->id])->save();
    Route::get('/__profile-photo/{path}', fn (string $path) => response(Storage::disk('spatieMediaLibrary')->get($path), 200, ['Content-Type' => 'image/webp']))->where('path', '.*');

    $page = loginAsAdmin($user, '/mano/profile');
    waitForInertiaRender($page);
    $page->click('[data-testid="photo-place-profile"]');
    $page->click('button:has-text("Apkirpti")');
    $page->assertVisible('[data-slot="image-cropper"]');
    $page->page()->waitForSelector('button:has-text("Išsaugoti kadrą"):not([disabled])');
    expect($page->script('document.querySelector("cropper-selection").width / document.querySelector("cropper-image").getBoundingClientRect().width'))
        ->toBeGreaterThan(0.5);

    foreach ([390, 820, 1440] as $width) {
        $page->resize($width, 900);

        expect($page->script('document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue()
            ->and($page->script('document.querySelector("[data-slot=dialog-content]").getBoundingClientRect().bottom <= window.innerHeight'))->toBeTrue();
    }

    $page->select('select[aria-label="Proporcijos"]', '16/9');
    expect($page->script('document.querySelector("cropper-selection").aspectRatio'))->toBe(16 / 9);
    $page->select('select[aria-label="Proporcijos"]', 'free');
    expect($page->script('document.querySelector("cropper-selection").aspectRatio'))->toBe(0);

    $page->assertNoJavaScriptErrors();
});
