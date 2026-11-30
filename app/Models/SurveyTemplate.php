<?php

namespace App\Models;

use App\Enums\SurveyTemplateKind;
use App\Models\Traits\HasTranslations;
use App\Support\Surveys\SurveyTree;
use Database\Factories\SurveyTemplateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use LogicException;

/**
 * @property string $id
 * @property int|null $tenant_id
 * @property string|null $created_by_id
 * @property SurveyTemplateKind $kind
 * @property string $name
 * @property string|null $category
 * @property bool $is_active
 * @property int $revision
 * @property array<string, mixed> $draft
 *
 * @method static SurveyTemplateFactory factory($count = null, $state = [])
 */
#[Fillable(['tenant_id', 'kind', 'name', 'category', 'is_active'])]
class SurveyTemplate extends Model
{
    use HasFactory, HasUlids, SoftDeletes;
    use HasTranslations {
        setAttribute as private setTranslatedAttribute;
    }

    protected $attributes = ['draft' => '{"settings":null,"sections":[]}', 'revision' => 0, 'is_active' => true];

    public $translatable = ['name', 'category'];

    protected static function booted(): void
    {
        static::creating(function (self $template): void {
            if ($template->kind === SurveyTemplateKind::Survey && $template->draft['settings'] === null) {
                $template->draft = SurveyTree::fromArray(['settings' => [], 'sections' => $template->draft['sections']])->toArray();
            }
        });
    }

    #[\Override]
    public function setAttribute($key, $value): static
    {
        if ($key === 'kind' && $this->exists && ($value instanceof SurveyTemplateKind ? $value->value : $value) !== $this->getRawOriginal('kind')) {
            throw new LogicException('A survey template cannot change kind.');
        }

        return $key === 'category' && $value === null
            ? parent::setAttribute($key, null)
            : $this->setTranslatedAttribute($key, $value);
    }

    #[\Override]
    protected function casts(): array
    {
        return ['kind' => SurveyTemplateKind::class, 'is_active' => 'boolean', 'revision' => 'integer', 'draft' => 'array'];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(SurveyTemplateVersion::class);
    }

    public function latestVersion(): HasOne
    {
        return $this->hasOne(SurveyTemplateVersion::class)->ofMany('number', 'max');
    }

    #[Scope]
    protected function availableTo(Builder $query, ?int $tenantId): Builder
    {
        return $query->where('is_active', true)
            ->where(fn (Builder $scope) => $scope->whereNull('tenant_id')->orWhere('tenant_id', $tenantId));
    }
}
