<?php

use App\Actions\RecordMeeting;
use App\Enums\InstitutionActivityAnswer;
use App\Enums\InstitutionActivityCampaign;
use App\Mail\NotificationDigest;
use App\Models\Duty;
use App\Models\DutyType;
use App\Models\Institution;
use App\Models\InstitutionActivityRequest;
use App\Models\InstitutionCheckIn;
use App\Models\Meeting;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\InstitutionActivityNotification;
use Database\Seeders\DocsSeeder;
use Database\Seeders\ResponsibilitySeeder;
use Database\Seeders\TypeSeeder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Vite;

pest()->use(RefreshDatabase::class);

it('renders compact email actions for each institution without overflow on narrow and wide screens', function (): void {
    $first = InstitutionActivityRequest::factory()->create(['period_end' => today()]);
    $second = InstitutionActivityRequest::factory()->create(['recipient_id' => $first->recipient_id, 'period_end' => today()]);
    $page = visit('/robots.txt');
    foreach (['activity_confirmation', 'missing_meetings', 'digest'] as $campaign) {
        if ($campaign === 'missing_meetings') {
            foreach ([$first, $second] as $request) {
                $request->update(['campaign_type' => $campaign]);
                app(RecordMeeting::class)->execute($request->institution, now()->subWeek());
            }
        }
        $notification = new InstitutionActivityNotification(new Collection([$first, $second]));
        $mail = $campaign === 'digest' ? new NotificationDigest($first->recipient, ['meeting' => [$notification->toDigestItem($first->recipient)]]) : $notification->toMail($first->recipient);
        $page->page()->setContent((string) $mail->render());
        foreach ([390, 820, 1180, 1440] as $width) {
            $page->resize($width, 900);
            expect($page->script('document.documentElement.scrollWidth <= innerWidth'))->toBeTrue();
        }
    }
    $page->assertNoJavaScriptErrors();
});

it('submits several meetings through the signed form and renders without overflow in either theme', function (): void {
    app(Vite::class)->useHotFile(storage_path('framework/testing/vite-hot-disabled'));
    $page = visit('/robots.txt');
    $request = InstitutionActivityRequest::factory()->create(['campaign_type' => 'missing_meetings', 'period_end' => today(), 'locale' => 'lt']);
    navigateTo($page, $request->answerUrl(InstitutionActivityAnswer::Met));
    $page->page()->waitForSelector('#activity-reply form', ['timeout' => 15000]);
    foreach ([390, 820, 1180, 1440] as $width) {
        $page->resize($width, 900);
        foreach (['light', 'dark'] as $theme) {
            $page->script('document.documentElement.classList.toggle("dark", '.($theme === 'dark' ? 'true' : 'false').')');
            expect($page->script('document.documentElement.scrollWidth <= innerWidth'))->toBeTrue();
        }
    }
    $page->assertMissing('[data-slot=add-meeting]');
    $page->fill('#date-0', today()->subWeek()->toDateString());
    $page->fill('#time-0', '09:32');
    $page->click('[data-slot=add-meeting]');
    $page->fill('#date-1', today()->subDay()->toDateString());
    $page->select('#type-1', 'email');
    $page->assertMissing('#time-1');
    $page->script('document.querySelector("button[aria-controls=answer-complete]").focus()');
    $page->page()->locator('button[aria-controls=answer-complete]')->press('Enter');
    $page->assertPresent('#answer-complete');
    $page->click('button[aria-controls=answer-met]');
    $page->assertNoJavaScriptErrors();
    $page->click('button[type=submit]');
    $page->assertSee(__('activity_requests.done.met'))->assertNoJavaScriptErrors();
    expect($request->fresh()->meetings)->toHaveCount(2)
        ->and(Meeting::query()->where('type', 'in-person')->sole()->start_time->format('H:i'))->toBe('09:32')
        ->and(Meeting::query()->where('type', 'email')->sole()->start_time->format('H:i'))->toBe('23:59');
});

