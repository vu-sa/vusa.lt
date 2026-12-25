<?php

namespace App\Models;

use App\Models\Traits\HasTranslations;
use App\Models\Traits\LogsModelActivity;
use Database\Factories\LecturerReviewFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property string $id
 * @property string $study_set_course_id
 * @property array|string $lecturer
 * @property array|string $comment
 * @property bool $is_visible
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Collection<int, Activity> $activitiesAsSubject
 * @property-read StudySetCourse $course
 * @property-read array $translatable_columns_from
 * @property-read mixed $translations
 *
 * @method static \Database\Factories\LecturerReviewFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|LecturerReview newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|LecturerReview newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|LecturerReview query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|LecturerReview whereJsonContainsLocale(string $column, string $locale, ?mixed $value, string $operand = '=')
 * @method static \Illuminate\Database\Eloquent\Builder<static>|LecturerReview whereJsonContainsLocales(string $column, array $locales, ?mixed $value, string $operand = '=')
 * @method static \Illuminate\Database\Eloquent\Builder<static>|LecturerReview whereLocale(string $column, string $locale)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|LecturerReview whereLocales(string $column, array $locales)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|LecturerReview whereTranslationLike(array|string $columns, string $search, ?array $locales = null)
 *
 * @mixin \Eloquent
 */
#[Fillable([
    'study_set_course_id',
    'lecturer',
    'comment',
    'is_visible',
])]
class LecturerReview extends Model
{
    /** @use HasFactory<LecturerReviewFactory> */
    use HasFactory, HasTranslations, HasUlids, LogsModelActivity;

    public $translatable = ['lecturer', 'comment'];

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

    public function course(): BelongsTo
    {
        return $this->belongsTo(StudySetCourse::class, 'study_set_course_id');
    }
}
