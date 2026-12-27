<?php

namespace Tests\Support\Scenarios;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Who belongs where on a given day, worked out from raw rows. It repeats the app's rules on purpose:
 * calling ResolveTaskAssignees or ResolveMailingListMembers would only compare the app with itself.
 */
final readonly class TermRules
{
    /**
     * @param  array<string, array{user: string, duty: string, body: string, start: string, end: ?string, email: ?string}>  $terms
     * @param  array<string, array{body: ?string, start: string, end: string, start_meeting: ?string, end_meeting: ?string}>  $cadences
     * @param  list<array{body: string, cadence: string, user: string}>  $secretaries
     * @param  array<string, array{body: string, day: string}>  $meetings
     */
    private function __construct(public array $terms, public array $cadences, public array $secretaries, public array $meetings) {}

    /** @param  list<string>  $bodies */
    public static function read(array $bodies): self
    {
        $day = fn (?string $value): ?string => $value === null ? null : substr($value, 0, 10);

        return new self(
            DB::table('dutiables')->join('duties', 'duties.id', '=', 'dutiables.duty_id')->whereIn('duties.institution_id', $bodies)
                ->orderBy('dutiables.id')->get(['dutiables.*', 'duties.institution_id'])
                ->mapWithKeys(fn (object $row): array => [$row->id => [
                    'user' => $row->dutiable_id, 'duty' => $row->duty_id, 'body' => $row->institution_id,
                    'start' => $day($row->start_date), 'end' => $day($row->end_date), 'email' => $row->additional_email,
                ]])->all(),
            DB::table('cadences')->orderBy('id')->get()->mapWithKeys(fn (object $row): array => [$row->id => [
                'body' => $row->institution_id, 'start' => $day($row->start_date), 'end' => $day($row->end_date),
                'start_meeting' => $row->start_meeting_id, 'end_meeting' => $row->end_meeting_id,
            ]])->all(),
            DB::table('institution_secretaries')->orderBy('cadence_id')->orderBy('institution_id')->orderBy('user_id')->get()
                ->map(fn (object $row): array => ['body' => $row->institution_id, 'cadence' => $row->cadence_id, 'user' => $row->user_id])->all(),
            DB::table('meetings')->join('institution_meeting', 'institution_meeting.meeting_id', '=', 'meetings.id')->orderBy('meetings.id')
                ->get(['meetings.id', 'meetings.start_time', 'institution_meeting.institution_id'])
                ->mapWithKeys(fn (object $row): array => [$row->id => ['body' => $row->institution_id, 'day' => $day($row->start_time)]])->all(),
        );
    }

    /** A body with its own cadences never looks at the shared ones. @return array<string, array<string, ?string>> */
    public function cadencesOf(string $body): array
    {
        $own = array_filter($this->cadences, fn (array $cadence): bool => $cadence['body'] === $body);
        $applicable = $own === [] ? array_filter($this->cadences, fn (array $cadence): bool => $cadence['body'] === null) : $own;
        uasort($applicable, fn (array $a, array $b): int => $a['start'] <=> $b['start']);

        return $applicable;
    }

    /** @return list<string> */
    public function secretariesOn(string $body, string $day): array
    {
        foreach ($this->cadencesOf($body) as $id => $cadence) {
            if ($cadence['start'] <= $day && $day <= $cadence['end']) {
                return $this->people(array_filter($this->secretaries, fn (array $row): bool => $row['body'] === $body && $row['cadence'] === $id));
            }
        }

        return [];
    }

    /** @return list<string> */
    public function repsOn(string $body, string $day): array
    {
        return $this->people(array_filter($this->terms, fn (array $term): bool => $term['body'] === $body && self::covers($term, $day)));
    }

    /** @return list<string> Who carries a task about that day. */
    public function assigneesOn(string $body, string $day): array
    {
        return $this->secretariesOn($body, $day) ?: $this->repsOn($body, $day);
    }

    public function belongsOn(string $user, string $body, string $day): bool
    {
        return in_array($user, [...$this->repsOn($body, $day), ...$this->secretariesOn($body, $day)], true);
    }

    /** In office now or elected for later. */
    public function hasUnendedTerm(string $user, string $body, string $today): bool
    {
        return array_any($this->terms, fn (array $term): bool => $term['user'] === $user && $term['body'] === $body
            && ($term['end'] === null || $term['end'] >= $today));
    }

    /** Secretary of a cadence that is running or yet to begin. */
    public function hasUnendedNomination(string $user, string $body, string $today): bool
    {
        return array_any($this->secretaries, fn (array $row): bool => $row['user'] === $user && $row['body'] === $body
            && $this->cadences[$row['cadence']]['end'] >= $today);
    }

    /**
     * @param  array<string, array{body: ?string, start: string, end: string, ...}>  $cadences
     * @param  array{body: ?string, start: string, end: string, ...}  $row
     */
    public static function overlapsAny(array $cadences, array $row, ?string $except = null): bool
    {
        return array_any($cadences, fn (array $other, string $id): bool => $id !== $except && $other['body'] === $row['body']
            && $other['start'] <= $row['end'] && $row['start'] <= $other['end']);
    }

    /** Whether someone belonged at any time in the 30 days before `$today`, or still has a term. */
    public function mayStillFinish(string $user, string $body, string $today): bool
    {
        if ($this->hasUnendedTerm($user, $body, $today)) {
            return true;
        }
        for ($back = 0; $back <= 30; $back++) {
            if ($this->belongsOn($user, $body, Carbon::parse($today)->subDays($back)->toDateString())) {
                return true;
            }
        }

        return false;
    }

    /** @return ?string The id of the term a new period would collide with. */
    public function collision(string $user, string $duty, string $start, ?string $end, ?string $except = null): ?string
    {
        return array_find_key($this->terms, fn (array $term, string $id): bool => $id !== $except && $term['user'] === $user && $term['duty'] === $duty
            && ($end === null || $term['start'] <= $end) && ($term['end'] === null || $term['end'] >= $start));
    }

    /**
     * One address per person: the assignment's own, else the personal one.
     *
     * @param  ?string  $body  Null takes the reps of every body.
     * @param  array<string, string>  $personalEmails  By user id.
     * @return list<string>
     */
    public function addressesOn(?string $body, string $day, array $personalEmails): array
    {
        $terms = array_filter($this->terms, fn (array $term): bool => ($body === null || $term['body'] === $body) && self::covers($term, $day));
        uksort($terms, fn (string $a, string $b): int => [$terms[$a]['start'], $a] <=> [$terms[$b]['start'], $b]);
        $addresses = [];
        foreach ($terms as $term) {
            $addresses[$term['user']] ??= $term['email'];
        }
        $emails = array_map(fn (string $user): string => $addresses[$user] ?? $personalEmails[$user], array_keys($addresses));
        sort($emails);

        return $emails;
    }

    /** @param  array{start: string, end: ?string, ...}  $term */
    private static function covers(array $term, string $day): bool
    {
        return $term['start'] <= $day && ($term['end'] === null || $term['end'] >= $day);
    }

    /** @return list<string> */
    private function people(array $rows): array
    {
        $users = array_values(array_unique(array_column($rows, 'user')));
        sort($users);

        return $users;
    }
}
