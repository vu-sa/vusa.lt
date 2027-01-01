<?php

namespace App\Models;

use App\Support\Surveys\SurveyTree;
use Database\Factories\SurveyTemplateVersionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * @property string $id
 * @property string $survey_template_id
 * @property string|null $created_by_id
 * @property int $number
 * @property array<string, mixed> $tree
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $createdBy
 * @property-read SurveyTemplate $template
 * @property-read Collection<int, SurveyTemplateVersion> $origins
 *
 * @method static SurveyTemplateVersionFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SurveyTemplateVersion newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SurveyTemplateVersion newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SurveyTemplateVersion query()
 *
 * @mixin \Eloquent
 */
#[Fillable(['survey_template_id', 'number', 'tree', 'created_by_id'])]
class SurveyTemplateVersion extends Model
{
    use HasFactory, HasUlids;

    public const UPDATED_AT = null;

    #[\Override]
    public function save(array $options = []): bool
    {
        if ($this->exists) {
            throw new LogicException('A published survey template version cannot be updated.');
        }

        return $this->getConnection()->transaction(function () use ($options): bool {
            if (! parent::save($options)) {
                return false;
            }

            $this->origins()->attach(SurveyTree::originVersionIds($this->tree));

            return true;
        });
    }

    /** @return BelongsToMany<SurveyTemplateVersion, $this> */
    public function origins(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'survey_template_version_origins', 'source_version_id', 'origin_version_id');
    }

    #[\Override]
    public function delete(): ?bool
    {
        throw new LogicException('A published survey template version cannot be deleted.');
    }

    #[\Override]
    protected function incrementOrDecrement($column, $amount, $extra, $method): never
    {
        throw new LogicException('A published survey template version cannot be updated.');
    }

    #[\Override]
    protected function incrementOrDecrementEach(array $columns, array $extra, string $method): never
    {
        throw new LogicException('A published survey template version cannot be updated.');
    }

    #[\Override]
    protected function casts(): array
    {
        return ['number' => 'integer', 'tree' => 'array'];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(SurveyTemplate::class, 'survey_template_id')->withTrashed();
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
