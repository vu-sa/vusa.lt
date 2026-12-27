<?php

use App\Enums\AgendaItemType;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\Vote;
use App\Services\MeetingCompletionService;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->service = new MeetingCompletionService;
});

describe('MeetingCompletionService', function (): void {
    describe('calculate', function (): void {
        test('returns no_items when meeting has no agenda items', function (): void {
            $meeting = Meeting::factory()->create();

            expect($this->service->calculate($meeting))->toBe('no_items');
        });

        test('returns incomplete when agenda item has no votes', function (): void {
            $meeting = Meeting::factory()->create();
            AgendaItem::factory()->voting()->create(['meeting_id' => $meeting->id]);

            expect($this->service->calculate($meeting))->toBe('incomplete')
                ->and($this->service->missingActions($meeting)[0]['type'])->toBe('agenda_item_vote_missing');
        });

        test('returns complete when all voting items have complete main votes', function (): void {
            $meeting = Meeting::factory()->create();
            $item = AgendaItem::factory()->create(['meeting_id' => $meeting->id, 'type' => AgendaItemType::Voting]);
            Vote::factory()->create([
                'agenda_item_id' => $item->id,
                'is_main' => true,
                'student_vote' => 'positive',
                'decision' => 'positive',
                'student_benefit' => 'yes',
            ]);

            expect($this->service->calculate($meeting))->toBe('complete');
        });

        test('returns incomplete when main vote is missing fields', function (): void {
            $meeting = Meeting::factory()->create();
            $item = AgendaItem::factory()->voting()->create(['meeting_id' => $meeting->id]);
            Vote::factory()->create([
                'agenda_item_id' => $item->id,
                'is_main' => true,
                'student_vote' => 'positive',
                'decision' => null,
                'student_benefit' => null,
            ]);

            expect($this->service->calculate($meeting))->toBe('incomplete')
                ->and($this->service->missingActions($meeting)[0])->toMatchArray([
                    'type' => 'agenda_item_vote_missing',
                    'missing_fields' => ['decision'],
                ]);
        });

        test('a vote without a student benefit is complete', function (): void {
            $meeting = Meeting::factory()->create();
            $item = AgendaItem::factory()->voting()->create(['meeting_id' => $meeting->id]);
            Vote::factory()->create([
                'agenda_item_id' => $item->id,
                'is_main' => true,
                'student_vote' => 'negative',
                'decision' => 'positive',
                'student_benefit' => null,
            ]);

            expect($this->service->calculate($meeting))->toBe('complete')
                ->and($this->service->missingActions($meeting))->toBe([]);
        });

        test('an item without a type stays incomplete even with a complete vote', function (): void {
            $meeting = Meeting::factory()->create();
            $item = AgendaItem::factory()->create(['meeting_id' => $meeting->id]);
            Vote::factory()->create([
                'agenda_item_id' => $item->id,
                'is_main' => true,
                'student_vote' => 'positive',
                'decision' => 'positive',
                'student_benefit' => 'positive',
            ]);

            expect($this->service->calculate($meeting))->toBe('incomplete');
        });

        test('without a main vote, every vote has to be complete', function (): void {
            $meeting = Meeting::factory()->create();
            $item = AgendaItem::factory()->create(['meeting_id' => $meeting->id, 'type' => AgendaItemType::Voting]);
            $complete = ['is_main' => false, 'student_vote' => 'positive', 'decision' => 'positive', 'student_benefit' => 'positive'];
            Vote::factory()->create(['agenda_item_id' => $item->id, ...$complete]);
            $partial = Vote::factory()->create(['agenda_item_id' => $item->id, ...$complete, 'student_vote' => null]);

            expect($this->service->calculate($meeting))->toBe('incomplete');

            $partial->update(['student_vote' => 'negative']);

            expect($this->service->calculate($meeting->fresh()))->toBe('complete');
        });

        test('a complete main vote decides the item whatever the other votes hold', function (): void {
            $meeting = Meeting::factory()->create();
            $item = AgendaItem::factory()->create(['meeting_id' => $meeting->id, 'type' => AgendaItemType::Voting]);
            Vote::factory()->create(['agenda_item_id' => $item->id, 'is_main' => true, 'student_vote' => 'positive', 'decision' => 'positive', 'student_benefit' => 'positive']);
            Vote::factory()->create(['agenda_item_id' => $item->id, 'is_main' => false, 'decision' => null]);

            expect($this->service->calculate($meeting))->toBe('complete');
        });

        test('ignores informational items for completion', function (): void {
            $meeting = Meeting::factory()->create();
            AgendaItem::factory()->create([
                'meeting_id' => $meeting->id,
                'type' => AgendaItemType::Informational,
            ]);

            expect($this->service->calculate($meeting))->toBe('complete');
        });

        test('returns incomplete when mix of complete and incomplete items', function (): void {
            $meeting = Meeting::factory()->create();

            $completeItem = AgendaItem::factory()->create([
                'meeting_id' => $meeting->id,
                'type' => AgendaItemType::Voting,
            ]);
            Vote::factory()->create([
                'agenda_item_id' => $completeItem->id,
                'is_main' => true,
                'student_vote' => 'positive',
                'decision' => 'positive',
                'student_benefit' => 'yes',
            ]);

            $incompleteItem = AgendaItem::factory()->create([
                'meeting_id' => $meeting->id,
                'type' => AgendaItemType::Voting,
            ]);
            Vote::factory()->create([
                'agenda_item_id' => $incompleteItem->id,
                'is_main' => true,
                'student_vote' => null,
                'decision' => null,
                'student_benefit' => null,
            ]);

            expect($this->service->calculate($meeting))->toBe('incomplete');
        });
    });

    describe('missingActions', function (): void {
        test('asks for an agenda when the meeting has no items', function (): void {
            $meeting = Meeting::factory()->create();

            expect($this->service->missingActions($meeting))->toBe([
                ['type' => 'agenda_missing'],
            ]);
        });

        test('asks for the type before vote fields', function (): void {
            $meeting = Meeting::factory()->create();
            $item = AgendaItem::factory()->create([
                'meeting_id' => $meeting->id,
                'type' => null,
                'order' => 4,
            ]);

            expect($this->service->missingActions($meeting))->toBe([
                [
                    'type' => 'agenda_item_type_missing',
                    'agenda_item_id' => $item->id,
                    'title' => $item->title,
                    'position' => 1,
                ],
            ]);
        });

        test('reports only the required missing vote fields', function (): void {
            $meeting = Meeting::factory()->create();
            $item = AgendaItem::factory()->create([
                'meeting_id' => $meeting->id,
                'type' => AgendaItemType::Voting,
            ]);
            Vote::factory()->create([
                'agenda_item_id' => $item->id,
                'is_main' => true,
                'decision' => 'positive',
                'student_vote' => null,
                'student_benefit' => null,
            ]);

            expect($this->service->missingActions($meeting)[0]['missing_fields'])
                ->toBe(['student_vote']);
        });

        test('does not ask for votes on vote-free items', function (): void {
            $meeting = Meeting::factory()->create();
            AgendaItem::factory()->create([
                'meeting_id' => $meeting->id,
                'type' => AgendaItemType::Deferred,
            ]);

            expect($this->service->missingActions($meeting))->toBe([]);
        });
    });
});
