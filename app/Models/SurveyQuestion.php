<?php

namespace App\Models;

use App\Enums\SurveyQuestionType;
use App\Models\Traits\HasTranslations;
use Database\Factories\SurveyQuestionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $survey_id
 * @property string|null $survey_question_template_id
 * @property string $survey_section_id
 * @property array{match: 'all'|'any', rules: list<array{question_id: string, row?: string, operator: string, value: string|int|float|list<string>|null}>}|null $visible_if
 * @property string $title
 * @property SurveyQuestionType $type
 * @property array|string|null $question
 * @property array|string|null $help
 * @property list<array{code: string, label: array{lt: string, en?: string|null}}>|null $options
 * @property bool $is_required
 * @property int $order
 * @property-read Survey|null $survey
 * @property-read SurveySection|null $section
 * @property-read SurveyQuestionTemplate|null $template
 *
 * @method static SurveyQuestionFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['survey_id', 'survey_question_template_id', 'survey_section_id', 'visible_if', 'title', 'type', 'question', 'help', 'options', 'is_required', 'order'])]
class SurveyQuestion extends Model
{
    use HasFactory, HasTranslations, HasUlids;

    /** @var array<int, string> */
    public $translatable = ['question', 'help'];

    #[\Override]
    protected function casts(): array
    {
        return [
            'type' => SurveyQuestionType::class,
            'options' => 'array',
            'visible_if' => 'array',
            'order' => 'integer',
            'is_required' => 'boolean',
        ];
    }

    public function outline(): string
    {
        $text = implode(' / ', array_filter($this->getTranslations('question')));
        $options = implode('; ', array_map(
            fn (array $option): string => $option['code'].' '.implode(' / ', array_filter($option['label'])),
            $this->normalizedOptions(),
        ));
        $help = implode(' / ', array_filter($this->getTranslations('help')));

        return ($this->order + 1).". {$text}".($this->is_required ? ' *' : '')
            .' ['.$this->title.', '.$this->type->label('lt').']'
            .($help !== '' ? " ({$help})" : '')
            .($options !== '' ? ": {$options}" : '');
    }

    public function survey(): BelongsTo
    {
        return $this->belongsTo(Survey::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(SurveySection::class, 'survey_section_id');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(SurveyQuestionTemplate::class, 'survey_question_template_id');
    }

    /**
     * @return list<array{code: string, label: array<string, string>}>
     */
    public function normalizedOptions(): array
    {
        if (! $this->type->hasOptions() || ! is_array($this->options)) {
            return [];
        }

        $normalized = [];

        foreach ($this->options as $option) {
            if (! is_array($option)) {
                continue;
            }

            $code = isset($option['code']) ? trim((string) $option['code']) : '';
            $label = $option['label'] ?? [];

            if ($code === '' || ! is_array($label) || $label === []) {
                continue;
            }

            $normalized[] = [
                'code' => $code,
                'label' => array_map(fn ($value): string => (string) $value, $label),
            ];
        }

        return $normalized;
    }
}
