<?php

use App\Models\Tenant;
use App\Models\User;
use App\Services\SeasonTreePicture;
use App\Settings\SeasonSettings;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('public');
    $this->travelTo(CarbonImmutable::parse('2026-12-20 12:00:00', 'Europe/Vilnius'));
    $settings = app(SeasonSettings::class);
    $settings->enabled = true;
    $settings->save();
    $this->admin = makeAdminUser(Tenant::query()->first());
    $this->url = route('api.v1.admin.seasonTree.picture.save', 2026);
});

function treePictureFile(int $width = SeasonTreePicture::WIDTH, string $name = 'tree.jpg'): UploadedFile
{
    return UploadedFile::fake()->image($name, $width, SeasonTreePicture::HEIGHT);
}

test('a super admin saves pictures and the newest one is used', function (): void {
    asUser($this->admin)->postJson($this->url, ['picture' => treePictureFile()])->assertOk();
    $this->travel(1)->hours();
    $this->postJson($this->url, ['picture' => treePictureFile()])->assertOk();

    $latest = app(SeasonTreePicture::class)->latest(2026);

    expect(Storage::disk('public')->files('season-tree'))->toHaveCount(2)
        ->and($latest['takenAt']->equalTo(now()->startOfSecond()))->toBeTrue()
        ->and(app(SeasonTreePicture::class)->latest(2025))->toBeNull();
});

test('others cannot save a picture', function (): void {
    asUser(User::factory()->create())->postJson($this->url, ['picture' => treePictureFile()])->assertForbidden();

    expect(Storage::disk('public')->files('season-tree'))->toBeEmpty();
});

test('a picture of the wrong size or format is refused', function (Closure $file): void {
    asUser($this->admin)->postJson($this->url, ['picture' => $file()])->assertJsonValidationErrors('picture');
})->with([
    'size' => [fn () => treePictureFile(600)],
    'format' => [fn () => treePictureFile(name: 'tree.png')],
]);

test('a locked tree takes no more pictures', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-25 00:00:00', 'Europe/Vilnius'));

    asUser($this->admin)->postJson($this->url, ['picture' => treePictureFile()])->assertJsonValidationErrors('year');
});
