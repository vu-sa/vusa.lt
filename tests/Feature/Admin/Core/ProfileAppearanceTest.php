<?php

use App\Actions\Media\AddImageMedia;
use App\Models\Institution;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->where('type', 'padalinys')->first();
    $this->user = makeUser($this->tenant);
});

/** Gives a tenant a primary institution with a photo. */
function tenantPhoto(Tenant $tenant): Institution
{
    $institution = Institution::factory()->for($tenant)->create();
    app(AddImageMedia::class)->execute($institution, UploadedFile::fake()->image('photo.jpg'), 'image');
    $tenant->update(['primary_institution_id' => $institution->id]);

    return $institution;
}

test('a guest is sent to login', function (): void {
    $this->get(route('profile.appearance'))->assertRedirect();
});

test('the page offers the photos of padaliniai, not of student clubs', function (): void {
    tenantPhoto($this->tenant);
    tenantPhoto(Tenant::factory()->create(['type' => 'pkp']));

    asUserWithInertia($this->user)->get(route('profile.appearance'))->assertInertia(fn (Assert $page) => $page
        ->component('Admin/ShowAppearance')
        ->has('tenantPhotos', 1)
        ->where('tenantPhotos.0.key', 'tenant:'.$this->tenant->id)
        ->where('ownPhoto.key', 'auto')
        ->has('communityPhotos', 10));
});

test('every community photo exists', function (): void {
    asUserWithInertia($this->user)->get(route('profile.appearance'))->assertInertia(fn (Assert $page) => $page
        ->where('communityPhotos', fn ($photos): bool => collect($photos)->every(fn (array $photo): bool => file_exists(public_path(rawurldecode($photo['url']))))));
});

test('Pradžia shows the chosen photo, and the padalinys\' own once the chosen one is gone', function (): void {
    $own = tenantPhoto($this->tenant);
    $other = Tenant::factory()->create(['type' => 'padalinys']);
    $chosen = tenantPhoto($other);
    $heroUrl = fn (string $url) => asUserWithInertia($this->user->fresh())->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('heroImage.url', $url));

    $this->user->setAppearance(['hero_photo' => 'tenant:'.$other->id]);
    $heroUrl($chosen->fresh()->imageData('image')['url']);

    $other->update(['primary_institution_id' => null]);
    $heroUrl($own->fresh()->imageData('image')['url']);

    $this->user->setAppearance(['hero_photo' => 'community:camp']);
    $heroUrl('/images/photos/stovykla.jpg');
});
