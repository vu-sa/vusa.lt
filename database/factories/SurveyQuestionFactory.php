<?php

namespace Database\Factories;

use App\Enums\SurveyQuestionType;
use App\Models\Survey;
use App\Models\SurveyQuestion;
use App\Models\SurveySection;
use Database\Factories\Concerns\HasTranslatableFactory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SurveyQuestion>
 */
class SurveyQuestionFactory extends Factory
{
    use HasTranslatableFactory;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $defaultSection = fn (array $attributes): string => Survey::query()
            ->findOrFail($attributes['survey_id'])->sections()->firstOrFail()->id;

        return [
            'survey_id' => function (array $attributes) use ($defaultSection): string {
                $section = $attributes['survey_section_id'];
                if ($section === $defaultSection) {
                    return Survey::factory()->create()->id;
                }

                if (is_callable($section)) {
                    $section = $section($attributes);
                }

                return $section instanceof SurveySection ? $section->survey_id : SurveySection::query()->findOrFail($section)->survey_id;
            },
            'survey_section_id' => $defaultSection,
            'survey_question_template_id' => null,
            'title' => 'K'.$this->faker->unique()->numberBetween(1, 9999),
            'type' => SurveyQuestionType::LongText,
            'question' => $this->translatable(),
            'help' => $this->translatable(),
            'options' => null,
            'is_required' => false,
            'order' => 0,
        ];
    }

    public function ofType(SurveyQuestionType $type): static
    {
        return $this->state(fn (): array => [
            'type' => $type,
            'options' => $type->hasOptions() ? $this->sampleOptions() : null,
        ]);
    }

    /**
     * @return list<array{code: string, label: array{lt: string, en: string}}>
     */
    private function sampleOptions(): array
    {
        return [
            ['code' => 'A1', 'label' => ['lt' => 'Taip', 'en' => 'Yes']],
            ['code' => 'A2', 'label' => ['lt' => 'Ne', 'en' => 'No']],
        ];
    }
}
