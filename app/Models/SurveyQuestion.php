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
 * @property string|null $group_name
 * @property string $title
 * @property SurveyQuestionType $type
 * @property string|null $question
 * @property string|null $help
 * @property array<array-key, mixed>|null $options
 * @property bool $is_required
 * @property int $order
 * @property-read Survey|null $survey
 * @property-read SurveyQuestionTemplate|null $template
 *
 * @method static SurveyQuestionFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['survey_id', 'survey_question_template_id', 'group_name', 'title', 'type', 'question', 'help', 'options', 'is_required', 'order'])]
class SurveyQuestion extends Model
{
    use HasFactory, HasTranslations, HasUlids;

    /** @var array<int, string> */
    public $translatable = ['group_name', 'question', 'help'];

    #[\Override]
    protected function casts(): array
    {
        return [
            'type' => SurveyQuestionType::class,
            'options' => 'array',
            'is_required' => 'boolean',
        ];
    }

    public function outline(): string
    {
        $text = implode(' / ', array_filter($this->getTranslations('question')));
        $group = $this->getTranslation('group_name', 'lt', false);
        $options = implode('; ', array_map(
            fn (array $option): string => implode(' / ', array_filter($option['label'])),
            $this->normalizedOptions(),
        ));
        $help = implode(' / ', array_filter($this->getTranslations('help')));

        return ($this->order + 1).". {$text}".($this->is_required ? ' *' : '')
            ." [{$this->type->label()}, {$group}]"
            .($help !== '' ? " ({$help})" : '')
            .($options !== '' ? ": {$options}" : '');
    }

    public function survey(): BelongsTo
    {
        return $this->belongsTo(Survey::class);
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
