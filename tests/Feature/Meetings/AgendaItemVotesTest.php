<?php

use App\Enums\AgendaItemType;
use App\Events\RecordUpdated;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\Tenant;
use App\Models\Vote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->admin = makeAdminUser($this->tenant);

    $meeting = Meeting::factory()->create();
    $meeting->institutions()->attach(Institution::factory()->for($this->tenant)->create());

    $this->agendaItem = AgendaItem::factory()->for($meeting)->create([
        'type' => AgendaItemType::Voting->value,
    ]);
});

function submitVotes(AgendaItem $item, array $votes)
{
    return asUser(test()->admin)->patch(route('agendaItems.update', $item), [
        'title' => $item->title,
        'type' => $item->type?->value,
        'votes' => $votes,
    ]);
}

test('the main vote can be removed, leaving the item with none', function (): void {
    Vote::factory()->for($this->agendaItem, 'agendaItem')->create(['is_main' => true, 'decision' => 'positive']);

    submitVotes($this->agendaItem, [])->assertSessionHasNoErrors();

    expect($this->agendaItem->fresh()->votes)->toBeEmpty();
});

test('removing the main vote leaves the others without one', function (): void {
    $main = Vote::factory()->for($this->agendaItem, 'agendaItem')->create(['is_main' => true, 'order' => 0]);
    $other = Vote::factory()->for($this->agendaItem, 'agendaItem')->create(['is_main' => false, 'order' => 1]);

    submitVotes($this->agendaItem, [
        ['id' => $other->id, 'is_main' => false, 'decision' => 'positive', 'order' => 0],
    ])->assertSessionHasNoErrors();

    $votes = $this->agendaItem->fresh()->votes;

    expect($votes)->toHaveCount(1)
        ->and($votes->first()->id)->toBe($other->id)
        ->and($votes->first()->is_main)->toBeFalse()
        ->and(Vote::find($main->id))->toBeNull();
});

test('a payload marking two main votes keeps only the first', function (): void {
    submitVotes($this->agendaItem, [
        ['is_main' => true, 'decision' => 'positive', 'order' => 0],
        ['is_main' => true, 'decision' => 'negative', 'order' => 1],
    ])->assertSessionHasNoErrors();

    $votes = $this->agendaItem->fresh()->votes;

    expect($votes->pluck('is_main')->all())->toBe([true, false]);
});

test('a save hands back the vote ids in payload order, so the editor stops recreating new votes', function (): void {
    $existing = Vote::factory()->for($this->agendaItem, 'agendaItem')->create(['order' => 0]);

    $response = submitVotes($this->agendaItem, [
        ['id' => $existing->id, 'decision' => 'positive', 'order' => 0],
        ['decision' => 'negative', 'order' => 1],
    ])->assertSessionHasNoErrors();

    $created = $this->agendaItem->votes()->whereKeyNot($existing->id)->sole();

    $response->assertSessionHas('data', ['voteIds' => [$existing->id, $created->id]]);
});

test('a save from an outdated tab keeps a vote and a text it never saw', function (): void {
    $seen = Vote::factory()->for($this->agendaItem, 'agendaItem')->create(['order' => 0]);
    $removed = Vote::factory()->for($this->agendaItem, 'agendaItem')->create(['order' => 1]);
    $newer = Vote::factory()->for($this->agendaItem, 'agendaItem')->create(['order' => 2]);
    $this->agendaItem->update(['description' => ['lt' => 'Kolegos aprašymas']]);

    asUser($this->admin)->patch(route('agendaItems.update', $this->agendaItem), [
        'votes' => [['id' => $seen->id, 'decision' => 'positive', 'order' => 0]],
        'known_vote_ids' => [$seen->id, $removed->id],
    ])->assertSessionHasNoErrors();

    $item = $this->agendaItem->fresh();

    expect($item->votes->modelKeys())->toEqualCanonicalizing([$seen->id, $newer->id])
        ->and($item->getTranslation('description', 'lt'))->toBe('Kolegos aprašymas')
        ->and($item->type)->toBe(AgendaItemType::Voting);
});

