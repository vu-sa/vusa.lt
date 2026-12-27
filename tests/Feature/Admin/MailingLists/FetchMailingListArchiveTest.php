<?php

use App\Actions\FetchMailingListArchive;
use App\Models\MailingList;
use App\Models\Tenant;
use App\Services\Mailman\MailmanException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

pest()->use(RefreshDatabase::class);

const ARCHIVES = 'https://konf.test/archives';

beforeEach(function (): void {
    config([
        'services.mailman.enabled' => true,
        'services.mailman.archives_url' => ARCHIVES,
        'services.mailman.archives_username' => 'vusa-app-archive',
    ]);
    Http::preventStrayRequests();

    $this->list = MailingList::factory()->create(['tenant_id' => Tenant::main()->id, 'address' => 'akad.etika@konf.vusa.lt']);
});

function archivedEmail(string $hash, string $date): array
{
    return [
        'message_id_hash' => $hash,
        'thread' => ARCHIVES."/api/list/akad.etika@konf.vusa.lt/thread/THREAD{$hash}/",
        'sender' => ['address' => 'akadem (a) vusa.lt'],
        'sender_name' => 'Akademinis koordinatorius',
        'subject' => "Laiškas {$hash}",
        'date' => $date,
    ];
}

test('copies new posts with their text and attachments, stopping at the first stored one', function (): void {
    $this->list->update(['archive_head_hash' => 'OLD', 'archive_backfilled_at' => now()]);
    $this->list->messages()->create(['message_id_hash' => 'OLD', 'subject' => 'Senas', 'sent_at' => '2026-01-01 10:00:00']);

    Http::fake([
        ARCHIVES.'/api/list/akad.etika@konf.vusa.lt/' => Http::response(['name' => 'akad.etika@konf.vusa.lt']),
        ARCHIVES.'/api/list/akad.etika@konf.vusa.lt/emails/*' => Http::response([
            'count' => 3,
            'next' => null,
            'results' => [
                archivedEmail('NEW', '2026-10-01T09:00:00Z'),
                archivedEmail('OLD', '2026-01-01T10:00:00+02:00'),
                archivedEmail('OLDER', '2025-12-01T10:00:00+02:00'),
            ],
        ]),
        ARCHIVES.'/api/list/akad.etika@konf.vusa.lt/email/NEW/' => Http::response([
            'content' => "Sveiki,\nregistracija atidaryta.",
            'attachments' => [['name' => 'mokymai.pdf', 'size' => 2048, 'download' => ARCHIVES.'/list/akad.etika@konf.vusa.lt/message/NEW/attachment/2/mokymai.pdf']],
        ]),
    ]);

    expect(app(FetchMailingListArchive::class)->execute($this->list))->toBe(1);

    $message = $this->list->messages()->where('message_id_hash', 'NEW')->sole();
    expect($message)
        ->sender_email->toBe('akadem@vusa.lt')
        ->thread_id->toBe('THREADNEW')
        ->body_text->toBe("Sveiki,\nregistracija atidaryta.")
        ->and($message->sent_at->format('Y-m-d H:i:s'))->toBe('2026-10-01 12:00:00')
        ->and($message->attachments[0]['name'])->toBe('mokymai.pdf')
        ->and($this->list->fresh()->last_post_at->format('Y-m-d H:i:s'))->toBe('2026-10-01 12:00:00');
    Http::assertNotSent(fn (Request $request) => str_contains($request->url(), '/email/OLDER/'));
});

test('a list nobody has posted to yet has no archive and still backfills full history once messages appear', function (): void {
    Http::fake([
        ARCHIVES.'/api/list/akad.etika@konf.vusa.lt/' => Http::response(['detail' => 'Not found.'], 404),
    ]);

    $fetch = app(FetchMailingListArchive::class);
    expect($fetch->execute($this->list))->toBe(0)
        ->and($this->list->fresh()->archive_fetched_at)->not->toBeNull()
        ->and($this->list->fresh()->archive_backfilled_at)->toBeNull();
    Http::assertNotSent(fn (Request $request) => str_contains($request->url(), '/emails/'));

    $emails = array_map(fn ($n) => archivedEmail('HASH'.$n, '2026-10-01T12:00:00Z'), range(60, 1));
    fakeArchivePages($emails);

    expect($fetch->execute($this->list))->toBe(60)
        ->and($this->list->messages()->count())->toBe(60)
        ->and($this->list->fresh()->archive_backfilled_at)->not->toBeNull();
});

