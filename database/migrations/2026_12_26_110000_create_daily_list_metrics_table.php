<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_list_metrics', function (Blueprint $table): void {
            $table->id();
            $table->date('date');
            $table->string('list', 64);
            $table->string('view', 16);
            $table->unsignedInteger('opens')->default(0);

            $table->unique(['date', 'list', 'view']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_list_metrics');
    }
};