it('opens request history from an institution record against the built bundle', function (): void {
    $tenant = Tenant::query()->first();
    $user = makeTenantUserWithRole(ResponsibilitySeeder::REP_COORDINATION, $tenant);
    $institution = Institution::factory()->for($tenant)->create();
    $report = InstitutionCheckIn::factory()->create([
        'institution_id' => $institution->id,
        'start_date' => today()->subMonth(),
        'end_date' => today(),
    ]);
    $request = InstitutionActivityRequest::factory()->create([
        'institution_id' => $institution->id,
        'requested_by_id' => $user->id,
        'period_start' => today()->subMonth(),
        'period_end' => today(),
        'answered_at' => now(),
        'answer' => InstitutionActivityAnswer::NotMet,
        'check_in_id' => $report->id,
    ]);
    $colleague = User::factory()->create(['name' => 'Aleksandra Marija Petrauskaitė-Kazlauskaitė']);
    $request->replicate()->forceFill([
        'recipient_id' => $colleague->id,
        'period_start' => today()->subWeeks(2),
        'answered_at' => null,
        'answer' => null,
        'resolved_at' => now(),
        'resolution_source' => 'check_in',
        'resolved_by_request_id' => $request->id,
    ])->save();
    $automatic = InstitutionActivityRequest::factory()->create([
        'institution_id' => $institution->id,
        'requested_by_id' => null,
        'period_start' => today()->subMonths(2),
        'period_end' => today()->subMonth(),
        'created_at' => now()->subMonth(),
        'resolved_at' => now()->subWeeks(2),
        'resolution_source' => 'task_completed',
    ]);
    $automatic->replicate()->forceFill(['recipient_id' => $colleague->id, 'created_at' => $automatic->created_at])->save();
    User::factory()->count(8)->create()->each(function (User $extra) use ($automatic): void {
        $automatic->replicate()->forceFill(['recipient_id' => $extra->id, 'created_at' => $automatic->created_at])->save();
    });
    $page = loginAsAdmin($user, route('institutions.show', $institution, absolute: false));
    waitForInertiaRender($page, '[data-slot=admin-shell]');
    $page->click('[role=tab]:has-text("Užklausos atstovams")');
    $page->assertSee($request->recipient->name)
        ->assertSeeIn('[data-slot=activity-request-linked-closures]', $colleague->name)
        ->assertNoJavaScriptErrors();
    $page->resize(390, 900);
    $page->click('[data-slot=activity-request-history] [data-slot=users-avatar-group]')
        ->assertSeeIn('[data-slot=users-avatar-group-popover]', $automatic->recipient->name)
        ->assertSeeIn('[data-slot=users-avatar-group-popover]', $colleague->name);
    $page->click('[data-slot=activity-request-history] [data-slot=users-avatar-group]')
        ->assertNotPresent('[data-slot=users-avatar-group-popover]');
    foreach ([390, 820, 1180, 1440] as $width) {
        $page->resize($width, 900);
        foreach (['light', 'dark'] as $theme) {
            $page->script('document.documentElement.classList.toggle("dark", '.($theme === 'dark' ? 'true' : 'false').')');
            expect($page->script('document.documentElement.scrollWidth <= innerWidth'))->toBeTrue()
                ->and($page->script(<<<'JS'
                (() => {
                    const entries = [...document.querySelectorAll('[data-slot=activity-request-sending]')];
                    const [first, second] = entries.map(entry => entry.getBoundingClientRect());
                    return first.left === second.left
                        && first.bottom <= second.top
                        && entries.every(entry => entry.scrollWidth <= entry.clientWidth);
                })()
                JS))->toBeTrue();
        }
    }
});

