<?php

use App\Models\SurveyTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

pest()->use(RefreshDatabase::class);

test('backfills unique draft and published origins even for trashed templates', function (): void {
    $source = SurveyTemplate::factory()->published()->create();
    $origin = $source->versions()->sole();
    $target = SurveyTemplate::factory()->published()->create();
    $version = $target->versions()->sole();
    $tree = $target->draft;
    $tree['sections'][0]['origin'] = ['version_id' => $origin->id, 'key' => $origin->tree['sections'][0]['key']];
    $tree['sections'][0]['questions'][0]['origin'] = ['version_id' => $origin->id, 'key' => $origin->tree['sections'][0]['questions'][0]['key']];
    $target->delete();

    $migration = require database_path('migrations/2026_12_31_200351_index_survey_template_origins.php');
    $migration->down();
    DB::table('survey_templates')->where('id', $target->id)->update(['draft' => json_encode($tree, JSON_THROW_ON_ERROR)]);
    DB::table('survey_template_versions')->where('id', $version->id)->update(['tree' => json_encode($tree, JSON_THROW_ON_ERROR)]);
    $migration->up();

    $this->assertDatabaseCount('survey_template_draft_origins', 1);
    $this->assertDatabaseCount('survey_template_version_origins', 1);
    $this->assertDatabaseHas('survey_template_draft_origins', ['survey_template_id' => $target->id, 'origin_version_id' => $origin->id]);
    $this->assertDatabaseHas('survey_template_version_origins', ['source_version_id' => $version->id, 'origin_version_id' => $origin->id]);
});
