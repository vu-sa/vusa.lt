<?php

namespace Tests\Support\Scenarios;

use Cron\CronExpression;
use Illuminate\Console\Application;
use Illuminate\Console\Scheduling\CallbackEvent;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Once;
use RuntimeException;
use Tests\TestCase;

/** Moves a scenario through time, running jobs from the real schedule (routes/console.php) in-process. */
final readonly class ScenarioClock
{
    public function __construct(private TestCase $test) {}

    /** Jump without running anything, as if the next request came in at that moment. */
    public function jumpTo(string|Carbon $time): void
    {
        $this->test->travelTo(Carbon::parse($time));
        self::startFreshRequest();
    }

    /** Production forgets `once()` and scoped services between requests; a test is one long process. */
    public static function startFreshRequest(): void
    {
        Once::flush();
        app()->forgetScopedInstances();
    }

    /**
     * Run every occurrence of the named jobs after now and up to `$time`, each at its own scheduled minute.
     *
     * @param  list<string>  $only  Names given with `->name()` in routes/console.php; an unknown one fails.
     */
    public function advanceTo(string|Carbon $time, array $only): void
    {
        $end = Carbon::parse($time);

        $this->namedEvents($only)
            ->flatMap(fn (Event $event): array => array_map(
                fn (Carbon $at): array => ['at' => $at, 'event' => $event],
                $this->occurrences($event, now(), $end),
            ))
            ->sortBy(fn (array $run): int => $run['at']->getTimestamp())
            ->each(function (array $run): void {
                $this->jumpTo($run['at']);
                $this->run($run['event']);
            });

        $this->jumpTo($end);
    }

    /** Run the named jobs again right now, to prove that a repeat changes nothing. */
    public function rerun(array $only): void
    {
        $this->namedEvents($only)->each($this->run(...));
    }

    /**
     * @param  list<string>  $names
     * @return Collection<int, Event>
     */
    private function namedEvents(array $names): Collection
    {
        app(Kernel::class)->all(); // Loads routes/console.php.
        $events = collect(app(Schedule::class)->events())->filter(fn (Event $event): bool => in_array($event->description, $names, true));
        $missing = array_diff($names, $events->pluck('description')->all());

        if ($missing !== []) {
            throw new RuntimeException('Not in the schedule: '.implode(', ', $missing));
        }

        return $events->values();
    }

    /** @return list<Carbon> */
    private function occurrences(Event $event, Carbon $after, Carbon $end): array
    {
        $timezone = $event->timezone ?? config('app.timezone');
        $cron = new CronExpression($event->expression);
        $runs = [];
        $next = $after;

        while (($next = Carbon::instance($cron->getNextRunDate($next, 0, false, (string) $timezone)))->lte($end)) {
            $runs[] = $next->copy()->setTimezone(config('app.timezone'));
        }

        return $runs;
    }

    private function run(Event $event): void
    {
        if ($event instanceof CallbackEvent) {
            $event->run(app());

            return;
        }

        $command = substr((string) $event->command, strlen(Application::formatCommandString('')));
        $this->test->artisan($command)->assertSuccessful()->run();
    }
}
