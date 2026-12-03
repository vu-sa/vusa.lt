<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservation_merge_redirects', function (Blueprint $table): void {
            $table->ulid('source_reservation_id')->primary();
            $table->foreignUlid('target_reservation_id')->constrained('reservations')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservation_merge_redirects');
    }
};
