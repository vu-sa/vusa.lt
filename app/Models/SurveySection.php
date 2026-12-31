<?php

namespace App\Models;

use App\Models\Traits\HasTranslations;
use Database\Factories\SurveySectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $id
 * @property string|null $template_key
 * @property string|null $survey_template_version_id
 * @property string $survey_id
 * @property array<string, string>|string|null $title
 * @property array<string, string>|string|null $intro
 * @property int $order
 * @property string|null $next_section_id
 * @property bool $ends_survey
 * @property string|null $decides_by_question_id
 * @property list<array{code: string, section_id: string|null, ends: bool}> $branches
 * @property-read SurveyQuestion|null $decidesByQuestion
 * @property-read SurveySection|null $nextSection
 * @property-read Collection<int, SurveyQuestion> $questions
 * @property-read Survey|null $survey
 * @property-read SurveyTemplateVersion|null $templateVersion
 *
 * @method static SurveySectionFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SurveySection newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SurveySection newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SurveySection query()
 *
 * @mixin \Eloquent
 */
#[Fillable(['survey_id', 'survey_template_version_id', 'template_key', 'title', 'intro', 'order', 'next_section_id', 'ends_survey', 'decides_by_question_id', 'branches'])]
class SurveySection extends Model
{
    use HasFactory, HasTranslations, HasUlids;

    protected $attributes = ['branches' => '[]', 'ends_survey' => false, 'order' => 0];

    public $translatable = ['title', 'intro'];

    #[\Override]
    protected function casts(): array
    {
        return ['order' => 'integer', 'ends_survey' => 'boolean', 'branches' => 'array'];
    }

    /** @return BelongsTo<SurveyTemplateVersion, $this> */
    public function templateVersion(): BelongsTo
    {
        return $this->belongsTo(SurveyTemplateVersion::class, 'survey_template_version_id');
    }

    /** @return BelongsTo<Survey, $this> */
    public function survey(): BelongsTo
    {
        return $this->belongsTo(Survey::class);
    }

    /** @return HasMany<SurveyQuestion, $this> */
    public function questions(): HasMany
    {
        return $this->hasMany(SurveyQuestion::class)->orderBy('order')->orderBy('id');
    }

    /** @return BelongsTo<self, $this> */
    public function nextSection(): BelongsTo
    {
        return $this->belongsTo(self::class);
    }

    /** @return BelongsTo<SurveyQuestion, $this> */
    public function decidesByQuestion(): BelongsTo
    {
        return $this->belongsTo(SurveyQuestion::class);
    }
}
