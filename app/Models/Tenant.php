<?php

namespace App\Models;

use App\Enums\LocaleEnum;
use App\Enums\TenantType;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Traits\LogsModelActivity;
use App\Services\InstitutionRelationService;
use App\Settings\SiteSettings;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Laravel\Scout\Searchable;
use Staudenmeir\EloquentHasManyDeep\HasManyDeep;
use Staudenmeir\EloquentHasManyDeep\HasRelationships;

/**
 * @property int $id
 * @property TenantType|null $type
 * @property string $fullname
 * @property string $shortname
 * @property string $alias
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $address
 * @property string|null $shortname_vu
 * @property string|null $primary_institution_id
 * @property bool $goals_enabled
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Activity> $activitiesAsSubject
 * @property-read Collection<int, Banner> $banners
 * @property-read Collection<int, Calendar> $calendar
 * @property-read Collection<int, Duty> $duties
 * @property-read Collection<int, TenantHomepageContent> $homepageContents
 * @property-read Collection<int, Institution> $institutions
 * @property-read Collection<int, News> $news
 * @property-read Collection<int, Page> $pages
 * @property-read Institution|null $primary_institution
 * @property-read Collection<int, QuickLink> $quickLinks
 * @property-read Collection<int, Reservation> $reservations
 * @property-read Collection<int, \App\Models\Resource> $resources
 * @property-read Collection<int, StudySet> $studySets
 * @property-read Collection<int, User> $users
 * @property-read int|null $users_count
 * @property-read int|null $reservations_count
 *
 * @method static \Database\Factories\TenantFactory factory($count = null, $state = [])
 * @method static Builder<static>|Tenant newModelQuery()
 * @method static Builder<static>|Tenant newQuery()
 * @method static Builder<static>|Tenant query()
 * @method static Builder<static>|Tenant representational()
 *
 * @mixin \Eloquent
 */
#[Unguarded]
class Tenant extends Model
{
    use HasFactory, HasRelationships, LogsModelActivity, Searchable;

    private const string MAIN_CACHE_KEY = 'tenant:main';

    private const string ALL_CACHE_KEY = 'tenant:all';

    /** The alias is the public subdomain, so it must be a valid DNS label. */
    public const string ALIAS_PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    #[\Override]
    protected function casts(): array
    {
        return [
            'type' => TenantType::class,
            'goals_enabled' => 'boolean',
        ];
    }

    #[\Override]
    protected static function booted()
    {
        static::saved(function (Tenant $tenant): void {
            foreach (LocaleEnum::cases() as $locale) {
                Cache::tags(['homepage'])->forget("homepage_content_{$tenant->id}_{$locale->value}");
            }

            $tenant->forgetLookupCaches();

            // Cross-tenant type links pair pagrindinis with padaliniai.
            if ($tenant->wasChanged('type')) {
                InstitutionRelationService::flush();
            }
        });

        static::deleted(fn (Tenant $tenant) => $tenant->forgetLookupCaches());
    }

    /**
     * The single VU SA central-office tenant.
     *
     * Memoized per request (and cached across them) because `Page::publicUrl()` and
     * `News::publicUrl()` call it once per item in listings.
     */
    public static function main(): ?self
    {
        return Cache::memo()->rememberForever(self::MAIN_CACHE_KEY,
            fn () => static::query()->where('type', TenantType::Pagrindinis)->first());
    }

    /**
     * Every tenant, for permission resolution. A fresh collection each call; the models are
     * shared within the request.
     *
     * @return Collection<int, Tenant>
     */
    public static function allCached(): Collection
    {
        return new Collection(Cache::memo()->rememberForever(self::ALL_CACHE_KEY, fn () => static::all())->all());
    }

    /**
     * The tenant a public request's host resolves to, looked up on every public page.
     */
    public static function forAlias(string $alias): ?self
    {
        return Cache::memo()->rememberForever(self::aliasCacheKey($alias),
            fn () => static::query()->where('alias', $alias)->first());
    }

