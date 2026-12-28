<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('institution_successions', function (Blueprint $table): void {
            $table->id();
            $table->foreignUlid('predecessor_id')->constrained('institutions')->cascadeOnDelete();
            $table->foreignUlid('successor_id')->constrained('institutions')->cascadeOnDelete();
            $table->date('effective_on');
            $table->timestamps();

            $table->unique(['predecessor_id', 'successor_id', 'effective_on'], 'institution_successions_link_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('institution_successions');
    }
};
