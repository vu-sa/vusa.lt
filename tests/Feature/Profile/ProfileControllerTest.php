<?php

use App\Models\Pivots\Dutiable;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->user = makeUser($this->tenant);
    $this->admin = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->tenant);

    // Create related test data
});

describe('user settings', function (): void {
    test('authenticated user can access user settings', function (): void {
        asUser($this->admin)
            ->get(route('profile'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/ShowProfile')
                ->has('user')
                ->where('user.id', $this->admin->id)
            );
    });

    test('user settings include role and permission data', function (): void {
        asUser($this->admin)
            ->get(route('profile'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/ShowProfile')
                ->has('user.roles')
                ->has('user.current_duties')
            );
    });

    test('unauthenticated user cannot access user settings', function (): void {
        $this->get(route('profile'))
            ->assertRedirect(route('login'));
    });

    test('user can update settings', function (): void {
        $validData = [
            'phone' => '+37060000000',
            'show_pronouns' => true,
        ];

        asUser($this->admin)
            ->patch(route('profile.update'), $validData)
            ->assertStatus(302)
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $this->admin->id,
            'phone' => '+37060000000',
        ]);
    });

    test('a user sets their own photo from an upload they staged', function (): void {
        Storage::fake('spatieMediaLibrary');
        $staged = stageImage($this->user);

        asUser($this->user)
            ->patch(route('profile.photo.update'), ['profile_photo_media' => ['id' => $staged->id, 'focal_point' => '50% 20%']])
            ->assertSessionHas('success');

        $this->user->refresh();

        expect($this->user->loadMissing('profilePhotoMedia')->profilePhotoMedia->id)->toBe($staged->id)
            ->and($this->user->profile_photo_focal_point)->toBe('50% 20%')
            ->and($this->user->profile_photo_path)->toContain("/{$staged->id}-");
    });

    test('a user cannot take someone else\'s staged upload as their photo', function (): void {
        Storage::fake('spatieMediaLibrary');
        $staged = stageImage($this->admin);

        asUser($this->user)
            ->patch(route('profile.photo.update'), ['profile_photo_media' => ['id' => $staged->id]])
            ->assertSessionHasErrors('profile_photo_media.id');

        expect($this->user->refresh()->getMedia(User::PHOTOS))->toBeEmpty();
    });

    test('user cannot change email or password via the profile endpoint', function (): void {
        $originalEmail = $this->admin->email;
        $originalPassword = $this->admin->password;

        asUser($this->admin)
            ->patch(route('profile.update'), [
                'phone' => '+37061111111',
                'email' => 'attacker@example.com',
                'password' => 'hijacked-password',
            ])
            ->assertStatus(302);

        $this->admin->refresh();

        expect($this->admin->email)->toBe($originalEmail)
            ->and($this->admin->password)->toBe($originalPassword);

        // The legitimate field still updates.
        expect($this->admin->phone)->toBe('+37061111111');
    });

    test('user cannot change their own name', function (): void {
        $updateData = [
            'name' => 'New Name',
            'phone' => '+37062222222',
        ];

        asUser($this->admin)
            ->patch(route('profile.update'), $updateData)
            ->assertStatus(302)
            ->assertSessionHas('success');

        // Name should remain unchanged
        $this->assertDatabaseMissing('users', [
            'id' => $this->admin->id,
            'name' => 'New Name',
        ]);

        // But the phone should be updated
        $this->assertDatabaseHas('users', [
            'id' => $this->admin->id,
            'phone' => '+37062222222',
        ]);
    });

});

describe('notification settings', function (): void {
    test('authenticated user can access notification settings', function (): void {
        asUser($this->admin)
            ->get(route('profile.notifications'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/ShowNotificationSettings')
                ->has('notificationPreferences')
                ->has('notificationTypes')
                ->has('availableEmails')
                ->has('defaultEmail')
            );
    });

    test('unauthenticated user cannot access notification settings', function (): void {
        $this->get(route('profile.notifications'))
            ->assertRedirect(route('login'));
    });
});

test('a person can change only photos on their own current and upcoming terms', function (): void {
    Storage::fake('spatieMediaLibrary');
    $photo = setPersonPhoto($this->user, 'profile_photo');
    $term = $this->user->dutiables()->firstOrFail();
    $term->update(['end_date' => today()]);
    $upcoming = Dutiable::factory()->forUser($this->user)->create([
        'start_date' => today()->addWeek(), 'end_date' => null, 'via_dutiable_id' => $term->id,
    ]);
    $past = Dutiable::factory()->forUser($this->user)->create([
        'start_date' => today()->subWeek(), 'end_date' => today()->subDay(),
    ]);
    $other = $this->admin->dutiables()->firstOrFail();
    $payload = ['photo_media' => ['id' => $photo->id]];

    foreach ([$term, $upcoming] as $allowed) {
        asUser($this->user)->patch(route('profile.terms.photos.update', $allowed), $payload)->assertSessionHas('success');
        expect($allowed->fresh()->imageData('photo')['id'])->toBe($photo->id);
    }
    foreach ([$past, $other] as $forbidden) {
        asUser($this->user)->patch(route('profile.terms.photos.update', $forbidden), $payload)->assertForbidden();
    }
    asUser($this->user)->patch(route('profile.terms.photos.update', $term), [...$payload, 'description' => 'Changed'])
        ->assertSessionHasErrors('description');

    asUser($this->user)->get(route('profile'))->assertInertia(fn (Assert $page) => $page
        ->has('photoTerms', 2)
        ->where('photoTerms.0.id', $term->id)
        ->where('photoTerms.1.photo_media.id', $photo->id));
});

test('a super admin is not offered a photo for a deleted duty', function (): void {
    $admin = makeAdminUser();
    $term = Dutiable::factory()->forUser($admin)->active()->create();
    $terms = fn (): array => collect(asUser($admin)->get(route('profile'))->inertiaProps('photoTerms'))->pluck('id')->all();

    expect($terms())->toContain($term->id);
    $term->duty->delete();
    expect($terms())->not->toContain($term->id);
});

test('profile and own term choices refuse a different person’s library photo', function (): void {
    Storage::fake('spatieMediaLibrary');
    $foreign = setPersonPhoto($this->admin, 'profile_photo');
    asUser($this->user)->patch(route('profile.photo.update'), ['profile_photo_media' => ['id' => $foreign->id]])
        ->assertSessionHasErrors('profile_photo_media.id');

    asUser($this->user)->patch(route('profile.terms.photos.update', $this->user->dutiables()->firstOrFail()), [
        'photo_media' => ['id' => $foreign->id],
    ])->assertSessionHasErrors('photo_media.id');
});

test('the photo is chosen and cleared on its own, never with the other settings', function (): void {
    Storage::fake('spatieMediaLibrary');
    $photo = setPersonPhoto($this->user, 'profile_photo');

    asUser($this->user)->patch(route('profile.update'), ['phone' => '+37060000000', 'profile_photo_media' => null])
        ->assertSessionHasNoErrors();
    expect($this->user->fresh())->phone->toBe('+37060000000')->profile_photo_media_id->toBe($photo->id);

    asUser($this->user)->patch(route('profile.photo.update'), [])->assertSessionHasErrors('profile_photo_media');
    asUser($this->user)->patch(route('profile.photo.update'), ['profile_photo_media' => null])->assertSessionHasNoErrors();
    expect($this->user->fresh())->profile_photo_media_id->toBeNull()->profile_photo_path->toBeNull();
    $this->assertModelExists($photo);

    auth()->logout();
    $this->patch(route('profile.photo.update'), ['profile_photo_media' => null])->assertRedirect(route('login'));
});
