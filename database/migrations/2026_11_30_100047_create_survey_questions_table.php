<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('survey_questions', function (Blueprint $table) {
            $table->ulid('id')->primary();

            $table->foreignUlid('survey_id')->constrained()->cascadeOnDelete();

            $table->foreignUlid('survey_template_version_id')->nullable()->constrained()->restrictOnDelete();
            $table->char('template_key', 26)->nullable();

            $table->foreignUlid('survey_section_id')->constrained()->cascadeOnDelete();
            $table->json('visible_if')->nullable();
            $table->string('title', 20);
            $table->string('type', 20);
            $table->json('question');
            $table->json('help')->nullable();
            $table->json('options')->nullable();
            $table->json('rows')->nullable()->comment('Matrix statements: [{code, label: {lt, en}}]');
            $table->boolean('has_other')->default(false);
            $table->decimal('number_min', 14, 4)->nullable();
            $table->decimal('number_max', 14, 4)->nullable();
            $table->boolean('is_integer')->default(false);
            $table->boolean('is_required')->default(false);
            $table->unsignedInteger('order')->default(0);

            $table->timestamps();

            $table->index('survey_template_version_id');
            $table->index(['survey_section_id', 'order']);
            $table->unique(['survey_id', 'title']);
        });

        Schema::table('survey_sections', function (Blueprint $table) {
            $table->foreignUlid('decides_by_question_id')->nullable()->constrained('survey_questions')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('survey_sections', function (Blueprint $table) {
            $table->dropConstrainedForeignId('decides_by_question_id');
        });

        Schema::dropIfExists('survey_questions');
    }
};
