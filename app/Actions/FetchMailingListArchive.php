<?php

namespace App\Actions;

use App\Models\MailingList;
use App\Services\Mailman\HyperkittyClient;
use App\Services\Mailman\MailmanException;
use Carbon\CarbonInterface;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class FetchMailingListArchive
{
    private const int MAX_DETAIL_ATTEMPTS = 5;

    private const int MAX_PENDING = 100;

    /** Detail failures in one run after which the archive is treated as unavailable until the next run. */
    private const int MAX_RUN_FAILURES = 20;

    private float $deadline;

    private int $runFailures = 0;

    public function __construct(private readonly HyperkittyClient $hyperkitty) {}

    public function execute(MailingList $mailingList): int
    {
        return Cache::lock('mailing-list:archive:'.$mailingList->id, 900)->block(2, function () use ($mailingList): int {
            $this->deadline = microtime(true) + 600;
            $this->runFailures = 0;
            $mailingList->refresh();
            if (! $this->hyperkitty->hasArchive($mailingList->address)) {
                if ($mailingList->archive_head_hash !== null) {
                    throw new MailmanException("HyperKitty no longer knows {$mailingList->address}, which already has an archive", 404);
                }

                $this->markSuccessfulFetch($mailingList);

                return 0;
            }

            $added = $this->retryPendingMessages($mailingList);
            $added += $this->fetchNewMessages($mailingList);
            if ($mailingList->archive_backfilled_at === null) {
                $added += $this->backfill($mailingList);
            }

            $mailingList->update([
                'last_post_at' => $mailingList->messages()->max('sent_at'),
                'posts_last_year' => $mailingList->messages()->where('sent_at', '>=', now()->subYear())->count(),
            ]);
            $this->markSuccessfulFetch($mailingList);

            return $added;
        });
    }

    private function markSuccessfulFetch(MailingList $list): void
    {
        if ($list->archive_pending_messages === null && microtime(true) < $this->deadline) {
            $list->update(['archive_fetched_at' => now()]);
        }
    }

    private function retryPendingMessages(MailingList $list): int
    {
        $added = 0;
        // Bound retries so unavailable details cannot take the entire budget from new posts.
        foreach (array_slice($list->archive_pending_messages ?? [], 0, 10) as $email) {
            $added += $this->store($list, $email, retry: true);
        }

        return $added;
    }

    private function fetchNewMessages(MailingList $list): int
    {
        $added = 0;
        $head = null;
        $offset = 0;
        do {
            $page = $this->hyperkitty->emailPage($list->address, $offset);
            $head ??= $page['results'][0]['message_id_hash'] ?? null;
            foreach ($page['results'] as $email) {
                if ($this->mustStop($list)) {
                    return $added;
                }
                if ($email['message_id_hash'] === $list->archive_head_hash) {
                    $list->update(['archive_head_hash' => $head]);

                    return $added;
                }
                $added += $this->store($list, $email);
            }
            $offset += count($page['results']);
            // The first page establishes the head; older history has a separate resumable cursor.
            if ($list->archive_head_hash === null || $page['next'] === null) {
                $list->update(['archive_head_hash' => $head]);

                return $added;
            }
        } while ($added < 500);

        return $added;
    }

    private function backfill(MailingList $list): int
    {
        $added = 0;
        for ($batch = 0; $batch < 10; $batch++) {
            $offset = $list->archive_backfill_offset;
            $page = $this->hyperkitty->emailPage($list->address, $offset);
            if ($offset > 0 && $page['count'] !== $list->archive_backfill_total) {
                $offset = $page['count'] < $list->archive_backfill_total
                    ? 0 : $offset + $page['count'] - $list->archive_backfill_total;
                $page = $this->hyperkitty->emailPage($list->address, $offset);
            }
            foreach ($page['results'] as $email) {
                if ($this->mustStop($list)) {
                    return $added;
                }
                $added += $this->store($list, $email);
            }
            $list->update([
                'archive_backfill_offset' => $offset + count($page['results']),
                'archive_backfill_total' => $page['count'],
                'archive_backfilled_at' => $page['next'] === null ? now() : null,
            ]);
            if ($page['next'] === null) {
                break;
            }
        }

        return $added;
    }

    /** @param array<string, mixed> $email */
    private function store(MailingList $list, array $email, bool $retry = false): int
    {
        $hash = $email['message_id_hash'];
        $pending = $list->archive_pending_messages ?? [];
        $pendingIndex = array_search($hash, array_column($pending, 'message_id_hash'), true);

        if (! $retry && $pendingIndex !== false) {
            return 0;
        }

        if ($list->messages()->where('message_id_hash', $hash)->exists()) {
            if ($retry) {
                $this->forgetPendingMessage($list, $pending, $pendingIndex);
            }

            return 0;
        }

        try {
            $detail = $this->hyperkitty->emailDetail($list->address, $hash);
        } catch (Throwable $exception) {
            $this->recordDetailFailure($list, $email, $pending, $pendingIndex, $exception);

            return 0;
        }

        $list->messages()->firstOrCreate(['message_id_hash' => $hash], [
            'thread_id' => Str::limit(HyperkittyClient::threadId($email['thread'] ?? null) ?? '', 125, '') ?: null,
            'subject' => isset($email['subject']) ? mb_substr((string) $email['subject'], 0, 255) : null,
            'sender_name' => isset($email['sender_name']) ? mb_substr((string) $email['sender_name'], 0, 255) : null,
            'sender_email' => Str::limit(HyperkittyClient::senderEmail($email['sender']['address'] ?? null) ?? '', 255, '') ?: null,
            'sent_at' => self::sentAt($email['date'] ?? null),
            'body_text' => $detail['body_text'],
            'attachments' => $detail['attachments'],
            'url' => $this->hyperkitty->messageUrl($list->address, $hash),
        ]);

        if ($retry) {
            $this->forgetPendingMessage($list, $pending, $pendingIndex);
        }

        return 1;
    }

    /** The sender's clock sets the date, so an unreadable one, or one a TIMESTAMP cannot hold, must not stop the whole list. */
    private static function sentAt(?string $date): ?CarbonInterface
    {
        $sentAt = $date === null ? null : rescue(fn () => Carbon::parse($date), report: false);

        return $sentAt?->year >= 1971 && $sentAt->year <= 2037 ? $sentAt->setTimezone(config('app.timezone')) : null;
    }

    /**
     * Queues the message for a later run, or gives up on it once it is gone or keeps failing.
     *
     * @param  array<string, mixed>  $email
     * @param  list<array<string, mixed>>  $pending
     */
    private function recordDetailFailure(MailingList $list, array $email, array $pending, int|false $pendingIndex, Throwable $exception): void
    {
        $this->runFailures++;
        $hash = $email['message_id_hash'];
        $attempts = ($pendingIndex === false ? 0 : (int) ($pending[$pendingIndex]['attempts'] ?? 1)) + 1;
        if ($pendingIndex !== false) {
            unset($pending[$pendingIndex]);
        }
        $gone = $exception instanceof MailmanException && in_array($exception->getCode(), [404, 410], true);
        $giveUp = $gone || $attempts >= self::MAX_DETAIL_ATTEMPTS;
        if (! $giveUp) {
            $pending[] = [...Arr::only($email, ['message_id_hash', 'thread', 'subject', 'sender_name', 'sender', 'date']), 'attempts' => $attempts];
        }
        $list->update(['archive_pending_messages' => $pending === [] ? null : array_values($pending)]);

        Log::warning($giveUp ? 'Gave up on an archived mailing list message' : 'Failed to fetch archived mailing list message', [
            'list' => $list->address,
            'message_id_hash' => $hash,
            'attempts' => $attempts,
            'error' => $exception->getMessage(),
        ]);
    }

    /**
     * The run ends early, before any cursor moves past messages it could neither store nor queue for a retry.
     */
    private function mustStop(MailingList $list): bool
    {
        return microtime(true) >= $this->deadline
            || $this->runFailures >= self::MAX_RUN_FAILURES
            || count($list->archive_pending_messages ?? []) >= self::MAX_PENDING;
    }

    /** @param list<array<string, mixed>> $pending */
    private function forgetPendingMessage(MailingList $list, array $pending, int|false $index): void
    {
        if ($index !== false) {
            unset($pending[$index]);
            $list->update(['archive_pending_messages' => $pending === [] ? null : array_values($pending)]);
        }
    }
}
