<?php

use App\Models\LearningStep;
use App\Services\Learning\PersistDetectedLearningProgress;
use App\Services\Learning\SystemSteps\RecordedMeetingDetector;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** The activity log is the only evidence for this step, and it is now pruned after two years. */
    public function up(): void
    {
        $step = LearningStep::query()->where('is_system', true)->where('key', 'record_first_meeting')->first();

        if ($step === null) {
            return;
        }

        DB::table('users')->select('id')->chunkById(500, function (Collection $users) use ($step): void {
            app(PersistDetectedLearningProgress::class)->persistForStep(
                $step,
                app(RecordedMeetingDetector::class)->doneFor($users->pluck('id')),
            );
        });
    }

    public function down(): void {}
};
