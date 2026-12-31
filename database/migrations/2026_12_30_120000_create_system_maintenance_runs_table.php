<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_maintenance_runs', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('action');
            $table->string('active_action')->nullable()->unique();
            $table->foreignUlid('started_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('state');
            $table->string('stage')->nullable();
            $table->unsignedInteger('completed')->nullable();
            $table->unsignedInteger('total')->nullable();
            $table->unsignedInteger('failed')->nullable();
            $table->string('batch_id')->nullable();
            $table->timestamp('queued_at');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_maintenance_runs');
    }
};
