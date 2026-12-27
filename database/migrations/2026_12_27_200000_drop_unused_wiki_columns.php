<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('knowledge_sections', function (Blueprint $table): void {
            $table->dropColumn('kind');
        });

        Schema::table('knowledge_items', function (Blueprint $table): void {
            $table->dropColumn('counts_in_progress');
        });

        Schema::table('learning_audiences', function (Blueprint $table): void {
            $table->dropColumn('description');
        });
    }

    public function down(): void
    {
        Schema::table('knowledge_sections', function (Blueprint $table): void {
            $table->string('kind', 125)->default('topic')->after('description');
        });

        Schema::table('knowledge_items', function (Blueprint $table): void {
            $table->boolean('counts_in_progress')->default(true)->after('is_active');
        });

        Schema::table('learning_audiences', function (Blueprint $table): void {
            // MariaDB stores JSON as LONGTEXT with a JSON validity check.
            $table->json('description')->nullable()->after('stage');
        });
    }
};