    private static function aliasCacheKey(string $alias): string
    {
        return "tenant:alias:{$alias}";
    }

    private function forgetLookupCaches(): void
    {
        $cache = Cache::memo();

        $cache->forget(HandleInertiaRequests::TENANTS_CACHE_KEY);
        $cache->forget(self::MAIN_CACHE_KEY);
        $cache->forget(self::ALL_CACHE_KEY);
        $cache->forget(self::aliasCacheKey((string) $this->alias));

        if ($this->wasChanged('alias') && is_string($this->getOriginal('alias'))) {
            $cache->forget(self::aliasCacheKey($this->getOriginal('alias')));
        }

        // The privacy page URL carries its tenant's subdomain.
        SiteSettings::forgetCachedPrivacyPageUrls();
    }

    /**
     * Tenants that take part in student representation — everything except PKP.
     *
     * @param  Builder<static>  $query
     */
    public function scopeRepresentational($query): void
    {
        $query->whereIn('type', TenantType::representationalValues());
    }

    /**
     * Whether this tenant is the central office.
     */
    public function isMain(): bool
    {
        return $this->type === TenantType::Pagrindinis;
    }

    /** Records the database would delete along with the tenant instead of refusing, trashed ones included. */
    public function ownsCascadingRecords(): bool
    {
        return array_any(
            ['forms', 'goals', 'knowledge_items', 'knowledge_sections', 'mailing_lists', 'problems', 'study_sets'],
            fn (string $table): bool => DB::table($table)->where('tenant_id', $this->id)->exists(),
        );
    }

    public function banners(): HasMany
    {
        return $this->hasMany(Banner::class);
    }

    public function calendar(): HasMany
    {
        return $this->hasMany(Calendar::class);
    }

    public function duties(): HasManyThrough
    {
        return $this->hasManyThrough(Duty::class, Institution::class, 'tenant_id', 'institution_id');
    }

    public function institutions(): HasMany
    {
        return $this->hasMany(Institution::class);
    }

    public function news(): HasMany
    {
        return $this->hasMany(News::class);
    }

    public function pages(): HasMany
    {
        return $this->hasMany(Page::class);
    }

    public function quickLinks(): HasMany
    {
        return $this->hasMany(QuickLink::class);
    }

    public function resources(): HasMany
    {
        return $this->hasMany(Resource::class);
    }

    public function studySets(): HasMany
    {
        return $this->hasMany(StudySet::class);
    }

    public function users(): HasManyDeep
    {
        return $this->hasManyDeepFromRelations($this->institutions(), (new Institution)->duties(), (new Duty)->current_users());
    }

    public function reservations(): HasManyDeep
    {
        return $this->hasManyDeepFromRelations($this->users(), (new User)->reservations());
    }

    public function tenant()
    {
        return $this;
    }

    public function primary_institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class, 'primary_institution_id');
    }

    /**
     * @return HasMany<TenantHomepageContent, $this>
     */
    public function homepageContents(): HasMany
    {
        return $this->hasMany(TenantHomepageContent::class);
    }

    /**
     * The subdomain this tenant's public site is served from.
     *
     * Subdomain and alias are the same except for the main tenant, whose 'vusa' alias is
     * served from 'www'.
     */
    public function subdomain(): string
    {
        return $this->alias === 'vusa' ? 'www' : $this->alias;
    }

    /**
     * The fully qualified host of this tenant's public site, e.g. 'mif.vusa.lt'.
     *
     * The apex is derived from app.url the same way the public routes do
     * (see routes/web.php), so local ('vusa.test') and production ('vusa.lt') both work.
     * Used to scope analytics to a single tenant, since Umami records the hostname on
     * every event.
     */
    public function publicHostname(): string
    {
        $apex = explode('.', parse_url(config('app.url'), PHP_URL_HOST) ?: '', 2)[1] ?? '';

        return $this->subdomain().'.'.$apex;
    }
}
