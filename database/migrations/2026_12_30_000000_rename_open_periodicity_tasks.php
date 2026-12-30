<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** A task keeps the name it was created with; finished ones stay as they were. */
    public function up(): void
    {
        DB::table('tasks')
            ->join('institutions', 'institutions.id', '=', 'tasks.taskable_id')
            ->where('tasks.taskable_type', 'institution')
            ->where('tasks.action_type', 'periodicity_gap')
            ->whereNull('tasks.completed_at')
            ->select(['tasks.id', 'institutions.name as institution_name'])
            ->chunkById(500, function (Collection $tasks): void {
                foreach ($tasks as $task) {
                    $names = json_decode((string) $task->institution_name, true);
                    $name = $names['lt'] ?? $names['en'] ?? null;

                    if ($name === null) {
                        continue;
                    }

                    DB::table('tasks')->where('id', $task->id)->update([
                        'name' => mb_substr("Ar vyko posėdis? {$name}", 0, 500),
                        'description' => 'Seniai nežinome apie institucijos posėdžius. Užfiksuok posėdį arba pranešk, kad jo nebuvo.',
                        'updated_at' => DB::raw('updated_at'),
                    ]);
                }
            }, 'tasks.id', 'id');
    }

    public function down(): void {}
};
