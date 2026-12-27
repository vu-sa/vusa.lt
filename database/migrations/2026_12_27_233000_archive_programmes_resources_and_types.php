<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const array TABLES = ['resources', 'duty_types', 'institution_types'];

    public function up(): void
    {
        Schema::table('study_programs', fn (Blueprint $table) => $table->renameColumn('retired_at', 'archived_at'));

        foreach (self::TABLES as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->timestamp('archived_at')->nullable());
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn('archived_at'));
        }

        Schema::table('study_programs', fn (Blueprint $table) => $table->renameColumn('archived_at', 'retired_at'));
    }
};
