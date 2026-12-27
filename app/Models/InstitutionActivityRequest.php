<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Contracts\LockedByArchive;
use App\Enums\InstitutionActivityAnswer;
use App\Enums\InstitutionActivityCampaign;
use App\Services\MeetingCompletionService;
use App\Support\Archive\ArchiveLock;
use Carbon\CarbonInterface;
use Database\Factories\InstitutionActivityRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

/**
 * The signed link authorizes only this recipient's answer.
 *
 * @property string $id
 * @property string $send_id
 * @property string $institution_id
 * @property string $recipient_id
 * @property string|null $requested_by_id
 * @property string|null $task_id
 * @property Carbon $period_start
 * @property string|null $note
 * @property InstitutionActivityAnswer|null $answer
 * @property Carbon|null $answered_at
 * @property Carbon|null $resolved_at
 * @property string|null $meeting_id
 * @property string|null $check_in_id
 * @property Carbon $expires_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property InstitutionActivityCampaign $campaign_type
 * @property Carbon|null $period_end
 * @property string|null $locale
 * @property string|null $resolution_source
 * @property string|null $resolved_by_request_id
 * @property-read InstitutionCheckIn|null $checkIn
 * @property-read Collection<int, InstitutionCheckIn> $checkIns
 * @property-read Institution|null $institution
 * @property-read Meeting|null $meeting
 * @property-read Collection<int, Meeting> $meetings
 * @property-read User|null $recipient
 * @property-read User|null $requestedBy
 * @property-read InstitutionActivityRequest|null $resolvedByRequest
 * @property-read Task|null $task
 *
 * @method static \Database\Factories\InstitutionActivityRequestFactory factory($count = null, $state = [])
 * @method static Builder<static>|InstitutionActivityRequest newModelQuery()
 * @method static Builder<static>|InstitutionActivityRequest newQuery()
 * @method static Builder<static>|InstitutionActivityRequest open()
 * @method static Builder<static>|InstitutionActivityRequest query()
 *
 * @mixin \Eloquent
 */
#[Unguarded]
class InstitutionActivityRequest extends Model implements LockedByArchive
{
    /** @use HasFactory<InstitutionActivityRequestFactory> */
    use HasFactory, HasUlids;

    public const int LINK_LIFETIME_DAYS = 14;

    #[\Override]
    protected $attributes = ['campaign_type' => 'activity_confirmation'];

    #[\Override]
    protected function casts(): array
    {
        return [
            'period_start' => DateOnly::class,
            'period_end' => DateOnly::class,
            'campaign_type' => InstitutionActivityCampaign::class,
            'answer' => InstitutionActivityAnswer::class,
            'answered_at' => 'datetime',
            'resolved_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_id');
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function meeting(): BelongsTo
    {
        return $this->belongsTo(Meeting::class);
    }

    public function checkIn(): BelongsTo
    {
        return $this->belongsTo(InstitutionCheckIn::class, 'check_in_id');
    }

    public function resolvedByRequest(): BelongsTo
    {
        return $this->belongsTo(self::class, 'resolved_by_request_id');
    }

    /**
     * Still waiting for an answer: nobody answered it and the institution's activity was not recorded since.
     *
     * @param  Builder<static>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('answered_at')->whereNull('resolved_at')->where('expires_at', '>', now());
    }

    /** The reply page and its validation errors speak the language of the email. */
    public function pageLocale(): string
    {
        return in_array($this->locale, ['lt', 'en'], true) ? $this->locale : app()->getLocale();
    }

    public function periodEnd(): Carbon
    {
        return $this->period_end ?? today();
    }

    /** @return Collection<int, Meeting> */
    public function incompleteMeetings(): Collection
    {
        if ($this->institution === null) {
            return new Collection;
        }

        return app(MeetingCompletionService::class)->incompleteInPeriod($this->institution->meetings, $this->period_start, $this->periodEnd());
    }

    public function meetings(): BelongsToMany
    {
        return $this->belongsToMany(Meeting::class, 'institution_activity_request_results', 'request_id', 'meeting_id');
    }

    public function checkIns(): BelongsToMany
    {
        return $this->belongsToMany(InstitutionCheckIn::class, 'institution_activity_request_results', 'request_id', 'check_in_id');
    }

    public function isOpen(): bool
    {
        return $this->answered_at === null && $this->resolved_at === null && $this->expires_at->isFuture();
    }

    /** A colleague's answer closes the question, but a meeting they did not know about can still be added. */
    public function acceptsMeetings(): bool
    {
        return $this->answered_at === null && $this->expires_at->isFuture();
    }

    /**
     * Open questions block another send; answered or resolved ones only block periods they cover.
     */
    public function alreadyAsks(string $recipientId, InstitutionActivityCampaign $campaign, CarbonInterface $start, CarbonInterface $end): bool
    {
        return $this->recipient_id === $recipientId
            && $this->campaign_type === $campaign
            && $this->answer !== InstitutionActivityAnswer::NotMine
            && ($this->isOpen() || (($this->answered_at !== null || $this->resolved_at !== null)
                && $this->period_start->lte($start) && $this->periodEnd()->gte($end)));
    }

    /**
     * Stretches of the period, from $start on, that no check-in covers yet.
     *
     * @return list<array{Carbon, Carbon}>
     */
    public function uncoveredPeriods(?Carbon $start = null, ?Carbon $end = null): array
    {
        $cursor = ($start ?? $this->period_start)->copy();
        $end ??= $this->periodEnd();
        $covered = $this->institution->checkIns()->whereDate('end_date', '>=', $cursor)->whereDate('start_date', '<=', $end)->orderBy('start_date')->get();
        $gaps = [];
        foreach ($covered as $checkIn) {
            if ($cursor->lt($checkIn->start_date)) {
                $gaps[] = [$cursor->copy(), $checkIn->start_date->copy()->subDay()->min($end)];
            }
            $cursor = $cursor->max($checkIn->end_date->copy()->addDay());
        }
        if ($cursor->lte($end)) {
            $gaps[] = [$cursor, $end];
        }

        return $gaps;
    }

    /**
     * What "Everything is recorded" vouches for: the time after the last meeting, not before it.
     *
     * @return list<array{Carbon, Carbon}>
     */
    public function uncoveredAfterLastMeeting(): array
    {
        $last = $this->institution->meetings()
            ->whereDate('start_time', '>=', $this->period_start)
            ->whereDate('start_time', '<=', $this->periodEnd())
            ->max('start_time');

        return $this->uncoveredPeriods($last === null ? null : Carbon::parse($last)->startOfDay()->addDay());
    }

    /**
     * The page a link in the email opens. It only shows the question; answering is a POST.
     */
    public function answerUrl(?InstitutionActivityAnswer $answer = null): string
    {
        return URL::temporarySignedRoute('activityAnswers.show', $this->expires_at, array_filter([
            'activityRequest' => $this->id,
            'answer' => $answer?->value,
        ]));
    }

    public function submitUrl(): string
    {
        return URL::temporarySignedRoute('activityAnswers.store', $this->expires_at, ['activityRequest' => $this->id]);
    }

    public function archiveParents(): iterable
    {
        return [ArchiveLock::parent($this, 'institution')];
    }
}
