<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\AdminController;
use App\Http\Requests\StoreVoteRequest;
use App\Http\Requests\UpdateVoteRequest;
use App\Models\Pivots\AgendaItem;
use App\Models\Vote;
use App\Services\Typesense\MeetingSearchLock;
use App\Tasks\Subscribers\MeetingTaskSubscriber;
use Closure;
use Illuminate\Support\Facades\DB;

class VoteController extends AdminController
{
    /**
     * Store a newly created vote.
     */
    public function store(StoreVoteRequest $request)
    {
        $data = $request->validated();
        $agendaItem = AgendaItem::findOrFail($data['agenda_item_id']);

        $this->authorize('update', $agendaItem);

        $this->writeVotes($agendaItem, function () use ($data, $agendaItem): void {
            $vote = $agendaItem->votes()->create([...$data, 'is_main' => (bool) ($data['is_main'] ?? false)]);
            if ($vote->is_main) {
                $this->unsetOtherMainVotes($agendaItem, $vote);
            }
        });

        return back()->with('success', $this->entityMessage('created', 'vote'));
    }

    /**
     * Update the specified vote.
     */
    public function update(UpdateVoteRequest $request, Vote $vote)
    {
        $agendaItem = $vote->agendaItem;

        $this->authorize('update', $agendaItem);

        $data = $request->validated();
        $this->writeVotes($agendaItem, function () use ($data, $vote, $agendaItem): void {
            $vote->refresh()->update($data);
            if ($data['is_main'] ?? false) {
                $this->unsetOtherMainVotes($agendaItem, $vote);
            }
        });

        return back()->with('success', $this->entityMessage('updated', 'vote'));
    }

    /**
     * Remove the specified vote.
     */
    public function destroy(Vote $vote)
    {
        $agendaItem = $vote->agendaItem;

        $this->authorize('update', $agendaItem);

        $vote->delete();

        return back()->with('success', $this->entityMessage('deleted', 'vote'));
    }

    /**
     * Set a vote as the main vote for an agenda item.
     */
    public function setMain(Vote $vote)
    {
        $agendaItem = $vote->agendaItem;

        $this->authorize('update', $agendaItem);

        $this->writeVotes($agendaItem, function () use ($vote, $agendaItem): void {
            $this->unsetOtherMainVotes($agendaItem, $vote);
            $vote->refresh()->update(['is_main' => true]);
        });

        return back()->with('success', __('messages.vote.main_changed'));
    }

    private function unsetOtherMainVotes(AgendaItem $agendaItem, Vote $vote): void
    {
        $agendaItem->votes()->whereKeyNot($vote->id)->where('is_main', true)->get()->each(
            fn (Vote $other) => $other->update(['is_main' => false]),
        );
    }

    private function writeVotes(AgendaItem $agendaItem, Closure $write): void
    {
        app(MeetingSearchLock::class)->run($agendaItem->meeting_id, fn () => DB::transaction(function () use ($agendaItem, $write): void {
            AgendaItem::withoutTouching(function () use ($agendaItem, $write): void {
                $write();
                $agendaItem->refresh()->touch();
            });
            app(MeetingTaskSubscriber::class)->refreshAgendaProgress($agendaItem->meeting);
        }));
    }
}
