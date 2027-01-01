<?php

use App\Support\Surveys\SurveyTree;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('survey_template_draft_origins', function (Blueprint $table): void {
            $table->foreignUlid('survey_template_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('origin_version_id')->constrained('survey_template_versions', indexName: 'survey_draft_origin_fk')->restrictOnDelete();
            $table->primary(['survey_template_id', 'origin_version_id']);
            $table->index('origin_version_id');
        });

        Schema::create('survey_template_version_origins', function (Blueprint $table): void {
            $table->foreignUlid('source_version_id')->constrained('survey_template_versions', indexName: 'survey_origin_source_fk')->cascadeOnDelete();
            $table->foreignUlid('origin_version_id')->constrained('survey_template_versions', indexName: 'survey_version_origin_fk')->restrictOnDelete();
            $table->primary(['source_version_id', 'origin_version_id']);
            $table->index('origin_version_id');
        });

        DB::transaction(function (): void {
            $this->backfill('survey_templates', 'draft', 'survey_template_draft_origins', 'survey_template_id');
            $this->backfill('survey_template_versions', 'tree', 'survey_template_version_origins', 'source_version_id');
        });
    }

    private function backfill(string $source, string $tree, string $target, string $sourceKey): void
    {
        foreach (DB::table($source)->select('id', $tree)->lazyById() as $row) {
            $origins = SurveyTree::originVersionIds(json_decode($row->{$tree}, true, flags: JSON_THROW_ON_ERROR));

            DB::table($target)->insert(array_map(
                fn (string $origin): array => [$sourceKey => $row->id, 'origin_version_id' => $origin],
                $origins,
            ));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('survey_template_version_origins');
        Schema::dropIfExists('survey_template_draft_origins');
    }
};
