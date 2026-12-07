<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agenda_items', function (Blueprint $table): void {
            $table->string('template', 50)->nullable()->index();
            $table->json('template_data')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('agenda_items', function (Blueprint $table): void {
            $table->dropIndex(['template']);
            $table->dropColumn(['template', 'template_data']);
        });
    }
};
