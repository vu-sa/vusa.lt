<?php

use App\Actions\Duties\SplitDutyHistory;
use App\Actions\Duties\SuggestDutyHistorySplit;
use App\Models\Comment;
use App\Models\Duty;
use App\Models\DutyName;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\Pivots\Dutiable;
use App\Models\StudyProgram;
use App\Models\Tenant;
use App\Models\User;
use App\Services\MeetingRepresentativeResolver;
use App\Support\MorphMap;
use Carbon\CarbonImmutable;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->admin = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->tenant);
    $this->previous = Institution::factory()->for($this->tenant)->create();
    $this->joint = Institution::factory()->for($this->tenant)->create();
    $this->duty = Duty::factory()->for($this->joint)->create(['name' => ['lt' => 'Atstovas', 'en' => 'Representative']]);
});

function splitTerm(Duty $duty, string $start, ?string $end = null, array $attributes = []): Dutiable
{
    return Dutiable::factory()->create([
        'duty_id' => $duty->id,
        'dutiable_id' => User::factory()->create()->id,
        'dutiable_type' => MorphMap::alias(User::class),
        'start_date' => $start,
        'end_date' => $end,
        ...$attributes,
    ]);
}

function splitHistory(Duty $duty, Institution $previous, string $date = '2024-11-05'): Duty
{
    return app(SplitDutyHistory::class)->execute($duty->fresh(), $previous, CarbonImmutable::parse($date), User::factory()->create());
}

function movePayload(Duty $duty, Institution $to, array $overrides = []): array
{
    return [
        'name' => $duty->getTranslations('name'),
        'institution_id' => $to->id,
        'contacts_grouping' => 'none',
        ...$overrides,
    ];
}

test('ended terms move, spanning terms divide and later terms stay', function (): void {
    $ended = splitTerm($this->duty, '2022-06-01', '2023-07-03');
    $spanning = splitTerm($this->duty, '2024-07-20', null, ['additional_email' => 'atstovas@example.com']);
    $later = splitTerm($this->duty, '2025-07-01', '2026-07-01');
    $program = StudyProgram::factory()->create();
    $spanning->setStudyPrograms([$program->id]);

    $historic = splitHistory($this->duty, $this->previous);
    $past = $historic->dutiables()->where('dutiable_id', $spanning->dutiable_id)->sole();

    expect($ended->fresh()->duty_id)->toBe($historic->id)
        ->and($spanning->fresh())->duty_id->toBe($this->duty->id)
        ->and($spanning->fresh()->start_date->toDateString())->toBe('2024-11-05')
        ->and($spanning->fresh()->end_date)->toBeNull()
        ->and($past->start_date->toDateString())->toBe('2024-07-20')
        ->and($past->end_date->toDateString())->toBe('2024-11-04')
        ->and($past->additional_email)->toBe('atstovas@example.com')
        ->and($past->studyPrograms->modelKeys())->toBe([$program->id])
        ->and($later->fresh()->duty_id)->toBe($this->duty->id)
        ->and($historic->fresh()->institution_id)->toBe($this->previous->id)
        ->and($historic->fresh()->archived_at)->not->toBeNull()
        ->and($this->duty->predecessors()->sole()->id)->toBe($historic->id);
});

test('comments follow the term they were written in', function (): void {
    $term = splitTerm($this->duty, '2024-07-20');
    $write = fn (string $at) => Comment::factory()->create([
        'commentable_type' => MorphMap::alias(Institution::class), 'commentable_id' => $this->joint->id,
        'author_dutiable_id' => $term->id, 'created_at' => $at,
    ]);
    $before = $write('2024-10-01 12:00');
    $after = $write('2024-12-01 12:00');

    $historic = splitHistory($this->duty, $this->previous);

    expect($before->fresh()->author_dutiable_id)->toBe($historic->dutiables()->sole()->id)
        ->and($after->fresh()->author_dutiable_id)->toBe($term->id);
});

test('the historic duty takes the name used then and the earlier names and links', function (): void {
    splitTerm($this->duty, '2019-07-01', '2020-07-01');
    DutyName::factory()->for($this->duty)->create(['name' => ['lt' => 'Pirmas'], 'used_until' => '2021-06-30']);
    DutyName::factory()->for($this->duty)->create(['name' => ['lt' => 'Antras'], 'used_until' => '2024-11-04']);
    $older = Duty::factory()->for($this->previous)->create();
    $this->duty->predecessors()->attach($older, ['effective_on' => '2019-07-01']);

    $historic = splitHistory($this->duty, $this->previous);

    expect($historic->getTranslation('name', 'lt'))->toBe('Antras')
        ->and($historic->formerNames()->sole()->getTranslation('name', 'lt'))->toBe('Pirmas')
        ->and($this->duty->formerNames()->count())->toBe(0)
        ->and($historic->predecessors()->sole()->id)->toBe($older->id)
        ->and($this->duty->predecessors()->sole()->id)->toBe($historic->id);
});

test('an old meeting keeps its representatives after a reorganisation', function (): void {
    $duty = Duty::factory()->for($this->previous)->create();
    $duty->assignRole(ResponsibilitySeeder::REPRESENTATION);
    $former = splitTerm($duty, '2022-06-01', '2023-07-03');
    $spanning = splitTerm($duty, '2022-06-01');
    $meeting = Meeting::factory()->hasAttached($this->previous, [], 'institutions')->create(['start_time' => '2023-03-01 12:00']);
    $representatives = fn (): array => app(MeetingRepresentativeResolver::class)->resolve($meeting->fresh())->modelKeys();
    $before = $representatives();

    asUser($this->admin)->patch(route('duties.update', $duty), movePayload($duty, $this->joint, [
        'history' => 'split', 'effective_on' => '2024-11-05',
    ]))->assertSessionHasNoErrors();

    expect($before)->toEqualCanonicalizing([$former->dutiable_id, $spanning->dutiable_id])
        ->and($representatives())->toEqualCanonicalizing($before)
        ->and($duty->fresh()->institution_id)->toBe($this->joint->id)
        ->and($duty->fresh()->roles->pluck('id'))->toEqual($duty->predecessors()->sole()->roles->pluck('id'));
});

