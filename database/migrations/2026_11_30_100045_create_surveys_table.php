<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surveys', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('survey_template_version_id')->nullable()->constrained()->restrictOnDelete();

            $table->unsignedInteger('tenant_id');
            $table->foreign('tenant_id')->references('id')->on('tenants')->restrictOnDelete();

            $table->foreignUlid('created_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUlid('submitted_by_id')->nullable()->constrained('users')->nullOnDelete();

            $table->json('name');
            $table->json('description')->nullable();
            $table->json('welcome_text')->nullable();

            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->boolean('is_anonymous')->default(true);
            $table->boolean('is_listed')->default(false);

            $table->string('status', 30)->default('draft');
            $table->unsignedInteger('submission')->default(0);
            $table->unsignedInteger('content_revision')->default(0);

            $table->unsignedInteger('limesurvey_survey_id')->nullable()->unique();
            $table->string('limesurvey_url')->nullable();

            $table->string('sync_status', 20)->nullable();
            $table->text('sync_error_message')->nullable();

            $table->json('response_stats')->nullable();
            $table->dateTime('stats_synced_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index('survey_template_version_id');
            $table->index(['tenant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surveys');
    }
};
