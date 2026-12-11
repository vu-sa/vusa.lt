<?php

namespace App\Actions;

use App\Models\MailingList;
use App\Services\Mailman\HyperkittyClient;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class FetchMailingListArchive
{
    private float $deadline;

    public function __construct(private readonly HyperkittyClient $hyperkitty) {}

    public function execute(MailingList $mailingList): int
    {
        return Cache::lock('mailing-list:archive:'.$mailingList->id, 900)->block(2, function () use ($mailingList): int {
            $this->deadline = microtime(true) + 600;
            $mailingList->refresh();
            if (! $this->hyperkitty->hasArchive($mailingList->address)) {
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
                if (microtime(true) >= $this->deadline) {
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
                if (microtime(true) >= $this->deadline) {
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
            if ($pendingIndex !== false) {
                unset($pending[$pendingIndex]);
            }
            $pending[] = Arr::only($email, ['message_id_hash', 'thread', 'subject', 'sender_name', 'sender', 'date']);
            $list->update(['archive_pending_messages' => array_values($pending)]);
            Log::warning('Failed to fetch archived mailing list message', [
                'list' => $list->address,
                'message_id_hash' => $hash,
                'error' => $exception->getMessage(),
            ]);

            return 0;
        }

        $list->messages()->firstOrCreate(['message_id_hash' => $hash], [
            'thread_id' => HyperkittyClient::threadId($email['thread'] ?? null),
            'subject' => isset($email['subject']) ? mb_substr((string) $email['subject'], 0, 255) : null,
            'sender_name' => isset($email['sender_name']) ? mb_substr((string) $email['sender_name'], 0, 255) : null,
            'sender_email' => HyperkittyClient::senderEmail($email['sender']['address'] ?? null),
            'sent_at' => isset($email['date']) ? Carbon::parse($email['date'])->setTimezone(config('app.timezone')) : null,
            'body_text' => $detail['body_text'],
            'attachments' => $detail['attachments'],
            'url' => $this->hyperkitty->messageUrl($list->address, $hash),
        ]);

        if ($retry) {
            $this->forgetPendingMessage($list, $pending, $pendingIndex);
        }

        return 1;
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