test('moving a duty with past terms asks why', function (): void {
    $duty = Duty::factory()->for($this->previous)->create();
    $term = splitTerm($duty, '2022-06-01', '2023-07-03');

    asUser($this->admin)->patch(route('duties.update', $duty), movePayload($duty, $this->joint))->assertSessionHasErrors('history');
    asUser($this->admin)->patch(route('duties.update', $duty), movePayload($duty, $this->joint, ['history' => 'split']))->assertSessionHasErrors('effective_on');
    expect($duty->fresh()->institution_id)->toBe($this->previous->id);

    asUser($this->admin)->patch(route('duties.update', $duty), movePayload($duty, $this->joint, ['history' => 'move']))->assertSessionHasNoErrors();
    expect($duty->fresh()->institution_id)->toBe($this->joint->id)
        ->and($term->fresh()->duty_id)->toBe($duty->id)
        ->and($duty->predecessors()->exists())->toBeFalse();
});

test('a split that cannot be done is refused with a reason', function (Closure $arrange, string $date, string $field): void {
    $previous = $arrange->call($this) ?? $this->previous;

    expect(fn () => splitHistory($this->duty, $previous, $date))
        ->toThrow(fn (ValidationException $e) => expect($e->errors())->toHaveKey($field))
        ->and($this->duty->predecessors()->exists())->toBeFalse();
})->with([
    'nothing before the date' => [function (): void {
        splitTerm($this->duty, '2025-01-01');
    }, '2024-11-05', 'effective_on'],
    'a future date' => [function (): void {
        splitTerm($this->duty, '2022-01-01');
    }, '2099-01-01', 'effective_on'],
    'an ex officio term across the date' => [function (): void {
        $source = splitTerm(Duty::factory()->for($this->joint)->create(), '2022-01-01');
        splitTerm($this->duty, '2022-01-01', null, ['via_dutiable_id' => $source->id, 'dutiable_id' => $source->dutiable_id]);
    }, '2024-11-05', 'effective_on'],
    'the same institution' => [function (): Institution {
        splitTerm($this->duty, '2022-01-01');

        return $this->joint;
    }, '2024-11-05', 'previous_institution_id'],
    'an archived institution' => [function (): Institution {
        splitTerm($this->duty, '2022-01-01');
        $this->previous->forceFill(['archived_at' => now()])->save();

        return $this->previous;
    }, '2024-11-05', 'previous_institution_id'],
    'a trashed institution' => [function (): Institution {
        splitTerm($this->duty, '2022-01-01');
        $this->previous->delete();

        return $this->previous;
    }, '2024-11-05', 'previous_institution_id'],
]);

test('the duty page separates history after a move', function (): void {
    splitTerm($this->duty, '2022-06-01', '2023-07-03');
    $payload = ['previous_institution_id' => $this->previous->id, 'effective_on' => '2024-11-05'];

    asUser(User::factory()->create())->post(route('duties.splitHistory', $this->duty), $payload)->assertForbidden();
    asUser($this->admin)->post(route('duties.splitHistory', $this->duty), $payload)->assertSessionHasNoErrors();

    expect($this->previous->duties()->sole()->dutiables()->count())->toBe(1);
});

test('history cannot be sent to an institution the actor may not edit', function (): void {
    splitTerm($this->duty, '2022-06-01', '2023-07-03');
    $foreign = Institution::factory()->for(Tenant::query()->whereKeyNot($this->tenant->id)->firstOrFail())->create();

    asUser($this->admin)->post(route('duties.splitHistory', $this->duty), [
        'previous_institution_id' => $foreign->id, 'effective_on' => '2024-11-05',
    ])->assertSessionHasErrors('previous_institution_id');

    expect($foreign->duties()->exists())->toBeFalse();
});

test('the duty page suggests the logged move until its history is separated', function (): void {
    $duty = Duty::factory()->for($this->previous)->create();
    splitTerm($duty, '2022-06-01', '2023-07-03');
    $suggestion = fn (): ?array => SuggestDutyHistorySplit::execute($duty->fresh(), $this->admin);
    expect($suggestion())->toBeNull();

    $duty->update(['institution_id' => $this->joint->id]);
    expect($suggestion())->toMatchArray(['date' => today()->toDateString()])
        ->and($suggestion()['institution']['id'])->toBe($this->previous->id)
        ->and(SuggestDutyHistorySplit::execute($duty->fresh(), User::factory()->create()))->toBeNull();

    splitHistory($duty, $this->previous);
    expect($suggestion())->toBeNull();
});

test('unarchiving a succeeded duty asks first and then works', function (): void {
    $historic = Duty::factory()->for($this->previous)->create(['archived_at' => now()]);
    $this->duty->predecessors()->attach($historic, ['effective_on' => '2024-11-05']);

    asUser($this->admin)->patch(route('duties.unarchive', $historic))->assertSessionHasErrors('successor');
    expect($historic->fresh()->archived_at)->not->toBeNull()
        ->and(session('errors')->first('successor'))->toContain('2024-11-05', 'Atstovas');

    asUser($this->admin)->patch(route('duties.unarchive', $historic), ['acknowledge_successor' => true])->assertSessionHasNoErrors();
    expect($historic->fresh()->archived_at)->toBeNull();
});
