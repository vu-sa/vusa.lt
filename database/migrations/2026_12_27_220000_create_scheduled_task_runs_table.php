<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scheduled_task_runs', function (Blueprint $table): void {
            $table->string('name')->primary();
            $table->dateTime('last_success_at')->nullable();
            $table->dateTime('last_failure_at')->nullable();
            $table->dateTime('late_after')->nullable();
            $table->unsignedInteger('consecutive_failures')->default(0);
            $table->unsignedInteger('consecutive_skips')->default(0);
            $table->unsignedTinyInteger('alert_after')->default(1);
            $table->unsignedTinyInteger('skip_alert_after')->default(1);
            $table->text('last_error')->nullable();
        });

        // Otherwise `/up` fails the deploy that creates this table, before anything had a chance to report in.
        DB::table('scheduled_task_runs')->insert(array_map(
            fn (string $name): array => ['name' => $name, 'last_success_at' => now('UTC')],
            ['heartbeat:scheduler', 'heartbeat:queue', 'heartbeat:long-running'],
        ));
    }

    public function down(): void
    {
        Schema::dropIfExists('scheduled_task_runs');
    }
};
