<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table): void {
            $table->dateTime('due_date')->nullable()->change();
        });

        $this->backfill('pickup', 'start_time', ['reserved', 'lent', 'returned']);
        $this->backfill('return', 'end_time', ['lent', 'returned']);
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table): void {
            $table->date('due_date')->nullable()->change();
        });
    }

    /** @param list<string> $states */
    private function backfill(string $action, string $deadlineColumn, array $states): void
    {
        $latestDeadline = DB::table('reservation_resource')
            ->select($deadlineColumn)
            ->whereColumn('reservation_id', 'tasks.taskable_id')
            ->whereIn('state', $states)
            ->whereNotNull($deadlineColumn)
            ->orderByDesc($deadlineColumn)
            ->limit(1);

        DB::table('tasks')
            ->where('taskable_type', 'reservation')
            ->where('action_type', $action)
            ->whereNull('completed_at')
            ->whereExists($latestDeadline)
            ->update([
                'due_date' => $latestDeadline,
                'updated_at' => DB::raw('updated_at'),
            ]);
    }
};
