<?php

use App\Actions\Media\AddImageMedia;
use App\Enums\TenantType;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

pest()->use(RefreshDatabase::class);

test('the portrait endpoint requires authentication and the target user permission', function (): void {
    $tenant = Tenant::query()->first();
    $coordinator = makeTenantUserWithRole(ResponsibilitySeeder::REP_COORDINATION, $tenant);
    $member = makeUser($tenant);
    $url = route('api.v1.admin.users.photo', $member);

    $this->getJson($url)->assertUnauthorized();
    asUser(makeUser($tenant))->getJson($url)->assertForbidden();
    Storage::fake('spatieMediaLibrary');
    $media = app(AddImageMedia::class)->execute($member, UploadedFile::fake()->image('portrait.jpg', 1000, 1500), User::PHOTOS);
    $member->forceFill(['profile_photo_media_id' => $media->id])->save();
    asUser($coordinator)->getJson($url)->assertOk()->assertJsonPath('data.image.id', $media->id)
        ->assertJsonPath('data.image.width', 1000);
});

test('the card shows the duty in the most prominent institution, not the newest one', function (): void {
    $tenant = Tenant::factory()->create(['type' => TenantType::Padalinys]);
    $main = Institution::factory()->for($tenant)->create();
    $tenant->update(['primary_institution_id' => $main->id]);
    $member = User::factory()->create();
    $primary = Duty::factory()->for($main)->create();
    $minor = Duty::factory()->for(Institution::factory()->for($tenant))->create();
    $member->duties()->attach($primary, ['start_date' => now()->subYear()]);
    $member->duties()->attach($minor, ['start_date' => now()->subDay()]);

    asUser(makeAdminUser($tenant))->getJson(route('api.v1.admin.users.photo', $member))->assertOk()
        ->assertJsonPath('data.current_duty.name', $primary->getTranslation('name', app()->getLocale()))
        ->assertJsonPath('data.current_duties_count', 2);
});