it('reviews incomplete records for the sending representative without overflow in the action window', function (): void {
    $tenant = Tenant::query()->first();
    $user = makeTenantUserWithRole(ResponsibilitySeeder::REP_COORDINATION, $tenant);
    $institution = Institution::factory()->for($tenant)->create();
    $duty = Duty::factory()->for($institution)->create();
    $type = DutyType::query()->findOrFail(TypeSeeder::STUDENT_REPRESENTATIVE_DUTY_TYPE_ID);
    $duty->types()->attach($type);
    $user->duties()->attach($duty, ['start_date' => today()->subMonth()]);
    app(RecordMeeting::class)->execute($institution, now()->subWeek());
    $page = loginAsAdmin($user, route('institutions.show', $institution, absolute: false));
    waitForInertiaRender($page, '[data-slot=admin-shell]');
    $page->click('header:has([data-slot=record-title]) [data-testid=record-overflow-trigger]');
    $page->click('[role=menuitem]:has-text("Paklausti, ar vyko posėdžiai")');
    $page->click('[data-slot=action-choice-button]:has-text("Papildyk posėdžių įrašus")');
    $page->page()->waitForSelector('[data-slot=activity-request-preview]', ['timeout' => 15000]);
    $page->assertPresent('[data-slot=activity-request-preview]')->assertNoJavaScriptErrors();
    foreach ([390, 820, 1180, 1440] as $width) {
        $page->resize($width, 900);
        $page->page()->waitForSelector('[data-slot=activity-request-preview]', ['timeout' => 15000]);
        $page->assertPresent('[data-slot=activity-request-preview]');
        foreach (['light', 'dark'] as $theme) {
            $page->script('document.documentElement.classList.toggle("dark", '.($theme === 'dark' ? 'true' : 'false').')');
            expect($page->script('document.documentElement.scrollWidth <= innerWidth'))->toBeTrue();
        }
    }
});

it('captures documentation reference frames for activity requests', function (): void {
    $this->seed(DocsSeeder::class);

    $coordinator = User::query()->firstWhere('email', DocsSeeder::COORDINATOR_EMAIL);
    $representative = User::query()->firstWhere('email', DocsSeeder::REPRESENTATIVE_EMAIL);
    $committee = Institution::query()->where('name->lt', DocsSeeder::COMMITTEE_INSTITUTION)->firstOrFail();
    $request = InstitutionActivityRequest::query()->where('institution_id', $committee->id)->firstOrFail();
    $request->delete();

    // 1. Action window review screen
    $page = loginAsAdmin($coordinator, route('institutions.show', $committee, absolute: false), 1440, 900);
    waitForInertiaRender($page, '[data-slot=admin-shell]');
    $page->click('header:has([data-slot=record-title]) [data-testid=record-overflow-trigger]');
    $page->click('[role=menuitem]:has-text("Paklausti, ar vyko posėdžiai")');
    $page->click('[data-slot=action-choice-button]:has-text("Ar vyko posėdis?")');
    $page->page()->waitForSelector('[data-slot=activity-request-preview]', ['timeout' => 15000]);
    $page->fill('#activity-request-note', 'Ar per pastarąjį mėnesį vyko Skraidymo SPK posėdis? Laukiame informacijos apie priimtus sprendimus.');
    docsScreenshot($page, 'activity-request-review', selector: '[role="dialog"]');
    $page->assertNoJavaScriptErrors();

    // Recreate the request for the email and reply frames
    $request = InstitutionActivityRequest::factory()->create([
        'institution_id' => $committee->id,
        'recipient_id' => $representative->id,
        'requested_by_id' => $coordinator->id,
        'campaign_type' => InstitutionActivityCampaign::ActivityConfirmation,
        'period_start' => now()->subDays(30),
        'period_end' => today(),
        'note' => 'Ar per pastarąjį mėnesį vyko Skraidymo SPK posėdis? Laukiame informacijos apie priimtus sprendimus.',
        'locale' => 'lt',
    ]);

    // 2. Request history on the institution record, with an earlier automatic request already answered
    $meeting = app(RecordMeeting::class)->execute($committee, now()->subMonths(2)->subWeek());
    InstitutionActivityRequest::factory()->create([
        'institution_id' => $committee->id,
        'recipient_id' => $representative->id,
        'requested_by_id' => null,
        'campaign_type' => InstitutionActivityCampaign::ActivityConfirmation,
        'period_start' => now()->subMonths(3),
        'period_end' => now()->subMonths(2),
        'answer' => InstitutionActivityAnswer::Met,
        'answered_at' => now()->subMonths(2)->addDay(),
        'meeting_id' => $meeting->id,
        'note' => null,
        'created_at' => now()->subMonths(2),
    ]);
    navigateTo($page, route('institutions.show', $committee));
    waitForInertiaRender($page, '[data-slot=admin-shell]');
    $page->click('[role=tab]:has-text("Užklausos atstovams")');
    waitForInertiaRender($page, '[data-slot=activity-request-history]');
    $page->resize(1180, 900);
    docsScreenshot($page, 'activity-request-history', selector: '[data-slot=activity-request-history]');
    $page->resize(1440, 1100);
    $page->script('document.querySelector("[data-slot=admin-scroll-area]")?.scrollTo(0, 0)');
    docsScreenshot($page, 'v3-request-history', highlights: ['[data-slot=activity-request-history]']);

    // 3. Email notification
    $notification = new InstitutionActivityNotification(new Collection([$request]));
    $mail = $notification->toMail($representative);
    $page->resize(640, 950);
    // setContent over the admin shell never reaches "load"; start from a bare page.
    navigateTo($page, '/robots.txt');
    $page->page()->setContent((string) $mail->render());
    docsScreenshot($page, 'activity-request-email');

    // 4. Public non-login answer page
    app(Vite::class)->useHotFile(storage_path('framework/testing/vite-hot-disabled'));
    navigateTo($page, $request->answerUrl(InstitutionActivityAnswer::Met));
    $page->page()->waitForSelector('#activity-reply form', ['timeout' => 15000]);
    $page->resize(820, 900);
    docsScreenshot($page, 'activity-request-reply', selector: 'main');
    $page->assertNoJavaScriptErrors();
});

