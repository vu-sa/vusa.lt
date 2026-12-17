<?php

namespace App\Listeners;

use App\Actions\ResyncTaskAssigneesForCadence;
use App\Enums\ResponsibilityPurpose;
use App\Events\DutiableChanged;
use App\Models\Duty;
use App\Models\Institution;
use Illuminate\Support\Facades\DB;

class ResyncAgendaTasksForDutiable
{
    public function handle(DutiableChanged $event): void
    {
        if ($event->agendaTermWindows === []) {
            return;
        }

        DB::afterCommit(function () use ($event): void {
            $windows = collect($event->agendaTermWindows);
            $duties = Duty::query()->whereKey($windows->pluck('duty_id')->unique()->all())
                ->holdingPurpose(ResponsibilityPurpose::StudentRepresentation)
                ->with('institution')->get()->keyBy('id');

            $windows->groupBy(fn (array $window) => $duties->get($window['duty_id'])?->institution_id)
                ->each(function ($windows) use ($duties): void {
                    $institution = $duties->get($windows->first()['duty_id'])?->institution;
                    if ($institution instanceof Institution) {
                        ResyncTaskAssigneesForCadence::forRepresentativeTerms($institution, $windows->all());
                    }
                });
        });
    }
}
