<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $shared = DB::table('cadences')->whereNull('institution_id')->orderBy('start_date')->orderBy('id')->get()
            ->groupBy(fn (object $row): string => substr($row->start_date, 0, 4));
        $own = DB::table('cadences')->whereNotNull('institution_id')->orderBy('start_date')->get();
        $targets = [];
        $seen = [];

        foreach ($own as $row) {
            $year = substr($row->start_date, 0, 4);
            $matches = $shared->get($year, collect());
            if ($matches->count() !== 1) {
                throw new RuntimeException("Cadence {$row->id} requires exactly one shared cadence starting in {$year}. Found {$matches->count()}.");
            }

            $target = $matches->first()->id;
            if (isset($seen[$row->institution_id][$target])) {
                throw new RuntimeException("Institution {$row->institution_id} has multiple cadence starts for {$year}.");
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

                foreach (DB::table('institution_secretaries')->where('cadence_id', $row->id)->get() as $secretary) {
                    $duplicate = DB::table('institution_secretaries')->where([
                        'cadence_id' => $target,
                        'institution_id' => $secretary->institution_id,
                        'user_id' => $secretary->user_id,
                    ])->exists();

                    if (! $duplicate) {
                        DB::table('institution_secretaries')->where('id', $secretary->id)
                            ->update(['cadence_id' => $target, 'updated_at' => DB::raw('updated_at')]);
                    }
                }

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
