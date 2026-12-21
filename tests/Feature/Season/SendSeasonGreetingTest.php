<?php

use App\Actions\GetMostLovedGreetings;
use App\Actions\ResolveSeasonGreetingAudience;
use App\Enums\NotificationType;
use App\Enums\ResponsibilityPurpose;
use App\Models\Duty;
use App\Models\DutyType;
use App\Models\Institution;
use App\Models\Tenant;
use App\Models\TreeOrnament;
use App\Models\TreeOrnamentHeart;
use App\Models\User;
use App\Notifications\SeasonGreetingNotification;
use App\Services\Notifications\NotificationAudience;
use App\Services\SystemDutyTypes;
use App\Settings\DutyTypeSettings;
use App\Settings\SeasonSettings;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('public');
    Notification::fake();
    $this->travelTo(CarbonImmutable::parse('2026-12-20 12:00:00', 'Europe/Vilnius'));
    $settings = app(SeasonSettings::class);
    $settings->enabled = true;
    $settings->save();
    Storage::disk('public')->put('season-tree/2026-20261220-100000.jpg', 'picture');

    $institution = Institution::factory()->for(Tenant::query()->first())->create();
    $this->repDuty = Duty::factory()->for($institution)->create();
    grantPurpose($this->repDuty, ResponsibilityPurpose::StudentRepresentation);
    $this->coordinatorDuty = Duty::factory()->for($institution)->create();
    grantPurpose($this->coordinatorDuty, ResponsibilityPurpose::StudentRepCoordination);
});

function greetingHolder(Duty $duty, string $start = '2026-09-01', ?string $end = null): User
{
    $user = User::factory()->create();
    $user->duties()->attach($duty, ['start_date' => $start, 'end_date' => $end]);

    return $user;
}

test('current representatives and coordinators are greeted once each', function (): void {
    $rep = greetingHolder($this->repDuty, end: '2026-12-20');
    $coordinator = greetingHolder($this->coordinatorDuty);
    $both = greetingHolder($this->repDuty);
    $both->duties()->attach($this->coordinatorDuty, ['start_date' => '2026-09-01']);
    $former = greetingHolder($this->repDuty, end: '2026-12-19');
    greetingHolder($this->repDuty, start: '2026-12-21');
    makeUser(Tenant::query()->first());

    expect(ResolveSeasonGreetingAudience::execute()->pluck('id')->sort()->values()->all())
        ->toBe(collect([$rep, $coordinator, $both])->pluck('id')->sort()->values()->all())
        ->and(app(NotificationAudience::class)->canReceive($rep, NotificationType::SeasonGreeting))->toBeTrue()
        ->and(app(NotificationAudience::class)->canReceive($former, NotificationType::SeasonGreeting))->toBeFalse();
});

test('every coordinator is greeted, whichever coordinator subtype the duty has', function (): void {
    $root = DutyType::factory()->create();
    $subtype = DutyType::factory()->create(['parent_id' => $root->id]);
    app(DutyTypeSettings::class)->fill(['coordinator_type_id' => $root->id])->save();
    app(SystemDutyTypes::class)->flush();
    [$marketing, $communication, $curator] = Duty::factory()->count(3)->for($this->repDuty->institution)->create()->all();
    $marketing->types()->sync([$root->id]);
    $communication->types()->sync([$subtype->id]);
    $curator->types()->sync([DutyType::factory()->create()->id]);
    $greeted = [greetingHolder($marketing), greetingHolder($communication)];
    greetingHolder($curator);
    greetingHolder($marketing, end: '2026-12-19');

    expect(ResolveSeasonGreetingAudience::execute()->pluck('id')->sort()->values()->all())
        ->toBe(collect($greeted)->pluck('id')->sort()->values()->all())
        ->and(ResolveSeasonGreetingAudience::representatives()->count())->toBe(0)
        ->and(app(NotificationAudience::class)->canReceive($greeted[1], NotificationType::SeasonGreeting))->toBeTrue();
});

test('running it again reaches only those who were missed', function (): void {
    $first = greetingHolder($this->repDuty);
    $this->artisan('season:send-greeting --force')->assertSuccessful();
    $second = greetingHolder($this->coordinatorDuty);
    $this->artisan('season:send-greeting --force')->assertSuccessful();

    Notification::assertSentToTimes($first, SeasonGreetingNotification::class, 1);
    Notification::assertSentToTimes($second, SeasonGreetingNotification::class, 1);
});

test('nothing is sent on a dry run or without confirmation', function (): void {
    greetingHolder($this->repDuty);

    $this->artisan('season:send-greeting --dry-run')->assertSuccessful();
    $this->artisan('season:send-greeting')->expectsConfirmation('Send the greeting to 1 people?', 'no')->assertSuccessful();

    Notification::assertNothingSent();
});

test('a test goes to one person by mail and does not count as their greeting', function (): void {
    $rep = greetingHolder($this->repDuty);
    $other = greetingHolder($this->repDuty);

    $this->artisan('season:send-greeting', ['--to' => $rep->email])->assertSuccessful();

    Notification::assertSentTo($rep, SeasonGreetingNotification::class, fn ($notification, array $channels): bool => $channels === ['mail']);
    Notification::assertNotSentTo($other, SeasonGreetingNotification::class);
    $this->assertDatabaseEmpty('notification_deliveries');
});

