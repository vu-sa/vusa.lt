<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('study_programs', function (Blueprint $table): void {
            $table->string('state_code', 20)->nullable()->unique();
            $table->timestamp('retired_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('study_programs', function (Blueprint $table): void {
            $table->dropUnique(['state_code']);
            $table->dropColumn(['state_code', 'retired_at']);
        });
    }
};
