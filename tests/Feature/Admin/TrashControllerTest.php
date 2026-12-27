<?php

use App\Models\Banner;
use App\Models\Calendar;
use App\Models\DutyType;
use App\Models\EventType;
use App\Models\Institution;
use App\Models\Navigation;
use App\Models\Pivots\Dutiable;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
});

/** @param  list<string>  $permissions */
function trashActor(Tenant $tenant, array $permissions): User
{
    $role = Role::create(['name' => 'Trash actor', 'guard_name' => 'web']);
    $role->syncPermissions($permissions);

    $user = makeUser($tenant);
    $user->duties()->first()->assignRole($role);
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    cache()->flush();

    return $user;
}

function trashedBanner(Tenant $tenant): Banner
{
    return tap(Banner::factory()->for($tenant)->create())->delete();
}

describe('bulkForceDelete', function (): void {
    test('deletes every selected record', function (): void {
        $actor = trashActor($this->tenant, ['banners.read.padalinys', 'banners.forceDelete.padalinys']);
        $banners = collect([trashedBanner($this->tenant), trashedBanner($this->tenant)]);

        asUser($actor)
            ->delete(route('trash.bulkForceDelete', 'banners'), ['ids' => $banners->pluck('id')->all()])
            ->assertRedirect()
            ->assertSessionHas('success', __('trash.bulk_permanently_deleted', ['count' => 2]));

        expect(Banner::withTrashed()->whereKey($banners->pluck('id'))->exists())->toBeFalse();
    });

    test('refuses the whole batch when one record is out of scope', function (): void {
        $actor = trashActor($this->tenant, ['banners.read.padalinys', 'banners.forceDelete.padalinys']);
        $own = trashedBanner($this->tenant);
        $foreign = trashedBanner(Tenant::factory()->create());

        asUser($actor)
            ->delete(route('trash.bulkForceDelete', 'banners'), ['ids' => [$own->id, $foreign->id]])
            ->assertForbidden();

        expect(Banner::onlyTrashed()->whereKey([$own->id, $foreign->id])->count())->toBe(2);
    });

    test('an alias of an id cannot skip the permission check', function (): void {
        $actor = trashActor($this->tenant, ['banners.read.padalinys', 'banners.forceDelete.padalinys']);
        $foreign = trashedBanner(Tenant::factory()->create());

        asUser($actor)
            ->delete(route('trash.bulkForceDelete', 'banners'), ['ids' => [(string) $foreign->id, '+'.$foreign->id]])
            ->assertForbidden();

        $this->assertSoftDeleted('banners', ['id' => $foreign->id]);
    });

    test('the delete permission alone is not enough', function (): void {
        $actor = trashActor($this->tenant, ['banners.read.padalinys', 'banners.delete.padalinys']);
        $banner = trashedBanner($this->tenant);

        asUser($actor)
            ->delete(route('trash.bulkForceDelete', 'banners'), ['ids' => [$banner->id]])
            ->assertForbidden();
    });

    test('a live record is rejected and nothing is deleted', function (): void {
        $live = Banner::factory()->for($this->tenant)->create();
        $trashed = trashedBanner($this->tenant);

        asUser(makeAdminUser($this->tenant))
            ->delete(route('trash.bulkForceDelete', 'banners'), ['ids' => [$live->id, $trashed->id]])
            ->assertSessionHasErrors(['ids' => __('trash.selection_changed')]);

        expect(Banner::withTrashed()->whereKey([$live->id, $trashed->id])->count())->toBe(2);
    });

    test('skips a blocked record and reports why', function (): void {
        $free = tap(EventType::factory()->create())->delete();
        $used = EventType::factory()->create();
        Calendar::factory()->create(['event_type_id' => $used->id]);
        $used->delete();

        asUser(makeAdminUser($this->tenant))
            ->delete(route('trash.bulkForceDelete', 'eventTypes'), ['ids' => [$free->id, $used->id]])
            ->assertSessionHas('warning', __('trash.bulk_permanently_deleted', ['count' => 1]).' '.__('trash.bulk_skipped', ['count' => 1, 'reason' => $used->forceDeleteBlockedReason()]));

        expect(EventType::withTrashed()->find($free->id))->toBeNull();
        $this->assertSoftDeleted('event_types', ['id' => $used->id]);
    });

    test('removes the terms of deleted users', function (): void {
        $user = makeUser($this->tenant);
        $user->delete();

        asUser(makeAdminUser($this->tenant))
            ->delete(route('trash.bulkForceDelete', 'users'), ['ids' => [$user->id]])
            ->assertSessionHas('success');

        expect(User::withTrashed()->find($user->id))->toBeNull()
            ->and(Dutiable::query()->where('dutiable_id', $user->id)->exists())->toBeFalse();
    });

    test('counts a child that went with its selected parent', function (): void {
        $order = Navigation::withTrashed()->max('order');
        $parent = Navigation::factory()->create(['parent_id' => 0, 'lang' => 'lt', 'order' => $order + 1]);
        $child = Navigation::factory()->create(['parent_id' => $parent->id, 'lang' => 'lt', 'order' => $order + 2]);
        $parent->delete();

        asUser(makeAdminUser($this->tenant))
            ->delete(route('trash.bulkForceDelete', 'navigation'), ['ids' => [$parent->id, $child->id]])
            ->assertSessionHas('success', __('trash.bulk_permanently_deleted', ['count' => 2]));

        expect(Navigation::withTrashed()->whereKey([$parent->id, $child->id])->exists())->toBeFalse();
    });

    test('an unknown collection is refused', function (): void {
        asUser(makeAdminUser($this->tenant))->delete('/mano/trash/tenants', ['ids' => [1]])->assertMethodNotAllowed();
    });
});

