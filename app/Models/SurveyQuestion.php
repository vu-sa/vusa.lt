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
 * @property string|null $template_key
 * @property string|null $survey_template_version_id
 * @property string $survey_section_id
 * @property array{match: 'all'|'any', rules: list<array{question_id: string, row?: string, operator: string, value: string|int|float|list<string>|null}>}|null $visible_if
 * @property string $title
 * @property SurveyQuestionType $type
 * @property array<string, string>|string|null $question
 * @property array<string, string>|string|null $help
 * @property list<array{code: string, label: array{lt: string, en?: string|null}}>|null $options
 * @property list<array{code: string, label: array{lt: string, en?: string|null}}>|null $rows
 * @property bool $has_other
 * @property float|null $number_min
 * @property float|null $number_max
 * @property bool $is_integer
 * @property bool $is_required
 * @property int $order
 * @property-read SurveySection|null $section
 * @property-read Survey|null $survey
 * @property-read SurveyTemplateVersion|null $templateVersion
 *
 * @method static SurveyQuestionFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SurveyQuestion newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SurveyQuestion newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SurveyQuestion query()
 *
 * @mixin \Eloquent
 */
#[Fillable(['survey_id', 'survey_template_version_id', 'template_key', 'survey_section_id', 'visible_if', 'title', 'type', 'question', 'help', 'options', 'rows', 'has_other', 'number_min', 'number_max', 'is_integer', 'is_required', 'order'])]
class SurveyQuestion extends Model
{
    use HasFactory, HasTranslations, HasUlids;

    protected $attributes = ['has_other' => false, 'is_integer' => false, 'is_required' => false];

    /** @var array<int, string> */
    public $translatable = ['question', 'help'];

    #[\Override]
    protected function casts(): array
    {
        return [
            'type' => SurveyQuestionType::class,
            'options' => 'array',
            'rows' => 'array',
            'has_other' => 'boolean',
            'number_min' => 'float',
            'number_max' => 'float',
            'is_integer' => 'boolean',
            'visible_if' => 'array',
            'order' => 'integer',
            'is_required' => 'boolean',
        ];
    }

    public function outline(): string
    {
        $text = implode(' / ', array_filter($this->getTranslations('question'), filled(...)));
        $details = implode('. ', array_filter([
            self::listed($this->normalizedRows()),
            self::listed($this->normalizedOptions()).($this->has_other ? '; Kita' : ''),
            $this->number_min === null ? '' : 'nuo '.$this->number_min,
            $this->number_max === null ? '' : 'iki '.$this->number_max,
            $this->is_integer ? 'sveikasis skaičius' : '',
        ]));
        $help = implode(' / ', array_filter($this->getTranslations('help'), filled(...)));

        return ($this->order + 1).". {$text}".($this->is_required ? ' *' : '')
            .' ['.$this->title.', '.$this->type->label('lt').']'
            .($help !== '' ? " ({$help})" : '')
            .($details !== '' ? ": {$details}" : '');
    }

    private static function listed(array $items): string
    {
        return implode('; ', array_map(
            fn (array $item): string => $item['code'].' '.implode(' / ', array_filter($item['label'], filled(...))),
            $items,
        ));
    }

    public function templateVersion(): BelongsTo
    {
        return $this->belongsTo(SurveyTemplateVersion::class, 'survey_template_version_id');
    }

    public function survey(): BelongsTo
    {
        return $this->belongsTo(Survey::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(SurveySection::class, 'survey_section_id');
    }

    /** @return list<array{code: string, label: array<string, string>}> */
    public function normalizedOptions(): array
    {
        return $this->type->hasOptions() ? self::labelled($this->options) : [];
    }

    /** @return list<array{code: string, label: array<string, string>}> */
    public function normalizedRows(): array
    {
        return $this->type->hasRows() ? self::labelled($this->rows) : [];
    }

    /** @return list<string> */
    public function answerCodes(): array
    {
        return $this->type->answerCodes($this->normalizedOptions(), $this->has_other);
    }

    /** @return list<array{code: string, label: array<string, string>}> */
    private static function labelled(?array $items): array
    {
        return array_map(fn (array $item): array => [
            'code' => (string) $item['code'],
            'label' => array_map(strval(...), $item['label']),
        ], $items ?? []);
    }
}
