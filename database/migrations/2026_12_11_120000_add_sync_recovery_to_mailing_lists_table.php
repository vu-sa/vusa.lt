<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mailing_lists', function (Blueprint $table): void {
            $table->json('pending_delivery_settings')->nullable();
            $table->json('archive_pending_messages')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('mailing_lists', function (Blueprint $table): void {
            $table->dropColumn(['pending_delivery_settings', 'archive_pending_messages']);
        });
    }
};
