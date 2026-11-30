<?php

namespace App\Models;

use App\Models\Traits\HasTranslations;
use Database\Factories\EmblemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $alias
 * @property array|string $name
 * @property array|string $description
 * @property array|string|null $hung_line
 * @property int|null $tenant_id
 * @property int|null $used_from
 * @property int|null $used_until
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read array $translatable_columns_from
 * @property-read Tenant|null $tenant
 * @property-read mixed $translations
 *
 * @method static \Database\Factories\EmblemFactory factory($count = null, $state = [])
 * @method static Builder<static>|Emblem newModelQuery()
 * @method static Builder<static>|Emblem newQuery()
 * @method static Builder<static>|Emblem query()
 * @method static Builder<static>|Emblem whereJsonContainsLocale(string $column, string $locale, ?mixed $value, string $operand = '=')
 * @method static Builder<static>|Emblem whereJsonContainsLocales(string $column, array $locales, ?mixed $value, string $operand = '=')
 * @method static Builder<static>|Emblem whereLocale(string $column, string $locale)
 * @method static Builder<static>|Emblem whereLocales(string $column, array $locales)
 * @method static Builder<static>|Emblem whereTranslationLike(array|string $columns, string $search, ?array $locales = null)
 *
 * @mixin \Eloquent
 */
#[Fillable(['alias', 'name', 'description', 'hung_line', 'tenant_id', 'used_from', 'used_until'])]
class Emblem extends Model
{
    /** @use HasFactory<EmblemFactory> */
    use HasFactory;

    use HasTranslations;

    public $translatable = ['name', 'description', 'hung_line'];

    #[\Override]
    protected function casts(): array
    {
        return [
            'used_from' => 'integer',
            'used_until' => 'integer',
        ];
    }

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
