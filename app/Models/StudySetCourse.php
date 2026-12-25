<?php

namespace App\Models;

use App\Models\Traits\HasTranslations;
use App\Models\Traits\LogsModelActivity;
use Database\Factories\StudySetCourseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property string $id
 * @property string $study_set_id
 * @property array|string $name
 * @property int $order
 * @property string $semester
 * @property int $credits
 * @property bool $is_visible
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Collection<int, Activity> $activitiesAsSubject
 * @property-read array $translatable_columns_from
 * @property-read Collection<int, LecturerReview> $reviews
 * @property-read StudySet|null $studySet
 * @property-read mixed $translations
 *
 * @method static \Database\Factories\StudySetCourseFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StudySetCourse newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StudySetCourse newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StudySetCourse query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StudySetCourse whereJsonContainsLocale(string $column, string $locale, ?mixed $value, string $operand = '=')
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StudySetCourse whereJsonContainsLocales(string $column, array $locales, ?mixed $value, string $operand = '=')
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StudySetCourse whereLocale(string $column, string $locale)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StudySetCourse whereLocales(string $column, array $locales)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StudySetCourse whereTranslationLike(array|string $columns, string $search, ?array $locales = null)
 *
 * @mixin \Eloquent
 */
#[Fillable([
    'study_set_id',
    'name',
    'order',
    'semester',
    'credits',
    'is_visible',
])]
class StudySetCourse extends Model
{
    /** @use HasFactory<StudySetCourseFactory> */
    use HasFactory, HasTranslations, HasUlids, LogsModelActivity;

    public $translatable = ['name'];

    public function getActivitylogOptions(): LogOptions
    {
        // Raw values keep both languages, so an English-only edit is logged too.
        return $this->defaultActivitylogOptions()->useAttributeRawValues($this->translatable)
            // Adding or moving one row renumbers the rest, which would bury the real change.
            ->dontLogIfAttributesChangedOnly([...config('activitylog.default_except_attributes', []), 'order']);
    }

    #[\Override]
    protected function casts(): array
    {
        return [
            'is_visible' => 'boolean',
        ];
    }

    public function studySet(): BelongsTo
    {
        return $this->belongsTo(StudySet::class);
    }

    /** @return HasMany<LecturerReview, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(LecturerReview::class);
    }
}
