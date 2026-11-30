<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('survey_question_templates', function (Blueprint $table) {
            $table->ulid('id')->primary();

            $table->unsignedInteger('tenant_id')->nullable();
            $table->foreign('tenant_id')->references('id')->on('tenants')->restrictOnDelete();

            $table->json('category');
            $table->string('title', 20)->comment('LimeSurvey question code, e.g. K01');
            $table->string('type', 20);
            $table->json('question');
            $table->json('help')->nullable();
            $table->json('options')->nullable()->comment('[{code, label: {lt, en}}]');
            $table->json('rows')->nullable()->comment('Matrix statements: [{code, label: {lt, en}}]');
            $table->boolean('has_other')->default(false);
            $table->decimal('number_min', 14, 4)->nullable();
            $table->decimal('number_max', 14, 4)->nullable();
            $table->boolean('is_integer')->default(false);
            $table->boolean('is_required')->default(false);
            $table->unsignedInteger('order')->default(0);
            $table->boolean('is_active')->default(true);

            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('survey_question_templates');
    }
};
