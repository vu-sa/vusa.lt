<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('survey_sections', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('survey_id')->constrained()->cascadeOnDelete();
            $table->json('title');
            $table->json('intro')->nullable();
            $table->unsignedInteger('order')->default(0);
            $table->foreignUlid('next_section_id')->nullable()->constrained('survey_sections')->nullOnDelete();
            $table->boolean('ends_survey')->default(false);
            $table->json('branches');
            $table->timestamps();

            $table->index(['survey_id', 'order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('survey_sections');
    }
};
