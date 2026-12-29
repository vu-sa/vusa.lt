<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $shared = DB::table('cadences')->whereNull('institution_id')->orderBy('start_date')->orderBy('id')->get();
        $own = DB::table('cadences')->whereNotNull('institution_id')->orderBy('start_date')->get();
        $targets = [];
        $seen = [];

        foreach ($own as $row) {
            // By overlap, not by year: a cadence that began late, in January, still belongs to the July before.
            $target = $shared->sortByDesc(fn (object $cadence): int => $this->overlapDays($cadence, $row))->first();
            if ($target === null || $this->overlapDays($target, $row) <= 0) {
                throw new RuntimeException("Cadence {$row->id} overlaps no shared cadence. Add one for {$row->start_date} first.");
            }

            $target = $target->id;
            if (isset($seen[$row->institution_id][$target])) {
                throw new RuntimeException("Institution {$row->institution_id} has several own cadences within shared cadence {$target}.");
            }

            $seen[$row->institution_id][$target] = true;
            $targets[$row->id] = $target;
        }

        Schema::create('cadence_starts', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('cadence_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->foreignUlid('meeting_id')->nullable()->constrained()->nullOnDelete();
            $table->unique(['cadence_id', 'institution_id']);
            $table->index('institution_id');
            $table->index('meeting_id');
            $table->timestamps();
        });

        foreach (['duties', 'institutions'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->foreignUlid('cadence_institution_id')->nullable()->constrained('institutions')->nullOnDelete();
                $table->index('cadence_institution_id');
            });
        }

        DB::transaction(function () use ($own, $targets): void {
            foreach ($own as $row) {
                $target = $targets[$row->id];
                DB::table('cadence_starts')->insert([
                    'id' => $row->id,
                    'cadence_id' => $target,
                    'institution_id' => $row->institution_id,
                    'date' => substr($row->start_date, 0, 10),
                    'meeting_id' => $row->start_meeting_id,
                    'created_at' => $row->created_at,
                    'updated_at' => $row->updated_at,
                ]);

                // The own cadence was the one in force, so leftovers on the shared one would let replaced secretaries back in.
                DB::table('institution_secretaries')
                    ->where(['cadence_id' => $target, 'institution_id' => $row->institution_id])->delete();
                DB::table('institution_secretaries')->where('cadence_id', $row->id)
                    ->update(['cadence_id' => $target, 'updated_at' => DB::raw('updated_at')]);

                DB::table('goals')->where('cadence_id', $row->id)
                    ->update(['cadence_id' => $target, 'updated_at' => DB::raw('updated_at')]);
                DB::table('cadences')->where('id', $row->id)->delete();
            }
        });

        Schema::table('cadences', function (Blueprint $table): void {
            $columns = ['institution_id', 'start_meeting_id', 'end_meeting_id'];
            foreach ($columns as $column) {
                $table->dropForeign([$column]);
            }
            $table->dropUnique(['institution_id', 'start_date']);
            $table->dropColumn($columns);
        });
    }

    private function overlapDays(object $first, object $second): int
    {
        $start = max(substr($first->start_date, 0, 10), substr($second->start_date, 0, 10));
        $end = min(substr($first->end_date, 0, 10), substr($second->end_date, 0, 10));

        return intdiv(strtotime($end) - strtotime($start), 86400) + 1;
    }

    public function down(): void
    {
        Schema::table('cadences', function (Blueprint $table): void {
            $table->foreignUlid('institution_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignUlid('start_meeting_id')->nullable()->constrained('meetings')->nullOnDelete();
            $table->foreignUlid('end_meeting_id')->nullable()->constrained('meetings')->nullOnDelete();
            $table->unique(['institution_id', 'start_date']);
        });

        foreach (['duties', 'institutions'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->dropForeign(['cadence_institution_id']);
                $table->dropIndex(['cadence_institution_id']);
                $table->dropColumn('cadence_institution_id');
            });
        }

        Schema::dropIfExists('cadence_starts');
    }
};
