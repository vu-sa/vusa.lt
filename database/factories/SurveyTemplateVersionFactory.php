<?php

namespace Database\Factories;

use App\Models\SurveyTemplate;
use App\Models\SurveyTemplateVersion;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SurveyTemplateVersion> */
class SurveyTemplateVersionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'survey_template_id' => SurveyTemplate::factory(),
            'number' => 1,
            'tree' => fn (array $attributes): array => SurveyTemplate::withTrashed()->findOrFail($attributes['survey_template_id'])->draft,
        ];
    }

    public function question(): static
    {
        return $this->for(SurveyTemplate::factory()->question(), 'template');
    }

    public function section(): static
    {
        return $this->for(SurveyTemplate::factory()->section(), 'template');
    }

    public function survey(): static
    {
        return $this->for(SurveyTemplate::factory()->survey(), 'template');
    }

    public function published(): static
    {
        return $this->state([]);
    }
}
