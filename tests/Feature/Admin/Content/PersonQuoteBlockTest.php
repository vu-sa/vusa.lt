<?php

use App\Models\Page;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

test('a quoted member can be looked up and saved, also after they are deleted', function (): void {
    $tenant = Tenant::query()->firstOrFail();
    $editor = makeTenantUserWithPermissions(['pages.update.padalinys'], $tenant);
    $page = Page::factory()->for($tenant)->active()->create(['lang' => 'lt']);
    $member = User::factory()->create();
    $save = fn (mixed $userId) => asUser($editor)->putJson(route('pages.update', $page), [
        'title' => $page->title,
        'lang' => 'lt',
        'permalink' => $page->permalink,
        'is_active' => true,
        'content' => ['parts' => [[
            'type' => 'person-quote',
            'json_content' => ['quote' => ['type' => 'doc', 'content' => []], 'snapshot' => ['userId' => $userId, 'name' => $member->name]],
            'options' => ['align' => 'center', 'showAvatar' => true],
        ]]],
    ]);

    asUser($editor)->getJson(route('api.v1.admin.users.attributions', $member->id))->assertOk()->assertJsonPath('data.name', $member->name);

    $save($member->id)->assertRedirect();
    expect($page->fresh()->content->parts()->sole()->json_content['snapshot']['userId'])->toBe($member->id);

    $member->delete();
    $save($member->id)->assertRedirect();
    $save('not-an-id')->assertUnprocessable()->assertJsonValidationErrors('content.parts.0.json_content.snapshot.userId');
});
