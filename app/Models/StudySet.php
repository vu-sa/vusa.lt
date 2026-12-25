<?php

namespace App\Models;

use App\Models\Traits\HasTranslations;
use App\Models\Traits\LogsModelActivity;
use Database\Factories\StudySetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property string $id
 * @property array|string $name
 * @property array|string|null $description
 * @property int $order
 * @property bool $is_visible
 * @property int $tenant_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Collection<int, Activity> $activitiesAsSubject
 * @property-read Collection<int, StudySetCourse> $courses
 * @property-read array $translatable_columns_from
 * @property-read Collection<int, LecturerReview> $reviews
 * @property-read Tenant $tenant
 * @property-read mixed $total_credits
 * @property-read mixed $translations
 *
 * @method static \Database\Factories\StudySetFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StudySet newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StudySet newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StudySet onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StudySet query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StudySet whereJsonContainsLocale(string $column, string $locale, ?mixed $value, string $operand = '=')
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StudySet whereJsonContainsLocales(string $column, array $locales, ?mixed $value, string $operand = '=')
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StudySet whereLocale(string $column, string $locale)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StudySet whereLocales(string $column, array $locales)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StudySet whereTranslationLike(array|string $columns, string $search, ?array $locales = null)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StudySet withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StudySet withoutTrashed()
 *
 * @mixin \Eloquent
 */
#[Fillable([
    'name',
    'description',
    'order',
    'is_visible',
    'tenant_id',
])]
class StudySet extends Model
{
    /** @use HasFactory<StudySetFactory> */
    use HasFactory, HasTranslations, HasUlids, LogsModelActivity, SoftDeletes;

    public $translatable = ['name', 'description'];

    public function getActivitylogOptions(): LogOptions
    {
        // Raw values keep both languages, so an English-only edit is logged too.
        return $this->defaultActivitylogOptions()->useAttributeRawValues($this->translatable);
    }

    #[\Override]
    protected function casts(): array
    {
        return [
            'is_visible' => 'boolean',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** @return HasMany<StudySetCourse, $this> */
    public function courses(): HasMany
    {
        return $this->hasMany(StudySetCourse::class);
    }

    /** @return HasManyThrough<LecturerReview, StudySetCourse, $this> */
    public function reviews(): HasManyThrough
    {
        return $this->hasManyThrough(LecturerReview::class, StudySetCourse::class);
    }

    protected function totalCredits(): Attribute
    {
        return Attribute::make(get: fn () => $this->courses->sum('credits'));
    }
}