/** @param list<array<string, mixed>> $emails */
function fakeArchivePages(array $emails, ?string $failHash = null, int $failStatus = 503): void
{
    Http::swap(new Factory);
    Http::preventStrayRequests();
    Http::fake([
        ARCHIVES.'/api/list/akad.etika@konf.vusa.lt/' => Http::response(['name' => 'akad.etika@konf.vusa.lt']),
        ARCHIVES.'/api/list/akad.etika@konf.vusa.lt/emails/*' => function (Request $request) use ($emails) {
            $offset = (int) ($request['offset'] ?? 0);
            $page = array_slice($emails, $offset, 50);

            return Http::response(['count' => count($emails), 'results' => $page, 'next' => $offset + count($page) < count($emails) ? 'next' : null]);
        },
        ARCHIVES.'/api/list/akad.etika@konf.vusa.lt/email/*' => fn (Request $request) => $failHash !== null && ($failHash === '*' || str_contains($request->url(), '/'.$failHash.'/'))
            ? Http::response([], $failStatus) : Http::response(['content' => 'Body', 'attachments' => []]),
    ]);
}

test('history beyond five hundred messages resumes and remains idempotent while new posts arrive', function (): void {
    $emails = array_map(fn ($n) => archivedEmail('HASH'.$n, '2026-10-01T12:00:00Z'), range(501, 1));
    fakeArchivePages($emails);
    $fetch = app(FetchMailingListArchive::class);
    expect($fetch->execute($this->list))->toBe(500)
        ->and($this->list->fresh()->archive_backfilled_at)->toBeNull();

    array_unshift($emails, archivedEmail('NEWEST', '2026-10-16T12:00:00Z'));
    fakeArchivePages($emails);
    expect($fetch->execute($this->list))->toBe(2)
        ->and($this->list->messages()->count())->toBe(502)
        ->and($this->list->fresh()->archive_backfilled_at)->not->toBeNull()
        ->and($this->list->fresh()->posts_last_year)->toBe(502)
        ->and($fetch->execute($this->list))->toBe(0);
});

test('a failed detail is retried independently after the head advances past it', function (): void {
    $this->freezeSecond();
    $previousFetch = now()->subHour();
    $this->list->update(['archive_head_hash' => 'OLD', 'archive_backfilled_at' => now(), 'archive_fetched_at' => $previousFetch]);
    $this->list->messages()->create(['message_id_hash' => 'OLD']);
    $emails = [
        archivedEmail('NEWEST', '2026-10-16'),
        archivedEmail('FAILED', '2026-10-15'),
        archivedEmail('LATER_IN_PAGE', '2026-10-14'),
        archivedEmail('OLD', '2026-10-01'),
    ];
    fakeArchivePages($emails, 'FAILED');
    $fetch = app(FetchMailingListArchive::class);
    expect($fetch->execute($this->list))->toBe(2)
        ->and($this->list->messages()->where('message_id_hash', 'LATER_IN_PAGE')->exists())->toBeTrue()
        ->and($this->list->fresh()->archive_head_hash)->toBe('NEWEST')
        ->and(array_column($this->list->fresh()->archive_pending_messages, 'message_id_hash'))->toBe(['FAILED'])
        ->and($this->list->fresh()->archive_fetched_at->equalTo($previousFetch))->toBeTrue();

    fakeArchivePages([$emails[0]]);
    expect($fetch->execute($this->list))->toBe(1)
        ->and($this->list->messages()->where('message_id_hash', 'FAILED')->sole()->subject)->toBe('Laiškas FAILED')
        ->and($this->list->fresh()->archive_pending_messages)->toBeNull()
        ->and($this->list->fresh()->archive_fetched_at->equalTo(now()))->toBeTrue();
});

test('a message that keeps failing is given up after five attempts, and one that is gone at once', function (int $status, int $runs): void {
    $this->list->update(['archive_head_hash' => 'OLD', 'archive_backfilled_at' => now()]);
    $this->list->messages()->create(['message_id_hash' => 'OLD']);
    $emails = [archivedEmail('BROKEN', '2026-10-15'), archivedEmail('OLD', '2026-10-01')];
    $fetch = app(FetchMailingListArchive::class);

    for ($run = 1; $run < $runs; $run++) {
        fakeArchivePages($emails, 'BROKEN', $status);
        $fetch->execute($this->list);
        expect(array_column($this->list->fresh()->archive_pending_messages, 'message_id_hash'))->toBe(['BROKEN']);
    }

    fakeArchivePages($emails, 'BROKEN', $status);
    $fetch->execute($this->list);

    expect($this->list->fresh()->archive_pending_messages)->toBeNull()
        ->and($this->list->fresh()->archive_fetched_at)->not->toBeNull();
})->with(['unavailable' => [503, 5], 'gone' => [404, 1]]);

