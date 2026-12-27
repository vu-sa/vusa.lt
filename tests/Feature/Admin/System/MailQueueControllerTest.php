<?php

use App\Enums\NotificationCategory;
use App\Models\NotificationDigestQueue;
use App\Models\Task;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\KeyExpiringNotification;
use App\Notifications\TaskAssignedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Feature\Notifications\NotificationTestHelpers;

pest()->use(RefreshDatabase::class, NotificationTestHelpers::class);

beforeEach(function (): void {
    $this->clearDigestQueue();
    $this->tenant = Tenant::query()->first();
});

function queueDigestItem(User $user, string $title = 'Test'): NotificationDigestQueue
{
    return NotificationDigestQueue::create([
        'user_id' => $user->id,
        'notification_class' => TaskAssignedNotification::class,
        'category' => NotificationCategory::Task->value,
        'data' => ['title' => $title, 'body' => 'Body', 'url' => '/test', 'icon' => '📌'],
    ]);
}

describe('mail queue page', function (): void {
    test('lists pending digests grouped by recipient', function (): void {
        $admin = makeAdminUser($this->tenant);
        $recipient = makeUser($this->tenant);

        queueDigestItem($recipient, 'First');
        queueDigestItem($recipient, 'Second');

        asUser($admin)->get(route('mailQueue'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/MailQueue')
                ->where('totals.items', 2)
                ->where('totals.recipients', 1)
                ->has('recipients.data', 1)
                ->where('recipients.data.0.items_count', 2)
                ->where('recipients.data.0.user.id', $recipient->id)
            );
    });

    test('a user without the system permission cannot open it', function (): void {
        asUser(makeUser($this->tenant))->get(route('mailQueue'))->assertStatus(403);
    });

    test('only super admins can see a queued key reminder in the list or preview', function (): void {
        $admin = makeAdminUser($this->tenant);
        $reader = makeUser($this->tenant)->givePermissionTo('roles.read.*');
        $notification = new KeyExpiringNotification('Private key label', '2026-12-31', 7);
        NotificationDigestQueue::create([
            'user_id' => $admin->id,
            'notification_class' => KeyExpiringNotification::class,
            'category' => NotificationCategory::System->value,
            'data' => $notification->toDigestItem($admin),
        ]);

        asUser($reader)->get(route('mailQueue'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('totals.items', 0)->has('recipients.data', 0));
        asUser($reader)->getJson(route('api.v1.admin.mailQueue.index'))->assertOk()
            ->assertJsonPath('data.total', 0);
        asUser($reader)->get(route('mailQueue.previewForUser', $admin))->assertNotFound();

        asUser($admin)->get(route('mailQueue.previewForUser', $admin))->assertOk()->assertSee('Private key label');
    });

    test('a reader sees neither signed links nor text of records they cannot open', function (): void {
        $reader = makeUser($this->tenant)->givePermissionTo('roles.read.*');
        $recipient = makeUser($this->tenant);
        $task = Task::factory()->create();
        $task->users()->attach($recipient);
        $signed = 'https://www.vusa.test/mano/answer?answer=yes&signature=abc123';
        NotificationDigestQueue::create([
            'user_id' => $recipient->id,
            'notification_class' => TaskAssignedNotification::class,
            'category' => NotificationCategory::Task->value,
            'data' => [
                'type' => 'task_assigned', 'title' => 'Hidden title', 'body' => 'Hidden body', 'url' => $signed,
                'primaryAction' => ['label' => 'Answer', 'url' => $signed], 'object' => ['modelClass' => 'Task', 'id' => $task->id],
            ],
        ]);
        $label = __('notifications.types.task_assigned.label');

        asUser($reader)->get(route('mailQueue'))->assertOk()->assertDontSee('Hidden')->assertDontSee('signature=')
            ->assertInertia(fn (Assert $page) => $page->where('recipients.data.0.items.0.title', $label));
        asUser($reader)->get(route('mailQueue.previewForUser', $recipient))->assertOk()
            ->assertDontSee('Hidden')->assertDontSee('signature=')->assertSee($label);

        $task->users()->attach($reader);
        asUser($reader)->get(route('mailQueue.previewForUser', $recipient))->assertOk()
            ->assertSee('Hidden title')->assertDontSee('signature=');
    });

    test('collection API searches recipients and enforces the same permission', function (): void {
        $admin = makeAdminUser($this->tenant);
        $matching = makeUser($this->tenant);
        $matching->update(['name' => 'Mail Queue Match']);
        queueDigestItem($matching);
        queueDigestItem(makeUser($this->tenant));

        asUser($admin)->getJson(route('api.v1.admin.mailQueue.index', ['search' => 'Mail Queue Match']))
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.items.0.user.id', $matching->id);

        asUser($admin)->getJson(route('api.v1.admin.mailQueue.index', ['sorting' => '[null]']))
            ->assertOk()
            ->assertJsonPath('data.total', 2);

        asUser(makeUser($this->tenant))->getJson(route('api.v1.admin.mailQueue.index'))
            ->assertForbidden();
    });
});

describe('discarding queued email', function (): void {
    test('a super admin can drop one line', function (): void {
        $admin = makeAdminUser($this->tenant);
        $item = queueDigestItem(makeUser($this->tenant));
        $kept = queueDigestItem(makeUser($this->tenant));

        asUser($admin)->delete(route('mailQueue.destroy', $item->id))->assertRedirect();

        expect(NotificationDigestQueue::find($item->id))->toBeNull()
            ->and(NotificationDigestQueue::find($kept->id))->not->toBeNull();
    });

    test('a super admin can drop a recipient entire pending digest', function (): void {
        $admin = makeAdminUser($this->tenant);
        $recipient = makeUser($this->tenant);
        $other = makeUser($this->tenant);

        queueDigestItem($recipient);
        queueDigestItem($recipient);
        $kept = queueDigestItem($other);

        asUser($admin)->delete(route('mailQueue.destroyForUser', $recipient->id))->assertRedirect();

        expect(NotificationDigestQueue::query()->where('user_id', $recipient->id)->count())->toBe(0)
            ->and(NotificationDigestQueue::find($kept->id))->not->toBeNull();
    });

    test('a super admin can empty the queue', function (): void {
        $admin = makeAdminUser($this->tenant);
        queueDigestItem(makeUser($this->tenant));
        queueDigestItem(makeUser($this->tenant));

        asUser($admin)->delete(route('mailQueue.destroyAll'))->assertRedirect();

        expect(NotificationDigestQueue::query()->count())->toBe(0);
    });

    test('a non-super-admin cannot discard queued email', function (): void {
        $item = queueDigestItem(makeUser($this->tenant));

        asUser(makeUser($this->tenant))->delete(route('mailQueue.destroy', $item->id))->assertStatus(403);

        expect(NotificationDigestQueue::find($item->id))->not->toBeNull();
    });
});
