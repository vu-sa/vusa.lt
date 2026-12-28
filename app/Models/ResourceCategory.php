<?php

namespace App\Models;

use App\Models\Traits\HasTranslations;
use App\Models\Traits\LogsModelActivity;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Laravel\Scout\Searchable;
use Spatie\Activitylog\Support\LogOptions;
use Staudenmeir\EloquentHasManyDeep\HasManyDeep;
use Staudenmeir\EloquentHasManyDeep\HasRelationships;

/**
 * @property int $id
 * @property array|string $name
 * @property array|string|null $description
 * @property string|null $icon
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Collection<int, Activity> $activitiesAsSubject
 * @property-read array $translatable_columns_from
 * @property-read Collection<int, \App\Models\Resource> $resources
 * @property-read Collection<int, Tenant> $tenant
 * @property-read Collection<int, Tenant> $tenants
 * @property-read mixed $translations
 * @property-read int|null $tenant_count
 * @property-read int|null $tenants_count
 *
 * @method static \Database\Factories\ResourceCategoryFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ResourceCategory newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ResourceCategory newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ResourceCategory query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ResourceCategory whereJsonContainsLocale(string $column, string $locale, ?mixed $value, string $operand = '=')
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ResourceCategory whereJsonContainsLocales(string $column, array $locales, ?mixed $value, string $operand = '=')
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ResourceCategory whereLocale(string $column, string $locale)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ResourceCategory whereLocales(string $column, array $locales)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ResourceCategory whereTranslationLike(array|string $columns, string $search, ?array $locales = null)
 *
 * @mixin \Eloquent
 */
#[Unguarded]
class ResourceCategory extends Model
{
    use HasFactory, HasRelationships, HasTranslations, LogsModelActivity, Searchable;

    public $translatable = ['name', 'description'];

    public function getActivitylogOptions(): LogOptions
    {
        return $this->defaultActivitylogOptions()->useAttributeRawValues($this->translatable);
    }

    public function resources(): HasMany
    {
        return $this->hasMany(Resource::class);
    }

    public function tenant(): HasManyDeep
    {
        return $this->hasManyDeep(Tenant::class, [Resource::class]);
    }

    public function tenants(): HasManyDeep
    {
        return $this->hasManyDeepFromRelations($this->resources(), (new Resource)->tenant());
    }

    public function toSearchableArray(): array
    {
        return [
            'name->'.app()->getLocale() => $this->getTranslation('name', app()->getLocale()),
            'description->'.app()->getLocale() => $this->getTranslation('description', app()->getLocale()),
        ];
    }
}
