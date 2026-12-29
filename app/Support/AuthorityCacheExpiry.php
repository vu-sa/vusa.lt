<?php

namespace App\Support;

use App\Actions\Cadences\ResolveCadenceWindows;
use App\Models\Cadence;
use App\Models\InstitutionSecretary;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Date boundaries fire no events, so cached access must end when a duty or secretary term ends.
 * Bound as scoped, so each request and queue job reads the boundaries once.
 */
final class AuthorityCacheExpiry
{
    /** @var array<string, array{date: string, end: string|null}> */
    private array $nextEnds = [];

    /** @var array<string, Collection<int, array{institution_id: string, cadence: Cadence, institution_exists: bool}>> */
    private array $secretaryWindows = [];

    public static function for(User $user, int $maxSeconds): Carbon
    {
        $cap = now()->addSeconds($maxSeconds);
        $nextEnd = app(self::class)->nextEnd($user);

        if ($nextEnd === null) {
            return $cap;
        }

        $boundary = Carbon::parse($nextEnd)->addDay()->startOfDay();

        return $boundary->lessThan($cap) ? $boundary : $cap;
    }

    public static function forget(string $userId): void
    {
        $expiry = app(self::class);
        unset($expiry->nextEnds[$userId], $expiry->secretaryWindows[$userId]);
    }

    /** @return Collection<int, array{institution_id: string, cadence: Cadence, institution_exists: bool}> */
    public function secretaryWindows(User $user): Collection
    {
        if (isset($this->secretaryWindows[$user->id])) {
            return $this->secretaryWindows[$user->id];
        }

        $nominations = InstitutionSecretary::query()->whereBelongsTo($user)->withExists('institution')->get();
        $liveInstitutions = $nominations->filter(fn (InstitutionSecretary $nomination): bool => (bool) $nomination->getAttribute('institution_exists'))
            ->pluck('institution_id')->flip();

        return $this->secretaryWindows[$user->id] = ResolveCadenceWindows::forNominations($nominations)
            ->map(fn (array $window): array => [
                ...$window,
                'institution_exists' => $liveInstitutions->has($window['institution_id']),
            ]);
    }

    private function nextEnd(User $user): ?string
    {
        $today = today()->toDateString();
        $cached = $this->nextEnds[$user->getKey()] ?? null;

        if ($cached !== null && $cached['date'] === $today) {
            return $cached['end'];
        }

        // The same relation authorization reads; the end date is the last day in office.
        $dutyEnd = $user->current_or_upcoming_duties()->min('dutiables.end_date');
        $secretaryEnd = $this->secretaryWindows($user)
            ->filter(fn (array $window): bool => $window['cadence']->end_date->toDateString() >= $today)
            ->map(fn (array $window): string => $window['cadence']->end_date->toDateString())
            ->min();
        $end = collect([$dutyEnd, $secretaryEnd])->filter()->min();

        $this->nextEnds[$user->getKey()] = ['date' => $today, 'end' => $end];

        return $end;
    }
}
