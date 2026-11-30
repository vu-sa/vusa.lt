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

            $table->foreignUlid('survey_question_template_id')->nullable()
                ->constrained('survey_question_templates')->nullOnDelete();

            $table->json('group_name');
            $table->string('title', 20);
            $table->string('type', 5);
            $table->json('question');
            $table->json('help')->nullable();
            $table->json('options')->nullable();
            $table->boolean('is_required')->default(false);
            $table->unsignedInteger('order')->default(0);

            $table->timestamps();

            $table->index(['survey_id', 'order']);
            $table->unique(['survey_id', 'title']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('survey_questions');
    }
};