test('deleting an open item tells its readers instead of refreshing their page', function (): void {
    Event::fake([RecordUpdated::class]);

    asUser($this->admin)->delete(route('agendaItems.destroy', $this->agendaItem));

    Event::assertDispatched(RecordUpdated::class, fn (RecordUpdated $event): bool => $event->broadcastOn()->name === "private-records.agendaItem.{$this->agendaItem->id}"
        && $event->broadcastWith()['deleted']);
});

test('two people record one vote together, each sending only their own answer', function (): void {
    $vote = Vote::factory()->for($this->agendaItem, 'agendaItem')->create([
        'decision' => null, 'student_vote' => null, 'student_benefit' => null, 'title' => ['lt' => 'Pirmas', 'en' => 'First'],
    ]);
    $save = fn (array $changes) => asUser($this->admin)
        ->patch(route('agendaItems.update', $this->agendaItem), ['votes' => [['id' => $vote->id, ...$changes]], 'known_vote_ids' => [$vote->id]])
        ->assertSessionHasNoErrors();

    $save(['decision' => 'positive']);
    $save(['student_vote' => 'negative', 'title' => ['lt' => 'Naujas']]);

    expect($vote->fresh())->decision->toBe('positive')->student_vote->toBe('negative')
        ->and($vote->fresh()->getTranslations('title'))->toBe(['lt' => 'Naujas', 'en' => 'First']);
});

test('a first vote started twice is recorded as one, with both answers', function (): void {
    $start = fn (array $answers) => asUser($this->admin)
        ->patch(route('agendaItems.update', $this->agendaItem), ['votes' => [['is_main' => true, 'is_consensus' => false, 'title' => ['lt' => '', 'en' => ''], 'student_vote' => null, 'decision' => null, 'order' => 0, ...$answers]], 'known_vote_ids' => []])
        ->assertSessionHasNoErrors();

    $start(['decision' => 'positive']);
    $start(['student_vote' => 'negative'])
        ->assertSessionHas('data', ['voteIds' => [$this->agendaItem->votes()->sole()->id]]);

    expect($this->agendaItem->votes()->sole())->decision->toBe('positive')->student_vote->toBe('negative');
});

test('an editor that is already gone saves its answer without a redirect', function (): void {
    asUser($this->admin)->patchJson(route('agendaItems.update', $this->agendaItem), ['votes' => [['decision' => 'positive', 'order' => 0]], 'known_vote_ids' => []])
        ->assertNoContent();

    expect($this->agendaItem->votes()->sole()->decision)->toBe('positive');
});

test('an answer against a consensus a colleague just marked ends the consensus', function (): void {
    $vote = Vote::factory()->for($this->agendaItem, 'agendaItem')->create(['is_consensus' => true, 'decision' => 'positive', 'student_vote' => 'positive']);

    asUser($this->admin)->patch(route('agendaItems.update', $this->agendaItem), ['votes' => [['id' => $vote->id, 'student_vote' => 'negative']]])
        ->assertSessionHasNoErrors();

    expect($vote->fresh()->is_consensus)->toBeFalse();
});

test('a text saved in one language keeps the other', function (): void {
    $this->agendaItem->update(['title' => ['lt' => 'Stipendijos', 'en' => 'Old'], 'student_position' => ['lt' => 'Sena', 'en' => 'Colleague']]);

    asUser($this->admin)->patch(route('agendaItems.update', $this->agendaItem), ['title' => ['en' => 'Scholarships'], 'student_position' => ['lt' => 'Nauja']])
        ->assertSessionHasNoErrors();

    $item = $this->agendaItem->fresh();
    expect($item->getTranslations('title'))->toBe(['lt' => 'Stipendijos', 'en' => 'Scholarships'])
        ->and($item->getTranslations('student_position'))->toBe(['lt' => 'Nauja', 'en' => 'Colleague']);
});
