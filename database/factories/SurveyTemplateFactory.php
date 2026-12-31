<?php

namespace Database\Factories;

use App\Enums\SurveyQuestionType;
use App\Enums\SurveyTemplateKind;
use App\Models\SurveyTemplate;
use App\Support\Surveys\SurveyTree;
use Database\Factories\Concerns\HasTranslatableFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<SurveyTemplate> */
class SurveyTemplateFactory extends Factory
{
    use HasTranslatableFactory;

    public function definition(): array
    {
        return [
            'tenant_id' => null,
            'kind' => SurveyTemplateKind::Question,
            'name' => $this->translatableWords(3),
            'category' => $this->translatableWords(2),
            'is_active' => true,
            'draft' => fn (array $attributes): array => $this->tree($attributes['kind']),
        ];
    }

    public function question(): static
    {
        return $this->state(['kind' => SurveyTemplateKind::Question]);
    }

    public function section(): static
    {
        return $this->state(['kind' => SurveyTemplateKind::Section]);
    }

    public function survey(): static
    {
        return $this->state(['kind' => SurveyTemplateKind::Survey]);
    }

    public function published(): static
    {
        return $this->afterCreating(function (SurveyTemplate $template): void {
            $template->versions()->create(['number' => 1, 'tree' => $template->draft]);
        });
    }

    private function tree(SurveyTemplateKind|string $kind): array
    {
        return SurveyTree::fromArray([
            'settings' => in_array($kind, [SurveyTemplateKind::Survey, SurveyTemplateKind::Survey->value], true) ? [] : null,
            'sections' => [[
                'key' => (string) Str::ulid(),
                'title' => $this->translatableWords(2),
                'next' => ['type' => 'next'],
                'decides_by' => null,
                'branches' => [],
                'questions' => [[
                    'key' => (string) Str::ulid(),
                    'title' => 'K1',
                    'type' => SurveyQuestionType::LongText->value,
                    'question' => $this->translatable(),
                ]],
            ]],
        ])->toArray();
    }
}