test('a run whose message details all fail stops early without moving past them', function (): void {
    $this->list->update(['archive_head_hash' => 'OLD', 'archive_backfilled_at' => now()]);
    $this->list->messages()->create(['message_id_hash' => 'OLD']);
    $emails = [...array_map(fn ($n) => archivedEmail('NEW'.$n, '2026-10-15'), range(1, 60)), archivedEmail('OLD', '2026-10-01')];
    fakeArchivePages($emails, '*');

    app(FetchMailingListArchive::class)->execute($this->list);

    expect($this->list->fresh()->archive_pending_messages)->toHaveCount(20)
        ->and($this->list->fresh()->archive_head_hash)->toBe('OLD');
});

test('malformed archive pages do not mark the history complete', function (): void {
    Http::fake([
        ARCHIVES.'/api/list/akad.etika@konf.vusa.lt/' => Http::response(['name' => 'akad.etika@konf.vusa.lt']),
        ARCHIVES.'/api/list/akad.etika@konf.vusa.lt/emails/*' => Http::response(['results' => []]),
    ]);
    expect(fn () => app(FetchMailingListArchive::class)->execute($this->list))->toThrow(MailmanException::class)
        ->and($this->list->fresh()->archive_backfilled_at)->toBeNull()
        ->and($this->list->fresh()->archive_fetched_at)->toBeNull();
});

test('browser archive links use the public host instead of the internal API host', function (): void {
    config(['services.mailman.archives_public_url' => 'https://konf.vusa.lt/public-archives']);
    fakeArchivePages([archivedEmail('PUBLIC', '2026-10-16')]);
    app(FetchMailingListArchive::class)->execute($this->list);

    expect($this->list->messages()->sole()->url)->toBe('https://konf.vusa.lt/public-archives/list/akad.etika@konf.vusa.lt/message/PUBLIC/');
});

test('a message with an impossible date or an overlong sender does not stop the list', function (string $date): void {
    $broken = [...archivedEmail('BAD', $date), 'sender' => ['address' => str_repeat('a', 300).' (a) vusa.lt']];
    Http::fake([
        ARCHIVES.'/api/list/akad.etika@konf.vusa.lt/' => Http::response(['name' => 'akad.etika@konf.vusa.lt']),
        ARCHIVES.'/api/list/akad.etika@konf.vusa.lt/emails/*' => Http::response(['count' => 2, 'next' => null, 'results' => [$broken, archivedEmail('GOOD', '2026-10-01T09:00:00Z')]]),
        ARCHIVES.'/api/list/akad.etika@konf.vusa.lt/email/*' => Http::response(['content' => 'Sveiki', 'attachments' => []]),
    ]);

    expect(app(FetchMailingListArchive::class)->execute($this->list))->toBe(2)
        ->and($this->list->fresh()->archive_head_hash)->toBe('BAD');
    $stored = $this->list->messages()->where('message_id_hash', 'BAD')->sole();
    expect($stored->sent_at)->toBeNull()->and(strlen($stored->sender_email))->toBe(255);
})->with(['unreadable' => 'not-a-date', 'beyond a timestamp' => '2099-01-01T00:00:00Z', 'before one' => '1960-01-01T00:00:00Z']);

test('a missing archive is a failure when the list had one, or when the answer is not from HyperKitty', function (?string $head, mixed $body): void {
    $this->list->update(['archive_head_hash' => $head]);
    Http::fake([ARCHIVES.'/api/list/akad.etika@konf.vusa.lt/' => Http::response($body, 404)]);

    expect(fn () => app(FetchMailingListArchive::class)->execute($this->list))->toThrow(MailmanException::class)
        ->and($this->list->fresh()->archive_fetched_at)->toBeNull();
})->with([
    'archive disappeared' => ['OLD', ['detail' => 'Not found.']],
    'proxy error page' => [null, '<html>404</html>'],
]);

test('the command fails for an unreadable list, not for messages waiting for a retry', function (): void {
    $this->list->update(['archive_head_hash' => 'OLD', 'archive_backfilled_at' => now()]);
    $this->list->messages()->create(['message_id_hash' => 'OLD']);
    fakeArchivePages([archivedEmail('BROKEN', '2026-10-15'), archivedEmail('OLD', '2026-10-01')], 'BROKEN', 503);

    $this->artisan('mailing-lists:fetch-archives')->assertSuccessful();
    expect($this->list->fresh()->archive_pending_messages)->not->toBeNull();

    $this->mock(FetchMailingListArchive::class)->shouldReceive('execute')->andThrow(new MailmanException('Unreadable'));
    $this->artisan('mailing-lists:fetch-archives')->assertFailed();
});