test('it refuses to send', function (Closure $arrange, array $options = ['--force' => true]): void {
    greetingHolder($this->repDuty);
    $arrange();

    $this->artisan('season:send-greeting', $options)->assertFailed();

    Notification::assertNothingSent();
})->with([
    'without a picture' => [fn () => Storage::disk('public')->deleteDirectory('season-tree')],
    'with a picture over a day old' => [fn () => test()->travelTo(CarbonImmutable::parse('2026-12-21 10:00:01', 'Europe/Vilnius'))],
    'once the tree is locked' => [fn () => test()->travelTo(CarbonImmutable::parse('2026-12-25 00:00:00', 'Europe/Vilnius'))],
    'on staging' => [fn () => config(['app.env' => 'staging'])],
    'a test to an unknown address' => [fn () => null, ['--to' => 'nobody@example.org']],
]);

test('the email shows the picture, the last day and what is left to do', function (): void {
    $user = User::factory()->create();
    $lastDay = CarbonImmutable::parse('2026-12-24');
    $render = fn (bool $hasOrnament): string => (string) new SeasonGreetingNotification(2026, $lastDay, 'https://example.org/tree.jpg', $hasOrnament)->toMail($user)->render();

    expect($render(false))->toContain('https://example.org/tree.jpg', 'iki gruodžio 24 d. imtinai', 'by 24 December', 'Pakabinti žaisliuką')
        ->and($render(true))->toContain('Apžiūrėti eglutę')->not->toContain('Pakabinti žaisliuką');
});

test('the five most loved visible greetings are quoted, and the thanks closes the email', function (): void {
    $hang = function (?string $greeting, int $hearts, array $attributes = []): TreeOrnament {
        $ornament = TreeOrnament::factory()->create(['year' => 2026, 'greeting' => $greeting, ...$attributes]);
        TreeOrnamentHeart::factory()->count($hearts)->for($ornament)->create();

        return $ornament;
    };
    $hang('Šeštas', 1);
    $hang('Penktas', 2);
    $hang('Ketvirtas', 3);
    $hang('Trečias', 4);
    $hang('Pirmas', 6);
    $hang('Antras', 5);
    $hang('Be širdelių', 0);
    $hang('Paslėptas', 6, ['greeting_hidden_at' => now()]);
    $hang(null, 6);
    $hang('Pernykštis', 6, ['year' => 2025]);
    $hang('Ištrinto žmogaus', 6)->user->delete();

    ['greetings' => $greetings, 'others' => $others] = GetMostLovedGreetings::execute(2026);
    $texts = array_column($greetings, 'text');
    expect($texts)->toBe(['Pirmas', 'Antras', 'Trečias', 'Ketvirtas', 'Penktas'])->and($others)->toBe(2);

    $mail = new SeasonGreetingNotification(2026, CarbonImmutable::parse('2026-12-24'), null, false, $texts, $others)->toMail(User::factory()->create());
    expect($mail->subject)->toBe('Gražių švenčių! Happy upcoming holidays!')
        ->and($mail->viewData['title'])->toBe($mail->subject)
        ->and((string) $mail->render())->not->toContain($greetings[0]['author'])
        ->toMatch('/Pirmas.*Antras.*Trečias.*Ketvirtas.*Penktas.*rasi dar 2 sveikinimus\..*Pakabinti žaisliuką.*Ačiū, kad šiemet rūpinaisi.*2 more greetings on the tree.*Hang an ornament.*Thank you for helping/su');
});

test('each language points to the other one below and greets the person in it', function (string $locale, array $inOrder): void {
    app()->setLocale($locale);
    $user = User::factory()->create(['name' => 'Jonas Jonaitis']);
    $html = (string) new SeasonGreetingNotification(2026, CarbonImmutable::parse('2026-12-24'), null, false)->toMail($user)->render();

    expect($html)->toMatch('/'.implode('.*', array_map(preg_quote(...), $inOrder)).'/su');
})->with([
    'Lithuanian first' => ['lt', ['English below', 'Labas, Jonai!', 'Hello, Jonas!']],
    'English first' => ['en', ['Lietuviškai žemiau', 'Hello, Jonas!', 'Labas, Jonai!']],
]);

test('the bell invites to the tree and ends with the thanks', function (bool $hasOrnament, string $invitation): void {
    app()->setLocale('lt');
    $greeting = new SeasonGreetingNotification(2026, CarbonImmutable::parse('2026-12-24'), null, $hasOrnament);
    $user = User::factory()->create();

    expect($greeting->title($user))->toBe('Gražių švenčių! Aplankyk VU SA eglutę')
        ->and($greeting->body($user))->toContain($invitation)->toEndWith(__('season-tree.greeting_email.thanks'));
})->with([[false, 'pakabink jį'], [true, 'palik širdelę']]);

test('a greeting still queued when the tree locks, or for a muted person, is not mailed', function (): void {
    $user = greetingHolder($this->repDuty);
    $greeting = new SeasonGreetingNotification(2026, CarbonImmutable::parse('2026-12-24'), null, false);
    expect($greeting->via($user))->toContain('mail')->and($greeting->shouldSend($user, 'mail'))->toBeTrue();

    $this->travelTo(CarbonImmutable::parse('2026-12-25 00:00:00', 'Europe/Vilnius'));
    expect($greeting->shouldSend($user, 'mail'))->toBeFalse();

    $this->travelTo(CarbonImmutable::parse('2026-12-20 12:00:00', 'Europe/Vilnius'));
    $user->update(['notification_preferences' => [...$user->notification_preferences, 'muted_until' => now()->addDay()->toIso8601String()]]);
    expect($greeting->via($user->fresh()))->not->toContain('mail');
});