describe('bulkRestore', function (): void {
    test('links to the show route for a single restored type', function (): void {
        $type = tap(DutyType::factory()->create())->delete();

        asUser(makeAdminUser($this->tenant))
            ->patch(route('trash.bulkRestore', 'dutyTypes'), ['ids' => [$type->id]])
            ->assertSessionHas('toast_action', ['url' => route('dutyTypes.show', ['type' => $type], absolute: false)]);
    });

    test('links to an edit-only record only for a viewer who may edit it', function (bool $mayEdit): void {
        $permissions = ['banners.read.padalinys', 'banners.delete.padalinys'];
        if ($mayEdit) {
            $permissions[] = 'banners.update.padalinys';
        }
        $banner = trashedBanner($this->tenant);

        $response = asUser(trashActor($this->tenant, $permissions))
            ->patch(route('banners.restore', $banner))
            ->assertSessionHas('success');

        if ($mayEdit) {
            $response->assertSessionHas('toast_action', ['url' => route('banners.edit', $banner, absolute: false)]);
        } else {
            $response->assertSessionMissing('toast_action');
        }
    })->with([true, false]);

    test('links to a page the viewer may open without editing it', function (): void {
        $calendar = tap(Calendar::factory()->for($this->tenant)->create())->delete();
        $institution = tap(Institution::factory()->for($this->tenant)->create(['is_public' => true]))->delete();
        $actor = trashActor($this->tenant, ['calendars.read.padalinys', 'calendars.delete.padalinys', 'institutions.delete.padalinys']);

        asUser($actor)->patch(route('calendar.restore', $calendar))
            ->assertSessionHas('toast_action', ['url' => route('calendar.edit', $calendar, absolute: false)]);
        asUser($actor)->patch(route('institutions.restore', $institution))
            ->assertSessionHas('toast_action', ['url' => route('institutions.show', $institution, absolute: false)]);
    });

    test('omits the action when the collection has no record page', function (): void {
        $type = tap(EventType::factory()->create())->delete();

        asUser(makeAdminUser($this->tenant))->patch(route('eventTypes.restore', $type))
            ->assertSessionHas('success')
            ->assertSessionMissing('toast_action');
    });

    test('restores every selected record with the delete permission', function (): void {
        $actor = trashActor($this->tenant, ['banners.read.padalinys', 'banners.update.padalinys', 'banners.delete.padalinys']);
        $banners = collect([trashedBanner($this->tenant), trashedBanner($this->tenant)]);

        asUser($actor)
            ->patch(route('trash.bulkRestore', 'banners'), ['ids' => $banners->pluck('id')->all()])
            ->assertSessionHas('success', __('trash.bulk_restored', ['count' => 2]))
            ->assertSessionMissing('toast_action');

        expect(Banner::query()->whereKey($banners->pluck('id'))->count())->toBe(2);
    });

    test('refuses the whole batch when one record is out of scope', function (): void {
        $actor = trashActor($this->tenant, ['banners.read.padalinys', 'banners.delete.padalinys']);
        $own = trashedBanner($this->tenant);
        $foreign = trashedBanner(Tenant::factory()->create());

        asUser($actor)
            ->patch(route('trash.bulkRestore', 'banners'), ['ids' => [$own->id, $foreign->id]])
            ->assertForbidden();

        $this->assertSoftDeleted('banners', ['id' => $own->id]);
    });
});

describe('abilities', function (): void {
    test('answers per record and leaves out records the user cannot act on', function (): void {
        $actor = trashActor($this->tenant, ['banners.read.padalinys', 'banners.delete.padalinys']);
        $own = trashedBanner($this->tenant);
        $foreign = trashedBanner(Tenant::factory()->create());
        $live = Banner::factory()->for($this->tenant)->create();

        asUser($actor)
            ->getJson(route('api.v1.admin.trash.abilities', ['collection' => 'banners', 'ids' => [$own->id, $foreign->id, $live->id]]))
            ->assertOk()
            ->assertExactJsonStructure(['success', 'data' => [$own->id]])
            ->assertJsonPath("data.{$own->id}", ['restore' => true, 'forceDelete' => false, 'archive' => false]);
    });

    test('a blocked record can only be restored', function (): void {
        $used = EventType::factory()->create();
        Calendar::factory()->create(['event_type_id' => $used->id]);
        $used->delete();

        asUser(makeAdminUser($this->tenant))
            ->getJson(route('api.v1.admin.trash.abilities', ['collection' => 'eventTypes', 'ids' => [$used->id]]))
            ->assertJsonPath("data.{$used->id}", ['restore' => true, 'forceDelete' => false, 'archive' => false]);
    });

    test('needs access to the collection', function (): void {
        $banner = trashedBanner($this->tenant);

        asUser(makeUser($this->tenant))
            ->getJson(route('api.v1.admin.trash.abilities', ['collection' => 'banners', 'ids' => [$banner->id]]))
            ->assertForbidden();
    });
});
