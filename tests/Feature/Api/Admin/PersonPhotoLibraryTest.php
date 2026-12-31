<?php

use App\Actions\Media\SyncPersonPhoto;
use App\Enums\SystemDutyType;
use App\Listeners\RefreshImageCacheAfterConversion;
use App\Models\Content;
use App\Models\ContentPart;
use App\Models\Duty;
use App\Models\DutyType;
use App\Models\Institution;
use App\Models\Pivots\Dutiable;
use App\Models\Tenant;
use App\Models\User;
use App\Services\SystemDutyTypes;
use App\Settings\DutyTypeSettings;
use App\Support\Media\ImageConversions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\Conversions\Conversion;
use Spatie\MediaLibrary\Conversions\Events\ConversionHasBeenCompletedEvent;
use Spatie\MediaLibrary\Conversions\Jobs\PerformConversionsJob;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('spatieMediaLibrary');
    $this->tenant = Tenant::query()->firstOrFail();
    $this->person = makeUser($this->tenant);
    $this->duty = Duty::factory()->for(Institution::factory()->for($this->tenant))->create();
    $this->term = Dutiable::factory()->forDuty($this->duty)->forUser($this->person)->active()->create();
    $this->editor = makeTenantUserWithPermissions(['users.update.padalinys'], $this->tenant);
    $this->manager = makeTenantUserWithPermissions(['duties.update.padalinys'], $this->tenant);
});

test('each viewer sees the photos their access allows', function (): void {
    $profile = setPersonPhoto($this->person, 'profile_photo');
    $sync = app(SyncPersonPhoto::class);
    $ownUpload = stageImage($this->manager);
    $sync->execute($this->term, 'photo', ['id' => $ownUpload->id], $this->manager);
    $sync->execute($this->term, 'photo', null, $this->manager);
    $private = $sync->upload($this->person, ['id' => stageImage($this->person)->id], $this->person);
    $url = route('api.v1.admin.users.photos.index', $this->person);

    foreach ([$this->person, $this->editor] as $actor) {
        asUser($actor)->getJson($url)->assertOk()->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.id', $private->id)->assertJsonPath('data.0.can_delete', true);
    }
    asUser($this->manager)->getJson($url)->assertOk()->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.id', $ownUpload->id)
        ->assertJsonPath('data.1.id', $profile->id)
        ->assertJsonPath('data.1.uses', [['slot' => 'profile', 'dutiable_id' => null, 'label' => null]])
        ->assertJsonPath('data.1.can_delete', false);
    asUser(makeUser($this->tenant))->getJson($url)->assertForbidden();
});

test('an actor who can assign a person may see their used photos before assigning them', function (): void {
    $person = User::factory()->create();
    $profile = setPersonPhoto($person, 'profile_photo');

    asUser($this->manager)->getJson(route('api.v1.admin.users.photos.index', $person))
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $profile->id);
});

test('only full viewers upload or delete and deletion is scoped to the library', function (): void {
    $this->person->update(['profile_photo_path' => '/legacy.jpg']);
    $upload = stageImage($this->person);
    $store = route('api.v1.admin.users.photos.store', $this->person);
    $delete = route('api.v1.admin.users.photos.destroy', [$this->person, $upload->id]);

    asUser($this->manager)->postJson($store, ['photo_media' => ['id' => $upload->id]])->assertForbidden();
    asUser($this->person)->postJson($store, ['photo_media' => ['id' => $upload->id]])->assertCreated()
        ->assertJsonPath('data.id', $upload->id)->assertJsonPath('data.uses', [])
        ->assertJsonPath('data.uploaded_by', $this->person->name)
        ->assertJsonPath('data.uploaded_at', today()->toDateString());
    expect($this->person->fresh()->profile_photo_path)->toBe('/legacy.jpg');

    asUser($this->manager)->deleteJson($delete)->assertForbidden();
    $stranger = User::factory()->create();
    asUser($stranger)->deleteJson(route('api.v1.admin.users.photos.destroy', [$stranger, $upload->id]))->assertNotFound();
    asUser($this->editor)->deleteJson($delete)->assertOk();
    $this->assertModelMissing($upload);
});

test('a limited editor can reuse a photo with unchanged properties but cannot change a shared property', function (): void {
    $photo = setPersonPhoto($this->person, 'profile_photo', ['alt' => 'Portrait']);
    $url = route('dutiables.update', $this->term);

    asUser($this->manager)->patch($url, ['photo_media' => ['id' => $photo->id, 'alt' => 'Portrait']])
        ->assertSessionHasNoErrors();
    asUser($this->manager)->patch($url, ['photo_media' => ['id' => null, 'alt' => 'Changed']])
        ->assertSessionHasErrors('photo_media');
    expect($this->term->fresh()->imageData('photo')['alt'])->toBe('Portrait');
});

