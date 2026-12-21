<?php

namespace App\Console\Commands;

use App\Actions\GetMostLovedGreetings;
use App\Actions\Notifications\RecordNotificationDelivery;
use App\Actions\ResolveSeasonGreetingAudience;
use App\Enums\EmailDelivery;
use App\Enums\NotificationType;
use App\Models\TreeOrnament;
use App\Models\User;
use App\Notifications\SeasonGreetingNotification;
use App\Services\SeasonTreePicture;
use App\Support\ActiveSeason;
use App\Support\Season;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;

#[Description('Send the Christmas greeting with the current tree to student representatives and all coordinators')]
#[Signature('season:send-greeting
                            {--to= : Send a test to this user only (by email); it is not counted as their greeting}
                            {--dry-run : Show who would get it and send nothing}
                            {--force : Send without asking}')]
class SendSeasonGreeting extends Command
{
    private const int PICTURE_MAX_AGE_HOURS = 24;

    /** @var array{greetings: list<array{text: string, author: string}>, others: int} */
    private array $loved = ['greetings' => [], 'others' => 0];

    public function handle(Season $season, SeasonTreePicture $pictures): int
    {
        $current = $season->current();

        if (config('app.env') === 'staging') {
            return $this->refuse('Staging does not send this email. See it on the mail previews page instead.');
        }

        if ($current === null || $current->treeLocked(now())) {
            return $this->refuse('The tree is not open, so nobody could hang an ornament.');
        }

        $picture = $pictures->latest($current->year);

        if ($picture === null || $picture['takenAt']->lessThan(now()->subHours(self::PICTURE_MAX_AGE_HOURS))) {
            return $this->refuse(($picture === null ? 'There is no picture of the tree yet.' : "The picture is from {$picture['takenAt']->toDateTimeString()}.")
                .' Take one first: '.route('seasonTree.show'));
        }

        $this->loved = GetMostLovedGreetings::execute($current->year);
        $to = $this->option('to');

        return is_string($to) && $to !== ''
            ? $this->sendTest($to, $current, $picture['url'])
            : $this->sendToEveryone($current, $picture);
    }

    private function sendTest(string $email, ActiveSeason $season, string $pictureUrl): int
    {
        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            return $this->refuse("No user has the email {$email}.");
        }

        if (! $this->getsEmailNow($user)) {
            return $this->refuse("{$user->name} has muted notifications or does not take this email at once, so nothing was sent.");
        }

        $hasOrnament = TreeOrnament::query()->where('year', $season->year)->where('user_id', $user->id)->exists();
        $user->notifyNow($this->greeting($season, $pictureUrl, $hasOrnament), ['mail']);
        $this->info('Sent a test to '.implode(', ', $user->notificationEmails()).'.');

        return self::SUCCESS;
    }

    /** @param array{url: string, takenAt: CarbonImmutable} $picture */
    private function sendToEveryone(ActiveSeason $season, array $picture): int
    {
        $recipients = ResolveSeasonGreetingAudience::execute()->get();
        $this->summarize($season, $picture, $recipients);

        if ($recipients->isEmpty() || $this->option('dry-run')) {
            $this->info('Nothing was sent.');

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm("Send the greeting to {$recipients->count()} people?")) {
            $this->info('Nothing was sent.');

            return self::SUCCESS;
        }

        $withOrnament = TreeOrnament::query()->where('year', $season->year)->pluck('user_id')->flip();
        $bar = $this->output->createProgressBar($recipients->count());
        $alreadySent = 0;

        $sent = RecordNotificationDelivery::each($recipients->map(function (User $user) use ($season, $picture, $withOrnament, $bar, &$alreadySent): Closure {
            return function () use ($user, $season, $picture, $withOrnament, $bar, &$alreadySent): bool {
                $bar->advance();
                $delivered = RecordNotificationDelivery::execute(
                    "season-greeting:{$season->year}:{$user->id}",
                    fn () => $user->notify($this->greeting($season, $picture['url'], $withOrnament->has($user->id))),
                );
                $alreadySent += $delivered ? 0 : 1;

                return $delivered;
            };
        }), rethrow: false);

        $bar->finish();
        $this->newLine(2);
        $failed = $recipients->count() - $sent - $alreadySent;
        $this->info("Queued {$sent} greetings; {$alreadySent} people had already got theirs.");

        if ($failed > 0) {
            return $this->refuse("{$failed} could not be queued. See the log, then run the command again: it only reaches those missed.");
        }

        return self::SUCCESS;
    }

    /**
     * @param  array{url: string, takenAt: CarbonImmutable}  $picture
     * @param  Collection<int, User>  $recipients
     */
    private function summarize(ActiveSeason $season, array $picture, Collection $recipients): void
    {
        $emailed = $recipients->filter($this->getsEmailNow(...))->count();

        $this->table(['Christmas greeting', (string) $season->year], [
            ['Student representatives', ResolveSeasonGreetingAudience::representatives()->count()],
            ['Coordinators, chairs and administrators', ResolveSeasonGreetingAudience::coordinators()->count()],
            ['People in total', $recipients->count()],
            ['Get the email now', $emailed],
            ['In the app or digest only', $recipients->count() - $emailed],
            ['Last day to hang', $this->lastDay($season)->toDateString()],
            ['Picture taken', $picture['takenAt']->toDateTimeString()],
            ['Picture', $picture['url']],
        ]);
        $this->line("Most loved greetings, quoted in the email without names ({$this->loved['others']} others):");
        $this->loved['greetings'] === []
            ? $this->line('  none yet')
            : $this->table(['Author', 'Greeting'], array_map(fn (array $greeting): array => [$greeting['author'], $greeting['text']], $this->loved['greetings']));
    }

    private function getsEmailNow(User $user): bool
    {
        return ($user->is_active ?? true)
            && ! $user->isGloballyMuted()
            && $user->emailDeliveryFor(NotificationType::SeasonGreeting) === EmailDelivery::Immediate;
    }

    private function greeting(ActiveSeason $season, string $pictureUrl, bool $hasOrnament): SeasonGreetingNotification
    {
        return new SeasonGreetingNotification($season->year, $this->lastDay($season), $pictureUrl, $hasOrnament, array_column($this->loved['greetings'], 'text'), $this->loved['others']);
    }

    /** The lock falls at midnight, so the day before is the last one to hang an ornament. */
    private function lastDay(ActiveSeason $season): CarbonImmutable
    {
        return $season->treeLocksAt->subDay();
    }

    private function refuse(string $reason): int
    {
        $this->error($reason);

        return self::FAILURE;
    }
}
