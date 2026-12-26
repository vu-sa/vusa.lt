<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property int $tenant_id
 * @property int $content_id
 * @property string $locale
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Content $content
 * @property-read Tenant $tenant
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static>|TenantHomepageContent newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|TenantHomepageContent newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|TenantHomepageContent query()
 *
 * @mixin \Eloquent
 */
#[Fillable(['content_id', 'locale'])]
class TenantHomepageContent extends Model
{
    #[\Override]
    protected static function booted(): void
    {
        static::saved(function (self $homepageContent): void {
            $homepageContent->forgetCachedHomepage();
        });

        static::deleted(function (self $homepageContent): void {
            $homepageContent->forgetCachedHomepage();
        });
    }

    private function forgetCachedHomepage(): void
    {
        // Other tenants and locales cache fallbacks to this row, so flush the whole tag after commit.
        DB::afterCommit(static fn () => Cache::tags(['homepage'])->flush());
    }

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
