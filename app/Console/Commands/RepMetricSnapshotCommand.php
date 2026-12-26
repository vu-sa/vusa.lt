<?php

namespace App\Console\Commands;

use App\Services\InstitutionStatusSnapshotService;
use App\Services\RepStatisticsCache;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

#[Description('Close institution status history')]
#[Signature('metrics:reps:snapshot
    {--from= : Fill missing status snapshots from this date (YYYY-MM-DD)}
    {--repair-reconstructed : Replace reconstructed status snapshots only}')]
class RepMetricSnapshotCommand extends Command
{
    public function handle(InstitutionStatusSnapshotService $statuses): int
    {
        $input = array_filter(['from' => $this->option('from')], fn ($value) => $value !== null);
        $validator = Validator::make($input, [
            'from' => ['sometimes', 'date_format:Y-m-d', 'before_or_equal:today'],
        ]);
        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }
        $repair = (bool) $this->option('repair-reconstructed');
        $from = isset($input['from']) ? CarbonImmutable::parse($input['from']) : null;

        $start = $from ?? CarbonImmutable::today()->subDays(180);
        $end = CarbonImmutable::today()->subDay();
        $bar = $this->output->createProgressBar((int) $start->diffInDays($end) + 1);
        $written = $statuses->capture($start, $end, reconstructed: $from !== null, repair: $repair, progress: fn () => $bar->advance());
        $bar->finish();
        $this->newLine();
        $this->info(sprintf('Wrote %d tenant-days; existing captured days were preserved.', $written));

        RepStatisticsCache::invalidate(history: true);

        return self::SUCCESS;
    }
}
