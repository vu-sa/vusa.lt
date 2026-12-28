<?php

namespace App\Console\Commands;

use App\Actions\ActivityRequests\ResolveActivityRequestEligibility;
use App\Actions\BuildNotificationDigest;
use App\Enums\EmailDelivery;
use App\Enums\InstitutionActivityCampaign;
use App\Enums\NotificationType;
use App\Models\InstitutionActivityRequest;
use App\Models\NotificationDigestQueue;
use App\Models\User;
use App\Notifications\InstitutionActivityNotification;
use App\Services\Notifications\NotificationRecordAccess;
use App\Support\QuietHours;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Runs hourly: daily digests follow the chosen local hour; four-hour digests use queue age.
 * Quiet hours hold all digests until 07:00.
 */
#[Description('Process and send notification email digests based on user preferences')]
#[Signature('notifications:send-digests')]
class ProcessNotificationDigests extends Command
{
    public function handle(ResolveActivityRequestEligibility $eligibility, BuildNotificationDigest $builder, NotificationRecordAccess $records): int
    {
        if (QuietHours::isQuiet(now())) {
            $this->info('Quiet hours — digests are held until 07:00.');

            return self::SUCCESS;
        }

        $pendingByUser = NotificationDigestQueue::query()
            ->orderBy('created_at', 'asc')
            ->get()
            ->groupBy('user_id');

        if ($pendingByUser->isEmpty()) {
            $this->info('No pending digests to process.');

            return self::SUCCESS;
        }

        $users = User::query()
            ->whereKey($pendingByUser->keys())
            ->with('current_duties')
            ->get()
            ->keyBy('id');
        $sentCount = 0;
        $skippedCount = 0;
        $failedCount = 0;

        foreach ($pendingByUser as $userId => $digestItems) {
            try {
                $user = $users->get($userId);
                $digestEmails = $user !== null ? $user->notificationEmails() : [];
                $itemIds = $digestItems->pluck('id');

                if ($user === null || $digestEmails === []) {
                    NotificationDigestQueue::whereKey($itemIds)->delete();

                    continue;
                }

                if (! $this->shouldSendDigest($user, $digestItems)) {
                    $skippedCount++;

                    continue;
                }

                $deliverable = $records->withoutWithdrawnComments($this->filterDeliverableItems($digestItems, $user), $user);
                $deliverable = $records->withoutWithdrawnMeetings($deliverable, $user);
                $deliverable = $this->refreshActivityRequests($deliverable, $user, $eligibility);

                if ($deliverable->isNotEmpty()) {
                    // sendNow surfaces transport failures before removing the queued items.
                    Mail::to($digestEmails)->sendNow($builder->execute($user, $deliverable));
                }

                NotificationDigestQueue::whereKey($itemIds)->delete();

                if ($deliverable->isNotEmpty()) {
                    $sentCount++;
                    $this->info('Sent digest to '.implode(', ', $digestEmails)." with {$deliverable->count()} notifications.", 'v');
                }
            } catch (Throwable $exception) {
                $failedCount++;
                $this->error("Failed to process digest for user {$userId}: {$exception->getMessage()}");

                Log::error('Failed to send notification digest', [
                    'user_id' => $userId,
                    'items' => $digestItems->count(),
                    'exception' => $exception,
                ]);
            }
        }

        $this->info("Processed digests: {$sentCount} sent, {$skippedCount} skipped (not time yet), {$failedCount} failed.");

        return $failedCount === 0 ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @param  SupportCollection<int, NotificationDigestQueue>  $items
     * @return SupportCollection<int, NotificationDigestQueue>
     */
    private function filterDeliverableItems(SupportCollection $items, User $user): SupportCollection
    {
        $muted = $user->isGloballyMuted();

        return $items->filter(function (NotificationDigestQueue $item) use ($user, $muted): bool {
            $type = NotificationType::tryFrom($item->data['type'] ?? '')
                ?? ($item->notification_class === InstitutionActivityNotification::class ? NotificationType::InstitutionActivity : null);

            return ! $muted
                && ($type === null || ! $type->isSuperAdminOnly() || $user->isSuperAdmin())
                && ($type === null || $user->emailDeliveryFor($type) === EmailDelivery::Digest);
        });
    }

    /**
     * @param  SupportCollection<int, NotificationDigestQueue>  $digestItems
     * @return SupportCollection<int, NotificationDigestQueue>
     */
    private function refreshActivityRequests(SupportCollection $digestItems, User $user, ResolveActivityRequestEligibility $eligibility): SupportCollection
    {
        $activityItems = $digestItems->where('notification_class', InstitutionActivityNotification::class);

        if ($activityItems->isEmpty()) {
            return $digestItems;
        }

        $requestIds = $activityItems->flatMap(fn ($item) => $item->data['activity_request_ids'] ?? [])->unique();

        if ($requestIds->isEmpty()) {
            $activityRequests = new Collection;
        } else {
            $activityRequests = InstitutionActivityRequest::query()->open()->whereKey($requestIds)
                ->where('recipient_id', $user->id)->whereHas('institution')->whereHas('recipient')
                ->with(['institution.meetings', 'institution.checkIns', 'institution.types', 'recipient', 'requestedBy', 'task'])->get()->keyBy('id');
            $activityRequests->where('campaign_type', InstitutionActivityCampaign::MissingMeetings)
                ->loadMissing(['institution.meetings.agendaItems.votes', 'institution.meetings.institutions.types']);
        }

        return $digestItems->filter(function ($item) use ($user, $activityRequests, $eligibility): bool {
            if ($item->notification_class !== InstitutionActivityNotification::class || ! isset($item->data['activity_request_ids'])) {
                return true;
            }
            $requests = $activityRequests->only($item->data['activity_request_ids'])->values()->filter($eligibility->shouldDeliver(...));
            if ($requests->isEmpty()) {
                return false;
            }
            $item->data = new InstitutionActivityNotification(new Collection($requests->all()))->toDigestItem($user);

            return true;
        });
    }

    /**
     * Daily delivery follows the local clock, including across DST changes.
     *
     * @param  SupportCollection<int, NotificationDigestQueue>|null  $items
     */
    protected function shouldSendDigest(User $user, ?SupportCollection $items = null): bool
    {
        $frequencyHours = $user->getDigestFrequencyHours();

        $oldestItem = $items !== null
            ? $items->first()
            : NotificationDigestQueue::where('user_id', $user->id)
                ->orderBy('created_at', 'asc')
                ->first();

        if (! $oldestItem) {
            return false;
        }

        if ($frequencyHours === 24) {
            return now()->setTimezone(config('app.timezone'))->hour === $user->getDigestSendHour();
        }

        $oldestTime = Carbon::parse($oldestItem->created_at);
        $hoursSinceOldest = $oldestTime->diffInHours(now());

        return $hoursSinceOldest >= $frequencyHours;
    }
}
