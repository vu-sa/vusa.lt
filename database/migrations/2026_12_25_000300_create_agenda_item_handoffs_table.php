<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agenda_item_handoffs', function (Blueprint $table): void {
            $table->id();
            $table->foreignUlid('origin_item_id')->constrained('agenda_items')->cascadeOnDelete();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('agenda_item_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('dismissed_at')->nullable();
            $table->foreignUlid('dismissed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('notified_at')->nullable();
            $table->timestamps();

            $table->unique(['origin_item_id', 'institution_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agenda_item_handoffs');
    }
};
