<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('survey_templates', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->unsignedInteger('tenant_id')->nullable();
            $table->foreign('tenant_id')->references('id')->on('tenants')->restrictOnDelete();
            $table->string('kind', 20);
            $table->json('name');
            $table->json('category')->nullable();
            $table->boolean('is_active')->default(true);
            $table->json('draft');
            $table->unsignedInteger('revision')->default(0);
            $table->foreignUlid('created_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'is_active']);
        });

        Schema::create('survey_template_versions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('survey_template_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('number');
            $table->json('tree');
            $table->foreignUlid('created_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at');
            $table->unique(['survey_template_id', 'number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('survey_template_versions');
        Schema::dropIfExists('survey_templates');
    }
};