it('records exact minutes using native date and time controls on a phone', function (): void {
    app(Vite::class)->useHotFile(storage_path('framework/testing/vite-hot-disabled'));
    $request = InstitutionActivityRequest::factory()->create(['period_end' => today()]);
    $page = visit($request->answerUrl(InstitutionActivityAnswer::Met))->on()->iPhone14Pro()
        ->assertPresent('#activity-reply form');
    $page->fill('input[type=date]', today()->subDay()->toDateString());
    $page->fill('input[type=time]', '07:12');
    $page->click('button[type=submit]');

    $page->assertSee(__('activity_requests.done.met'))->assertNoJavaScriptErrors();
    expect($request->fresh()->meetings->sole()->start_time->format('H:i'))->toBe('07:12');
});

it('shows locked confirmation state with explanation for incomplete meetings and renders mixed emails without overflow', function (): void {
    app(Vite::class)->useHotFile(storage_path('framework/testing/vite-hot-disabled'));
    $missing = InstitutionActivityRequest::factory()->create(['campaign_type' => 'missing_meetings', 'period_end' => today(), 'locale' => 'lt']);
    $activity = InstitutionActivityRequest::factory()->create(['send_id' => $missing->send_id, 'recipient_id' => $missing->recipient_id, 'period_end' => today(), 'locale' => 'lt']);
    app(RecordMeeting::class)->execute($missing->institution, now()->subWeek());

    $page = visit('/robots.txt');
    $mail = new InstitutionActivityNotification(new Collection([$missing, $activity]))->toMail($missing->recipient);
    $page->page()->setContent((string) $mail->render());
    foreach ([390, 820, 1180, 1440] as $width) {
        $page->resize($width, 900);
        expect($page->script('document.documentElement.scrollWidth <= innerWidth'))->toBeTrue();
    }

    navigateTo($page, $missing->answerUrl(InstitutionActivityAnswer::Complete));
    $page->page()->waitForSelector('#activity-reply form', ['timeout' => 15000]);
    $page->assertPresent('[data-slot=choice-disabled-reason]')
        ->assertSee(__('activity_requests.recheck_status'))
        ->assertSee(__('activity_requests.campaigns.activity_confirmation'));
    foreach ([390, 820, 1180, 1440] as $width) {
        $page->resize($width, 900);
        foreach (['light', 'dark'] as $theme) {
            $page->script('document.documentElement.classList.toggle("dark", '.($theme === 'dark' ? 'true' : 'false').')');
            expect($page->script('document.documentElement.scrollWidth <= innerWidth'))->toBeTrue();
        }
    }
    $page->assertNoJavaScriptErrors();
});