test('conversion refresh and deletion reach all three slots sharing one photo', function (): void {
    Queue::fake([PerformConversionsJob::class]);
    $root = DutyType::factory()->create();
    $child = DutyType::factory()->create(['parent_id' => $root->id]);
    $this->duty->types()->attach($child);
    app(DutyTypeSettings::class)->fill([SystemDutyType::IntegrationCoordinator->settingKey() => $root->id])->save();
    app(SystemDutyTypes::class)->flush();

    $photo = setPersonPhoto($this->person, 'profile_photo', ['focal_point' => '40% 60%']);
    asUser($this->person)->patch(route('profile.photos.update', $photo->id), ['terms' => [
        ['id' => $this->term->id, 'slot' => 'photo', 'used' => true],
        ['id' => $this->term->id, 'slot' => 'curator_lead_photo', 'used' => true],
    ]])->assertSessionHasNoErrors();

    foreach (array_keys(ImageConversions::WIDTHS) as $conversion) {
        $photo->markAsConversionGenerated($conversion);
    }
    app(RefreshImageCacheAfterConversion::class)->handle(new ConversionHasBeenCompletedEvent($photo, new Conversion('thumb')));
    $thumb = $photo->fresh()->getUrl('thumb');
    $path = parse_url($thumb, PHP_URL_PATH);
    expect($this->person->fresh()->profile_photo_path)->toEndWith($path)
        ->and($this->term->fresh()->additional_photo)->toEndWith($path);

    asUser($this->person)->getJson(route('api.v1.admin.users.photos.index', $this->person))
        ->assertJsonPath('data.0.uses', [
            ['slot' => 'profile', 'dutiable_id' => null, 'label' => null],
            ['slot' => 'term', 'dutiable_id' => $this->term->id, 'label' => $this->duty->name],
            ['slot' => 'curator_lead', 'dutiable_id' => $this->term->id, 'label' => $this->duty->name],
        ]);
    asUser($this->person)->deleteJson(route('api.v1.admin.users.photos.destroy', [$this->person, $photo->id]))->assertOk();

    $this->assertDatabaseHas('users', [
        'id' => $this->person->id, 'profile_photo_media_id' => null,
        'profile_photo_path' => null, 'profile_photo_focal_point' => null,
    ]);
    $this->assertDatabaseHas('dutiables', [
        'id' => $this->term->id, 'photo_media_id' => null, 'curator_lead_photo_media_id' => null,
        'additional_photo' => null, 'additional_photo_focal_point' => null,
    ]);
    $this->assertModelMissing($photo);
});

test('a deleted person’s library is closed to editors and to managers of unrelated duties', function (): void {
    $photo = setPersonPhoto($this->person, 'profile_photo');
    $outsider = makeTenantUserWithPermissions(['duties.update.padalinys'], Tenant::query()->whereKeyNot($this->tenant->id)->firstOrFail());
    $unused = app(SyncPersonPhoto::class)->upload($this->person, ['id' => stageImage($this->person)->id], $this->person);
    $this->person->delete();
    $url = route('api.v1.admin.users.photos.index', $this->person);

    asUser($outsider)->getJson($url)->assertForbidden();
    foreach ([$this->manager, makeAdminUser($this->tenant)] as $actor) {
        asUser($actor)->getJson($url)->assertOk()->assertJsonMissing(['id' => $unused->id])
            ->assertJsonPath('data.0.can_delete', false)->assertJsonPath('data.0.uploaded_by', null);
    }
    asUser($this->editor)->deleteJson(route('api.v1.admin.users.photos.destroy', [$this->person, $photo->id]))->assertNotFound();
    $this->assertModelExists($photo);
});

test('moving a term off integration coordination drops its curators photo', function (): void {
    $type = DutyType::factory()->create();
    $this->duty->types()->attach($type);
    app(DutyTypeSettings::class)->fill([SystemDutyType::IntegrationCoordinator->settingKey() => $type->id])->save();
    app(SystemDutyTypes::class)->flush();
    $photo = setPersonPhoto($this->term, 'curator_lead_photo');
    $target = Duty::factory()->for($this->duty->institution)->create();

    asUser($this->manager)->patch(route('dutiables.update', $this->term), ['duty_id' => $target->id])->assertSessionHasNoErrors();

    expect($this->term->fresh())->duty_id->toBe($target->id)->curator_lead_photo_media_id->toBeNull();
    $this->assertModelExists($photo);
});

test('photos name their uploader and count quotes without extra queries per photo', function (): void {
    $photo = setPersonPhoto($this->person, 'profile_photo');
    $sync = app(SyncPersonPhoto::class);
    $byManager = stageImage($this->manager);
    $sync->execute($this->term, 'photo', ['id' => $byManager->id], $this->manager);
    ContentPart::factory()->for(Content::factory())->create(['type' => 'person-quote', 'json_content' => [
        'quote' => [], 'snapshot' => ['name' => 'X', 'photoUrl' => $this->person->fresh()->profile_photo_path],
    ]]);
    $this->manager->delete();
    $url = route('api.v1.admin.users.photos.index', $this->person);
    $queries = function () use ($url): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        asUser($this->person)->getJson($url)->assertOk();

        return count(DB::getQueryLog());
    };

    asUser($this->person)->getJson($url)
        ->assertJsonPath('data.0.id', $byManager->id)->assertJsonPath('data.0.uploaded_by', $this->manager->name)
        ->assertJsonPath('data.0.quotes', 0)
        ->assertJsonPath('data.1.id', $photo->id)->assertJsonPath('data.1.quotes', 1);

    $before = $queries();
    foreach (range(1, 3) as $_) {
        $sync->upload($this->person, ['id' => stageImage($this->person)->id], $this->person);
    }
    expect($queries())->toBe($before);
});
