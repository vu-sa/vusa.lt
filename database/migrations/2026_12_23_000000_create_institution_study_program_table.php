<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('institution_study_program', function (Blueprint $table): void {
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('study_program_id')->constrained()->cascadeOnDelete();
            $table->primary(['institution_id', 'study_program_id']);
            $table->index('study_program_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('institution_study_program');
    }
};
