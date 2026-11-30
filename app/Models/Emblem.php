<?php

namespace App\Models;

use App\Models\Traits\HasTranslations;
use Database\Factories\EmblemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $alias
 * @property array|string $name
 * @property array|string $description
 * @property array|string|null $hung_line
 * @property int|null $tenant_id
 * @property int|null $used_from
 * @property int|null $used_until
 *
 * @method static Builder<static> query()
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
