<?php

namespace App\Models;

use App\Models\Traits\HasTranslations;
use App\Models\Traits\LogsModelActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property int $id
 * @property array|string $name
 * @property string $slug
 * @property array|string|null $description
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Collection<int, Activity> $activitiesAsSubject
 * @property-read array $translatable_columns_from
 * @property-read Collection<int, Problem> $problems
 * @property-read mixed $translations
 *
 * @method static \Database\Factories\ProblemCategoryFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProblemCategory newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProblemCategory newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProblemCategory query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProblemCategory whereJsonContainsLocale(string $column, string $locale, ?mixed $value, string $operand = '=')
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProblemCategory whereJsonContainsLocales(string $column, array $locales, ?mixed $value, string $operand = '=')
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProblemCategory whereLocale(string $column, string $locale)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProblemCategory whereLocales(string $column, array $locales)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProblemCategory whereTranslationLike(array|string $columns, string $search, ?array $locales = null)
 *
 * @mixin \Eloquent
 */
#[Fillable(['name', 'slug', 'description'])]
class ProblemCategory extends Model
{
    use HasFactory, HasTranslations, LogsModelActivity;

    public array $translatable = ['name', 'description'];

    public function getActivitylogOptions(): LogOptions
    {
        return $this->defaultActivitylogOptions()->useAttributeRawValues($this->translatable);
    }

    /**
     * @return BelongsToMany<Problem, $this>
     */
    public function problems(): BelongsToMany
    {
        return $this->belongsToMany(Problem::class);
    }
}
