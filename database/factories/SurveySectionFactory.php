<?php

namespace Database\Factories;

use App\Models\Survey;
use App\Models\SurveySection;
use Database\Factories\Concerns\HasTranslatableFactory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SurveySection> */
class SurveySectionFactory extends Factory
{
    use HasTranslatableFactory;

    public function definition(): array
    {
        return [
            'survey_id' => Survey::factory(),
            'title' => $this->translatableWords(2),
            'order' => fn (array $attributes): int => 1 + (int) SurveySection::query()->where('survey_id', $attributes['survey_id'])->max('order'),
        ];
    }
}
