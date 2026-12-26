<?php

namespace App\Console\Commands;

use App\Actions\GetRepOutcomeMetrics;
use App\Models\RepMetricSnapshot;
use App\Services\InstitutionStatusSnapshotService;
use App\Services\RepMetricSnapshotService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

#[Description('Capture representative metrics and close institution status history')]
#[Signature('metrics:reps:snapshot
    {--date= : Capture a reference date (YYYY-MM-DD)}
    {--from= : Fill missing status and outcome snapshots from this date}
    {--repair-reconstructed : Replace reconstructed snapshots only}')]
class RepMetricSnapshotCommand extends Command
{
    public function handle(InstitutionStatusSnapshotService $statuses, RepMetricSnapshotService $outcomes): int
    {
        $input = array_filter(['date' => $this->option('date'), 'from' => $this->option('from')], fn ($value) => $value !== null);
        $validator = Validator::make($input, [
            'date' => ['sometimes', 'date_format:Y-m-d', 'before_or_equal:today'],
            'from' => ['sometimes', 'date_format:Y-m-d', 'before_or_equal:today', ...(isset($input['date']) ? ['before_or_equal:date'] : [])],
        ]);
        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }
        $day = CarbonImmutable::parse($input['date'] ?? today()->toDateString());
        $repair = (bool) $this->option('repair-reconstructed');
        $from = isset($input['from']) ? CarbonImmutable::parse($input['from']) : null;
        $dates = $this->outcomeDates($day, $from, isset($input['date']), $repair);
        $snapshot = $this->captureOutcomes($outcomes, $dates, $day, $repair);
        $this->info('Stored outcome metrics for '.$snapshot->taken_on->toDateString().'.');

        if (! isset($input['date']) || $from !== null) {
            $start = $from ?? CarbonImmutable::today()->subDays(180);
            $end = $day->min(CarbonImmutable::today()->subDay());
            $written = 0;
            if ($start->lte($end)) {
                $bar = $this->output->createProgressBar((int) $start->diffInDays($end) + 1);
                $written = $statuses->capture($start, $end, reconstructed: $from !== null, repair: $repair, progress: fn () => $bar->advance());
                $bar->finish();
                $this->newLine();
            }
            $this->info(sprintf('Wrote %d tenant-days; existing captured days were preserved.', $written));
        }

        return self::SUCCESS;
    }

    /** @return list<CarbonImmutable> */
    private function outcomeDates(CarbonImmutable $day, ?CarbonImmutable $from, bool $hasDate, bool $repair): array
    {
        $dates = [];
        $recoveryFrom = $from;

        if ($recoveryFrom === null && ! $hasDate) {
            $latest = RepMetricSnapshot::query()->where('scope_key', 'global')->where('definition_version', RepMetricSnapshotService::VERSION)->max('taken_on');
            $recoveryFrom = $latest ? CarbonImmutable::parse($latest)->addDay() : $day;

            if ($repair) {
                $reconstructedDays = RepMetricSnapshot::query()
                    ->where('definition_version', RepMetricSnapshotService::VERSION)
                    ->where('window_days', GetRepOutcomeMetrics::SNAPSHOT_WINDOW_DAYS)
                    ->where('is_reconstructed', true)
                    ->whereDate('taken_on', '<', $day->toDateString())
                    ->toBase()
                    ->distinct()
                    ->orderBy('taken_on')
                    ->pluck('taken_on');

                foreach ($reconstructedDays as $takenOn) {
                    $date = CarbonImmutable::parse((string) $takenOn)->startOfDay();
                    $dates[$date->toDateString()] = $date;
                }
            }
        }

        if ($recoveryFrom !== null && $recoveryFrom->lte($day)) {
            for ($cursor = $recoveryFrom; $cursor->lte($day); $cursor = $cursor->addDay()) {
                $dates[$cursor->toDateString()] = $cursor;
            }
        }

        $dates[$day->toDateString()] = $day;
        ksort($dates);

        return array_values($dates);
    }

    /** @param  list<CarbonImmutable>  $dates */
    private function captureOutcomes(RepMetricSnapshotService $outcomes, array $dates, CarbonImmutable $day, bool $repair): RepMetricSnapshot
    {
        $snapshot = null;
        $showBar = count($dates) > 1 || ($dates !== [] && ! $dates[0]->equalTo($day));
        $bar = $showBar ? $this->output->createProgressBar(count($dates)) : null;

        foreach ($dates as $cursor) {
            $captured = $outcomes->capture($cursor, $repair);
            if ($cursor->equalTo($day)) {
                $snapshot = $captured;
            }
            $bar?->advance();
        }

        if ($bar !== null) {
            $bar->finish();
            $this->newLine();
        }

        return $snapshot ?? $outcomes->capture($day, $repair);
    }
}
