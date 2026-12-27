<?php

namespace App\Models;

use App\Enums\LearningStepArea;
use App\Enums\LearningStepKind;
use App\Models\Traits\HasTranslations;
use App\Models\Traits\LogsModelActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property string $id
 * @property string|null $key
 * @property bool $is_system
 * @property LearningStepKind $kind
 * @property LearningStepArea $area
 * @property array|string|null $title
 * @property array|string|null $description
 * @property array|string|null $action_label
 * @property array|string|null $action_url
 * @property int $order
 * @property bool $is_active
 * @property Carbon|null $reviewed_at
 * @property string|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Activity> $activitiesAsSubject
 * @property-read Collection<int, LearningAudience> $audiences
 * @property-read User|null $createdBy
 * @property-read array $translatable_columns_from
 * @property-read Collection<int, LearningProgress> $progress
 * @property-read mixed $translations
 *
 * @method static Builder<static>|LearningStep active()
 * @method static \Database\Factories\LearningStepFactory factory($count = null, $state = [])
 * @method static Builder<static>|LearningStep newModelQuery()
 * @method static Builder<static>|LearningStep newQuery()
 * @method static Builder<static>|LearningStep ordered()
 * @method static Builder<static>|LearningStep query()
 * @method static Builder<static>|LearningStep whereJsonContainsLocale(string $column, string $locale, ?mixed $value, string $operand = '=')
 * @method static Builder<static>|LearningStep whereJsonContainsLocales(string $column, array $locales, ?mixed $value, string $operand = '=')
 * @method static Builder<static>|LearningStep whereLocale(string $column, string $locale)
 * @method static Builder<static>|LearningStep whereLocales(string $column, array $locales)
 * @method static Builder<static>|LearningStep whereTranslationLike(array|string $columns, string $search, ?array $locales = null)
 *
 * @mixin \Eloquent
 */
#[Fillable(['key', 'is_system', 'kind', 'area', 'title', 'description', 'action_label', 'action_url', 'order', 'is_active', 'reviewed_at', 'created_by'])]
class LearningStep extends Model
{
    use HasFactory, HasTranslations, HasUlids, LogsModelActivity;

    protected static function booted(): void
    {
        static::deleting(function (self $item): void {
            $item->audiences()->get()->each->delete();
            $item->progress()->delete();
        });
    }

    #[\Override]
    protected $attributes = ['area' => 'representation'];

    public $translatable = ['title', 'description', 'action_label', 'action_url'];

    public function getActivitylogOptions(): LogOptions
    {
        // Raw values keep both languages, so an English-only edit is logged too.
        return $this->defaultActivitylogOptions()->useAttributeRawValues($this->translatable)->logExcept(['order', 'reviewed_at']);
    }

    /** @return list<string> */
    protected function sanitizedHtmlTranslations(): array
    {
        return ['description'];
    }

    /** @return MorphMany<LearningProgress, $this> */
    public function progress(): MorphMany
    {
        return $this->morphMany(LearningProgress::class, 'progressable');
    }

    /** @return MorphMany<LearningAudience, $this> */
    public function audiences(): MorphMany
    {
        return $this->morphMany(LearningAudience::class, 'audienceable')->orderBy('order')->orderBy('id');
    }

    /** @return BelongsTo<User, $this> */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    protected function casts(): array
    {
        return ['kind' => LearningStepKind::class, 'area' => LearningStepArea::class, 'is_system' => 'boolean', 'is_active' => 'boolean', 'reviewed_at' => 'datetime', 'order' => 'integer'];
    }

    /** @param Builder<static> $query */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /** @param Builder<static> $query */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('order')->orderBy('id');
    }
}
