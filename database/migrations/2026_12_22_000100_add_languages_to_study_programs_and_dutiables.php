<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['study_programs', 'dutiables'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->json('languages')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['dutiables', 'study_programs'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->dropColumn('languages');
            });
        }
    }
};
