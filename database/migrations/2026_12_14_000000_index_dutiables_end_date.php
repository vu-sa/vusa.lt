<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dutiables', function (Blueprint $table): void {
            $table->index('end_date');
        });
    }

    public function down(): void
    {
        Schema::table('dutiables', function (Blueprint $table): void {
            $table->dropIndex(['end_date']);
        });
    }
};
