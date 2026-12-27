<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('institutions', function (Blueprint $table): void {
            $table->timestamp('archived_at')->nullable();
            $table->boolean('is_public')->default(true);
        });

        Schema::table('duties', function (Blueprint $table): void {
            $table->timestamp('archived_at')->nullable();
        });

        DB::transaction(function (): void {
            $this->hideInstitutionsWithUpcomingTerms();
            $this->backfill('institutions', 'institution', 'App\\Models\\Institution');
            $this->backfill('duties', 'duty', 'App\\Models\\Duty');

            $closedDutyIds = DB::table('duties')
                ->whereIn('institution_id', DB::table('institutions')->whereNotNull('archived_at')->select('id'))
                ->select('id');

            $sourceIds = DB::table('dutiables')->whereIn('duty_id', $closedDutyIds)->select('id');
            $yesterday = today()->subDay()->toDateString();

            DB::table('dutiables')->select('id')
                ->whereIn('dutiable_type', ['user', 'App\\Models\\User'])
                ->where(fn (Builder $terms) => $terms->whereNull('end_date')->orWhereDate('end_date', '>', $yesterday))
                ->where(fn (Builder $terms) => $terms->whereIn('id', clone $sourceIds)->orWhereIn('via_dutiable_id', $sourceIds))
                ->chunkById(500, function ($terms) use ($yesterday): void {
                    DB::table('dutiables')->whereIn('id', $terms->pluck('id'))->update([
                        'end_date' => $yesterday,
                        'ended_by_institution_deactivation' => true,
                        'updated_at' => DB::raw('updated_at'),
                    ]);
                });
        });
    }

    /** Archiving is refused while a term starts today or later, so these are only hidden and an admin decides. */
    private function hideInstitutionsWithUpcomingTerms(): void
    {
        $today = today()->toDateString();
        $ownTerms = DB::table('dutiables as own')->join('duties', 'duties.id', '=', 'own.duty_id')
            ->whereColumn('duties.institution_id', 'institutions.id');
        $upcoming = fn (Builder $terms, string $table): Builder => $terms->whereDate($table.'.start_date', '>=', $today)
            ->where(fn (Builder $end) => $end->whereNull($table.'.end_date')->orWhereDate($table.'.end_date', '>=', $today));

        DB::table('institutions')->where('is_active', false)
            ->where(fn (Builder $institutions) => $institutions
                ->whereExists($upcoming((clone $ownTerms), 'own'))
                ->orWhereExists($upcoming((clone $ownTerms)->join('dutiables as seat', 'seat.via_dutiable_id', '=', 'own.id'), 'seat')))
            ->update(['is_public' => false, 'updated_at' => DB::raw('updated_at')]);
    }

    private function backfill(string $table, string $alias, string $model): void
    {
        $deactivatedAt = DB::table('activity_log')->selectRaw('MAX(created_at)')
            ->whereIn('subject_type', [$alias, $model])
            ->whereColumn('subject_id', $table.'.id')
            ->where(function (Builder $log) use ($alias): void {
                $log->where('description', $alias.'_deactivated');
                if ($alias === 'duty') {
                    $log->orWhere(fn (Builder $change) => $change->where('event', 'updated')
                        ->where('attribute_changes->attributes->is_active', false));
                }
            });

        // Transitional(archive): drop is_active when all deployed readers use the archive fields.
        DB::table($table)->where('is_active', false)
            ->when($table === 'institutions', fn (Builder $rows) => $rows->where('is_public', true))
            ->select(['id', 'updated_at'])->selectSub($deactivatedAt, 'deactivated_at')
            ->chunkById(500, function ($rows) use ($table): void {
                foreach ($rows as $row) {
                    DB::table($table)->where('id', $row->id)->update([
                        'archived_at' => $row->deactivated_at ?? $row->updated_at,
                        'updated_at' => DB::raw('updated_at'),
                    ]);
                }
            });
    }

    /** Ended terms stay ended: their former end dates are not kept. */
    public function down(): void
    {
        foreach (['institutions', 'duties'] as $table) {
            DB::table($table)->whereNotNull('archived_at')->update(['is_active' => false, 'updated_at' => DB::raw('updated_at')]);
            DB::table($table)->whereNull('archived_at')
                ->when($table === 'institutions', fn (Builder $rows) => $rows->where('is_public', true))
                ->update(['is_active' => true, 'updated_at' => DB::raw('updated_at')]);
        }

        Schema::table('duties', fn (Blueprint $table) => $table->dropColumn('archived_at'));
        Schema::table('institutions', fn (Blueprint $table) => $table->dropColumn(['archived_at', 'is_public']));
    }
};
