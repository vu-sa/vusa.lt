<?php

namespace App\Models;

use App\Contracts\GuardsForceDelete;
use App\Enums\SurveyTemplateKind;
use App\Models\Traits\HasTranslations;
use App\Models\Traits\LogsModelActivity;
use App\Services\Surveys\SurveyTemplateUsage;
use App\Support\Surveys\SurveyTree;
use Database\Factories\SurveyTemplateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * @property string $id
 * @property int|null $tenant_id
 * @property string|null $created_by_id
 * @property SurveyTemplateKind $kind
 * @property array<string, string>|string|null $name
 * @property array<string, string>|string|null $category
 * @property bool $is_active
 * @property int $revision
 * @property array<string, mixed> $draft
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Collection<int, Activity> $activitiesAsSubject
 * @property-read User|null $createdBy
 * @property-read Collection<int, SurveyTemplateVersion> $draftOrigins
 * @property-read SurveyTemplateVersion|null $latestVersion
 * @property-read Tenant|null $tenant
 * @property-read Collection<int, SurveyTemplateVersion> $versions
 *
 * @method static Builder<static>|SurveyTemplate availableTo(?int $tenantId)
 * @method static SurveyTemplateFactory factory($count = null, $state = [])
 * @method static Builder<static>|SurveyTemplate newModelQuery()
 * @method static Builder<static>|SurveyTemplate newQuery()
 * @method static Builder<static>|SurveyTemplate onlyTrashed()
 * @method static Builder<static>|SurveyTemplate query()
 * @method static Builder<static>|SurveyTemplate withTrashed(bool $withTrashed = true)
 * @method static Builder<static>|SurveyTemplate withoutTrashed()
 *
 * @mixin \Eloquent
 */
#[Fillable(['tenant_id', 'kind', 'name', 'category', 'is_active'])]
class SurveyTemplate extends Model implements GuardsForceDelete
{
    use HasFactory, HasUlids, LogsModelActivity, SoftDeletes;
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
    public function save(array $options = []): bool
    {
        if ($this->exists && ! $this->isDirty('draft')) {
            return parent::save($options);
        }

        return $this->getConnection()->transaction(function () use ($options): bool {
            if (! parent::save($options)) {
                return false;
            }

            $this->draftOrigins()->sync(SurveyTree::originVersionIds($this->draft));

            return true;
        });
    }

    /** @return BelongsToMany<SurveyTemplateVersion, $this> */
    public function draftOrigins(): BelongsToMany
    {
        return $this->belongsToMany(SurveyTemplateVersion::class, 'survey_template_draft_origins', 'survey_template_id', 'origin_version_id');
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

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** @return BelongsTo<User, $this> */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<SurveyTemplateVersion, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(SurveyTemplateVersion::class);
    }

    /** @return HasOne<SurveyTemplateVersion, $this> */
    public function latestVersion(): HasOne
    {
        return $this->hasOne(SurveyTemplateVersion::class)->ofMany('number', 'max');
    }

    public function forceDeleteBlockedReason(): ?string
    {
        return app(SurveyTemplateUsage::class)->isUsed($this)
            ? __('surveys.flash.template_in_use')
            : null;
    }

    #[Scope]
    protected function availableTo(Builder $query, ?int $tenantId): Builder
    {
        return $query->where('is_active', true)
            ->where(fn (Builder $scope) => $scope->whereNull('tenant_id')->orWhere('tenant_id', $tenantId));
    }
}
