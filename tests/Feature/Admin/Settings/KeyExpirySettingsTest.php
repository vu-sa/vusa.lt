<?php

use App\Models\Role;
use App\Models\User;
use App\Settings\KeyExpirySettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    config(['settings.cache.enabled' => false]);
});

test('a super admin sees the key expiry dates and can open the form from settings', function (): void {
    $admin = makeAdminUser();
    $keys = [['id' => (string) Str::ulid(), 'name' => 'Mail key', 'expires_on' => '2026-12-01']];
    app(KeyExpirySettings::class)->fill(['microsoft_login_expires_on' => '2026-12-04', 'other_keys' => $keys])->save();

    asUserWithInertia($admin)->get(route('settings.index'))
        ->assertOk()->assertInertia(fn (Assert $page) => $page->where('canManageKeys', true));
    asUserWithInertia($admin)->get(route('settings.keys.edit'))
        ->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Admin/Settings/EditKeyExpirySettings')
        ->where('microsoft_login_expires_on', '2026-12-04')
        ->where('sharepoint_expires_on', null)
        ->where('other_keys', $keys));
});

test('a super admin can save past dates with stable, unique server-issued IDs', function (): void {
    $admin = makeAdminUser();
    $existingId = (string) Str::ulid();
    $forgedId = (string) Str::ulid();
    app(KeyExpirySettings::class)->fill([
        'other_keys' => [['id' => $existingId, 'name' => 'Old name', 'expires_on' => '2024-06-05']],
    ])->save();

    asUser($admin)->from(route('settings.keys.edit'))->post(route('settings.keys.update'), [
        'microsoft_login_expires_on' => '2024-06-01',
        'sharepoint_expires_on' => null,
        'other_keys' => [
            ['id' => $existingId, 'name' => 'New name', 'expires_on' => '2024-06-06'],
            ['id' => $existingId, 'name' => 'Duplicate ID', 'expires_on' => '2024-06-07'],
            ['id' => $forgedId, 'name' => 'Forged ID', 'expires_on' => '2024-06-08'],
            ['name' => 'New key', 'expires_on' => '2024-06-09'],
        ],
    ])->assertRedirect(route('settings.keys.edit'))->assertSessionHas('success', __('settings.messages.updated'));

    $settings = app(KeyExpirySettings::class)->refresh();
    expect($settings->microsoft_login_expires_on)->toBe('2024-06-01')
        ->and($settings->sharepoint_expires_on)->toBeNull()
        ->and($settings->other_keys[0])->toBe(['id' => $existingId, 'name' => 'New name', 'expires_on' => '2024-06-06']);

    $ids = array_column($settings->other_keys, 'id');
    expect(array_unique($ids))->toHaveCount(4)->not->toContain($forgedId)
        ->and(array_all($ids, Str::isUlid(...)))->toBeTrue();
});

test('a settings permission does not grant key expiry access', function (string $permission): void {
    $role = Role::factory()->create()->givePermissionTo($permission);
    $user = User::factory()->create()->assignRole($role);

    asUser($user)->get(route('settings.keys.edit'))->assertForbidden();
    asUser($user)->post(route('settings.keys.update'), ['other_keys' => []])->assertForbidden();
    asUserWithInertia($user)->get(route('settings.index'))
        ->assertOk()->assertInertia(fn (Assert $page) => $page->where('canManageKeys', false));
})->with(['settings.read.*', 'settings.update.*']);

test('invalid dates and names are rejected and do not change the stored dates', function (): void {
    $admin = makeAdminUser();
    app(KeyExpirySettings::class)->fill(['microsoft_login_expires_on' => '2026-12-31'])->save();

    asUser($admin)->post(route('settings.keys.update'), [
        'microsoft_login_expires_on' => '2026-02-30',
        'sharepoint_expires_on' => '31-12-2026',
        'other_keys' => [
            ['name' => '', 'expires_on' => '2026-12-31'],
            ['name' => str_repeat('a', 101), 'expires_on' => 'soon'],
        ],
    ])->assertSessionHasErrors([
        'microsoft_login_expires_on',
        'sharepoint_expires_on',
        'other_keys.0.name',
        'other_keys.1.name',
        'other_keys.1.expires_on',
    ]);

    expect(app(KeyExpirySettings::class)->refresh()->microsoft_login_expires_on)->toBe('2026-12-31');
});
