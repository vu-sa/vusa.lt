<?php

namespace App\Services;

use App\Enums\AgendaItemType;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\Vote;
use App\Tasks\Handlers\AgendaCompletionTaskHandler;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

class MeetingCompletionService
{
    /** @param EloquentCollection<int, Meeting> $meetings
     * @return EloquentCollection<int, Meeting>
     */
    public function incompleteInPeriod(EloquentCollection $meetings, CarbonInterface $start, CarbonInterface $end): EloquentCollection
    {
        $meetings = $meetings->filter(fn (Meeting $meeting) => $meeting->start_time->toDateString() >= $start->toDateString()
            && $meeting->start_time->toDateString() <= $end->toDateString());
        $meetings->loadMissing(['agendaItems.votes', 'institutions.types']);

        return $meetings->reject(fn (Meeting $meeting) => $this->calculate($meeting) === 'complete');
    }

    /** @return list<array{type: 'agenda_missing'}|array{type: 'agenda_item_type_missing', agenda_item_id: string, title: string, position: int}|array{type: 'agenda_item_details_missing', agenda_item_id: string, title: string, position: int}|array{type: 'agenda_item_confirmation_missing', agenda_item_id: string, title: string, position: int}|array{type: 'agenda_item_vote_missing', agenda_item_id: string, title: string, position: int, missing_fields: list<'decision'|'student_vote'|'student_benefit'>}> */
    public function missingActions(Meeting $meeting): array
    {
        $meeting->loadMissing('agendaItems.votes');

        if ($meeting->agendaItems->isEmpty()) {
            return [['type' => 'agenda_missing']];
        }

        $requiresStudentPerspective = $meeting->requiresStudentPerspective();

        $actions = [];

        foreach ($meeting->agendaItems->sortBy('order')->values() as $index => $item) {
            $base = [
                'agenda_item_id' => (string) $item->getKey(),
                'title' => (string) $item->title,
                'position' => $index + 1,
            ];

            $type = $item->getAttribute('type');

            if ($type === null) {
                $actions[] = ['type' => 'agenda_item_type_missing', ...$base];

                continue;
            }

            // Asked before the vote: the person a templated item is about is what the vote is on.
            if ($item->template !== null && ! $item->template->definition()->isFilled($item->template_data ?? [])) {
                $actions[] = ['type' => 'agenda_item_details_missing', ...$base];

                continue;
            }

            if ($this->itemIsFilled($item, $requiresStudentPerspective)) {
                if ($this->itemNeedsConfirmation($item)) {
                    $actions[] = ['type' => 'agenda_item_confirmation_missing', ...$base];
                }

                continue;
            }

            $outcomeVotes = $item->outcomeVotes();
            $requiredFields = $requiresStudentPerspective
                ? ['decision', 'student_vote', 'student_benefit']
                : ['decision'];
            $missingFields = collect($requiredFields)
                ->filter(fn (string $field): bool => $outcomeVotes->isEmpty() || $outcomeVotes->contains(fn (Vote $vote): bool => empty($vote->{$field})))
                ->values()
                ->all();

            if ($missingFields === []) {
                continue;
            }

            $actions[] = [
                'type' => 'agenda_item_vote_missing',
                ...$base,
                'missing_fields' => $missingFields,
            ];
        }

        return $actions;
    }

    /**
     * Calculate the completion status of a meeting based on its agenda items and votes.
     *
     * @return 'complete'|'incomplete'|'no_items'
     */
    public function calculate(Meeting $meeting): string
    {
        $meeting->loadMissing('agendaItems.votes');

        $agendaItems = $meeting->agendaItems;

        if ($agendaItems->isEmpty()) {
            return 'no_items';
        }

        $requiresStudentPerspective = $meeting->requiresStudentPerspective();

        $allComplete = $agendaItems->every(
            fn (AgendaItem $item): bool => $this->itemIsComplete($item, $requiresStudentPerspective)
        );

        return $allComplete ? 'complete' : 'incomplete';
    }

    public function itemIsComplete(AgendaItem $item, bool $requiresStudentPerspective): bool
    {
        return ! $this->itemNeedsConfirmation($item) && $this->itemIsFilled($item, $requiresStudentPerspective);
    }

    public function itemAwaitsConfirmation(AgendaItem $item, bool $requiresStudentPerspective): bool
    {
        return $this->itemNeedsConfirmation($item) && $this->itemIsFilled($item, $requiresStudentPerspective);
    }

    private function itemNeedsConfirmation(AgendaItem $item): bool
    {
        return $item->template?->definition()->requiresConfirmation() === true && $item->confirmed_at === null;
    }

    public function itemIsFilled(AgendaItem $item, bool $requiresStudentPerspective): bool
    {
        $type = $item->getAttribute('type');

        if (! $type instanceof AgendaItemType) {
            return false;
        }

        if ($item->template !== null && ! $item->template->definition()->isFilled($item->template_data ?? [])) {
            return false;
        }

        if (! $type->requiresVote()) {
            return true;
        }

        $outcomeVotes = $item->outcomeVotes();

        return $outcomeVotes->isNotEmpty()
            && $outcomeVotes->every(fn (Vote $vote): bool => $this->voteIsComplete($vote, $requiresStudentPerspective));
    }

    /**
     * A VU SA body's vote is complete once it has an outcome: there is no separate student
     * position to record when the representatives *are* the organisation.
     *
     * Public so the agenda completion task counts progress by the same rule the meeting's
     * own completion status uses ({@see AgendaCompletionTaskHandler}).
     */
    public function voteIsComplete(Vote $vote, bool $requiresStudentPerspective): bool
    {
        if (empty($vote->decision)) {
            return false;
        }

        return ! $requiresStudentPerspective
            || (! empty($vote->student_vote) && ! empty($vote->student_benefit));
    }

    /**
     * Which institutions' meetings ask for the student-perspective vote fields.
     *
     * Kept here rather than on the model so the rule ("one external body is enough") lives in
     * one place — a joint VU/VU SA meeting still records how the students voted.
     *
     * @param  Collection<int, Institution>|EloquentCollection<int, Institution>  $institutions
     */
    public function institutionsRequireStudentPerspective($institutions): bool
    {
        if ($institutions->isEmpty()) {
            return true;
        }

        return $institutions->contains(fn (Institution $institution) => $institution->governance_scope->isExternal());
    }
}
