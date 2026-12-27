<?php

use App\Models\Calendar;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\News;
use App\Models\Pivots\Dutiable;
use App\Models\PublicInstitution;
use App\Models\PublicNews;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Str;
use Typesense\Client;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    usesTypesense();
});

function publicSyncSearchHitIds(string $query): array
{
    return collect(PublicNews::search($query)->raw()['hits'] ?? [])
        ->pluck('document.id')
        ->map(fn ($id) => (string) $id)
        ->all();
}

test('flipping draft on removes a news article from the public index but keeps it in the admin one', function (): void {
    $query = 'Draft Flip News '.Str::uuid()->toString();

    $news = News::factory()->create([
        'title' => $query,
        'draft' => false,
        'publish_time' => now()->subHour(),
    ]);

    expect(publicSyncSearchHitIds($query))->toContain((string) $news->id);

    $news->update(['draft' => true]);

    expect(publicSyncSearchHitIds($query))->not->toContain((string) $news->id)
        // The admin index is untouched — a draft is still findable there.
        ->and($news->fresh()->shouldBeSearchable())->toBeTrue();
});

test('search:sync-public indexes a news article once its scheduled publish_time has passed', function (): void {
    $query = 'Scheduled News '.Str::uuid()->toString();

    $news = News::factory()->create([
        'title' => $query,
        'draft' => false,
        'publish_time' => now()->addMinutes(5),
    ]);

    // Not yet due: the model hooks already ran on create, and shouldBeSearchable() was false.
    expect(publicSyncSearchHitIds($query))->not->toContain((string) $news->id);

    $this->travelTo(now()->addMinutes(10));

    $this->artisan('search:sync-public')->assertExitCode(0);

    expect(publicSyncSearchHitIds($query))->toContain((string) $news->id);
});

test('search:sync-public removes a news article whose publish_time was pushed into the future by a mass update', function (): void {
    $query = 'Mass Updated News '.Str::uuid()->toString();

    $news = News::factory()->create([
        'title' => $query,
        'draft' => false,
        'publish_time' => now()->subHour(),
    ]);

    expect(publicSyncSearchHitIds($query))->toContain((string) $news->id);

    // A mass update fires no model events, so the News::saved() hook never runs —
    // this is exactly the gap search:sync-public exists to close.
    News::query()->where('id', $news->id)->update(['publish_time' => now()->addDay()]);

    $this->artisan('search:sync-public')->assertExitCode(0);

    expect(publicSyncSearchHitIds($query))->not->toContain((string) $news->id);
});

test('search:sync-public updates public institution when an assignment starts or expires', function (): void {
    $institution = Institution::factory()->create(['is_active' => true]);
    $duty = Duty::factory()->for($institution)->create();
    $user = User::factory()->create(['name' => 'Expiring Member']);
    $assignment = Dutiable::factory()->forDuty($duty)->forUser($user)->create([
        'start_date' => now()->subMonth(),
        'end_date' => now()->addDay()->toDateString(),
    ]);

    PublicInstitution::findOrFail($institution->id)->searchable();

    $client = new Client(config('scout.typesense.client-settings'));
    $doc = $client->collections[(new PublicInstitution)->searchableAs()]->documents[(string) $institution->id]->retrieve();
    expect($doc['current_user_names'])->toContain('Expiring Member');

    // Simulate midnight passing to 2 days later without any model events firing:
    $this->travelTo(now()->addDays(2));

    $this->artisan('search:sync-public')->assertExitCode(0);

    $updatedDoc = $client->collections[(new PublicInstitution)->searchableAs()]->documents[(string) $institution->id]->retrieve();
    expect($updatedDoc['current_user_names'])->not->toContain('Expiring Member')
        ->and($updatedDoc['contacts'])->toBeEmpty();
});

test('rebuilding the news index respects rescheduling and drafts', function (): void {
    $this->freezeTime();
    $article = News::factory()->create(['publish_time' => now()->subHour()]);
    $draft = News::factory()->create(['draft' => true, 'publish_time' => now()->subHour()]);

    expect(publicSyncSearchHitIds($article->title))->toContain((string) $article->id);

    $article->update(['publish_time' => now()->addHour()]);
    PublicNews::makeAllSearchable();

    expect(publicSyncSearchHitIds($article->title))->not->toContain((string) $article->id)
        ->and(publicSyncSearchHitIds($draft->title))->not->toContain((string) $draft->id);
});

test('the public sweep removes a draft calendar event and a delayed upsert cannot restore it', function (): void {
    $calendar = Calendar::factory()->for(Tenant::main())->create(['is_draft' => false]);
    $hits = fn () => Calendar::search('*')->where('id', (string) $calendar->id)->raw()['found'];
    expect($hits())->toBe(1);

    Calendar::query()->whereKey($calendar->id)->update(['is_draft' => true]);
    $this->artisan('search:sync-public')->assertSuccessful();
    expect($hits())->toBe(0);

    $calendar->fresh()->searchableSync();
    expect($hits())->toBe(0);
});

test('the full public reconcile recovers a publication missed during a scheduler outage', function (): void {
    $this->freezeTime();
    $news = News::factory()->for(Tenant::main())->create([
        'title' => 'Scheduled Publication '.Str::uuid()->toString(),
        'draft' => false,
        'publish_time' => now()->addHour(),
    ]);

    $this->travel(3)->days();
    $this->artisan('search:sync-public')->assertSuccessful();
    expect(publicSyncSearchHitIds($news->title))->not->toContain((string) $news->id);

    $this->artisan('search:sync-public --full')->assertSuccessful();
    expect(publicSyncSearchHitIds($news->title))->toContain((string) $news->id);
});

test('a running calendar event counts as upcoming and a finished one as past', function (): void {
    $today = now('Europe/Vilnius')->startOfDay();
    $event = fn (?Carbon $end) => Calendar::factory()->for(Tenant::main())
        ->create(['is_draft' => false, 'date' => $today->copy()->subDay()->addHours(10), 'end_date' => $end]);
    $running = $event($today->copy()->addDay()->addHours(10));
    $finished = $event(null);
    $found = fn (string $filter) => collect(Calendar::search('*')->options(['filter_by' => $filter])->raw()['hits'])->pluck('document.id')->all();

    expect($found("ends_at:>={$today->timestamp}"))->toBe([(string) $running->id])
        ->and($found("ends_at:<{$today->timestamp}"))->toBe([(string) $finished->id]);
});

test('one article that cannot be reconciled does not stop the sweep', function (): void {
    Exceptions::fake();
    [$broken, $later] = News::factory()->count(2)->for(Tenant::main())->create(['draft' => false, 'publish_time' => now()->subHour()])
        ->sortBy('id')->values()->all();
    News::query()->whereKey($later->id)->update(['draft' => true]);
    PublicNews::retrieved(function (PublicNews $news) use ($broken): void {
        if ($news->id === $broken->id && collect(debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS))->contains(fn (array $frame): bool => $frame['function'] === 'syncPublicSearchIndex')) {
            throw new RuntimeException('Broken article');
        }
    });

    $this->artisan('search:sync-public')->assertFailed();

    Exceptions::assertReported(RuntimeException::class);
    expect(publicSyncSearchHitIds($later->title))->not->toContain((string) $later->id);
});
