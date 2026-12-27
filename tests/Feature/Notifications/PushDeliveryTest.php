<?php

use App\Listeners\PruneRejectedPushSubscription;
use App\Models\Duty;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\CommentPostedNotification;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Minishlink\WebPush\MessageSentReport;
use NotificationChannels\WebPush\Events\NotificationFailed;
use NotificationChannels\WebPush\PushSubscription;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->user = makeUser(Tenant::query()->first());
    $this->subscription = $this->user->updatePushSubscription('https://fcm.googleapis.com/fcm/send/abc', 'key', 'token', 'aes128gcm');
});

function pushFailure($subscription, int $status, string $body): NotificationFailed
{
    $report = new MessageSentReport(new Request('POST', $subscription->endpoint), new Response($status, [], $body), false, 'failed');

    return new NotificationFailed($report, $subscription, new WebPushMessage);
}

test('the device list returns the user\'s subscriptions under data', function (): void {
    asUser($this->user)
        ->getJson(route('api.v1.admin.pushSubscriptions.index'))
        ->assertOk()
        ->assertJsonPath('data.0.endpoint', 'https://fcm.googleapis.com/fcm/send/abc');
});

test('rejects a push subscription endpoint longer than its storage limit', function (): void {
    $prefix = 'https://fcm.googleapis.com/fcm/send/';
    $endpoint = str_pad($prefix, PushSubscription::ENDPOINT_MAX_LENGTH + 1, 'a');

    asUser($this->user)->postJson(route('api.v1.admin.pushSubscriptions.store'), [
        'endpoint' => $endpoint,
        'keys' => ['auth' => 'token', 'p256dh' => 'key'],
    ])->assertUnprocessable()->assertJsonValidationErrors('endpoint');
});

test('a subscription made under another VAPID key is removed', function (int $status, string $body): void {
    app(PruneRejectedPushSubscription::class)->handle(pushFailure($this->subscription, $status, $body));

    expect($this->user->pushSubscriptions()->count())->toBe(0);
})->with([
    'FCM key hash mismatch' => [400, '{"reason":"VapidPkHashMismatch"}'],
    'Mozilla key mismatch' => [401, '{"message":"VAPID public key mismatch"}'],
]);

test('a transient failure keeps the subscription and logs its id', function (int $status): void {
    Log::spy();

    app(PruneRejectedPushSubscription::class)->handle(pushFailure($this->subscription, $status, 'oops'));

    expect($this->user->pushSubscriptions()->count())->toBe(1);
    Log::shouldHaveReceived('warning')->with('Transient Web Push delivery failure', [
        'subscription_id' => $this->subscription->getKey(),
        'status' => $status,
    ])->once();
})->with([429, 503]);

test('a queued mention keeps the bell but skips external delivery after a recipient changes', function (string $change): void {
    $queue = Queue::fake([SendQueuedNotifications::class]);
    Event::fake([NotificationSent::class]);
    $this->mock(WebPushChannel::class, fn ($mock) => $mock->shouldNotReceive('send'));
    $this->travelTo(now()->setTime(23, 0));

    $this->user->notify(new CommentPostedNotification(
        'A private comment',
        ['modelClass' => 'Task', 'name' => 'Test task', 'url' => '/test'],
        ['modelClass' => 'User', 'name' => 'Commenter'],
        isMention: true,
    ));

    $jobs = $queue->pushed(SendQueuedNotifications::class, fn ($job) => $job->channels !== ['broadcast']);
    expect($jobs->flatMap(fn ($job) => $job->channels)->all())->toEqualCanonicalizing(['database', 'mail', WebPushChannel::class]);
    $payloads = $jobs->map(fn ($job) => serialize($job));

    match ($change) {
        'trashed' => $this->user->delete(),
        'muted' => $this->user->muteNotificationsUntil(now()->addDay()),
        'opted out' => $this->user->update(['notification_preferences' => [
            'types' => ['comment_mention' => ['email' => 'off', 'push' => false]],
        ]]),
    };

    $this->travelTo(now()->addDay()->setTime(7, 0));

    foreach ($payloads as $payload) {
        unserialize($payload)->handle(app(ChannelManager::class));
    }

    expect($this->user->notifications()->count())->toBe(1);
    Event::assertNotDispatched(fn (NotificationSent $event) => $event->channel === 'mail');
})->with(['trashed', 'muted', 'opted out']);

test('external notification delivery skips an inactive duty inbox', function (): void {
    Event::fake([NotificationSent::class]);
    $duty = Duty::factory()->create(['is_active' => false, 'email' => 'inactive@vusa.lt']);

    $duty->notifyNow(new CommentPostedNotification(
        'Test comment',
        ['modelClass' => 'Task', 'name' => 'Test task', 'url' => '/test'],
        ['modelClass' => 'User', 'name' => 'Commenter'],
    ), ['mail']);

    Event::assertNotDispatched(NotificationSent::class);
});

test('only browser push services are accepted', function (string $endpoint, bool $accepted): void {
    $response = asUser($this->user)->postJson(route('api.v1.admin.pushSubscriptions.store'), [
        'endpoint' => $endpoint,
        'keys' => ['auth' => 'token', 'p256dh' => 'key'],
    ]);

    $accepted ? $response->assertOk() : $response->assertUnprocessable()->assertJsonValidationErrors('endpoint');
})->with([
    'Chrome' => ['https://fcm.googleapis.com/fcm/send/x', true],
    'Firefox' => ['https://updates.push.services.mozilla.com/wpush/v2/x', true],
    'Safari' => ['https://web.push.apple.com/x', true],
    'Edge' => ['https://wns2-par02p.notify.windows.com/w/?token=x', true],
    'internal host' => ['https://redis/x', false],
    'plain http' => ['http://fcm.googleapis.com/x', false],
    'other port' => ['https://fcm.googleapis.com:6379/x', false],
    'user part' => ['https://fcm.googleapis.com@127.0.0.1/x', false],
    'lookalike' => ['https://fcm.googleapis.com.example.org/x', false],
]);

test('subscriptions saved for an unknown address are not delivered to', function (): void {
    $user = User::factory()->create();
    foreach (['https://fcm.googleapis.com/fcm/send/abc', 'https://internal.example/x'] as $endpoint) {
        $user->updatePushSubscription($endpoint, 'key', 'token');
    }

    expect($user->fresh()->routeNotificationForWebPush()->pluck('endpoint')->all())->toBe(['https://fcm.googleapis.com/fcm/send/abc']);
});
