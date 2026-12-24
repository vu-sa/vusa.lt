<?php

namespace App\Models;

use App\Actions\PairTranslatedRecord;
use App\Contracts\ImageMediaOwner;
use App\Enums\PageLayoutEnum;
use App\Models\Traits\HasImageMedia;
use App\Models\Traits\HasPublicSearchMirror;
use App\Models\Traits\LogsModelActivity;
use App\Models\Traits\RetiresPublicUrls;
use App\Services\ContentResolution\ContentPartResolver;
use App\Services\PublicUrlService;
use App\Services\Typesense\SearchText;
use App\Settings\SiteSettings;
use App\Support\PublicCacheTags;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Scout\EngineManager;
use Laravel\Scout\Searchable;
use Spatie\MediaLibrary\MediaCollections\Models\Collections\MediaCollection;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Sitemap\Contracts\Sitemapable;
use Spatie\Sitemap\Tags\Url;

/**
 * @property int $id
 * @property string $title
 * @property string|null $permalink
 * @property string $lang
 * @property int|null $other_lang_id
 * @property int $content_id
 * @property int|null $parent_id
 * @property int $sort_order
 * @property bool $is_active
 * @property array<array-key, mixed>|null $highlights
 * @property string $layout
 * @property bool $show_table_of_contents
 * @property bool $show_title
 * @property bool $show_breadcrumbs
 * @property string|null $meta_description
 * @property int $tenant_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Carbon|null $last_edited_at
 * @property Carbon|null $deleted_at
 * @property-read Collection<int, Activity> $activitiesAsSubject
 * @property-read Collection<int, Page> $children
 * @property-read Content $content
 * @property-read MediaCollection<int, Media> $media
 * @property-read Page|null $otherLanguagePage
 * @property-read Page|null $parent
 * @property-read Collection<int, PublicUrl> $publicUrls
 * @property-read Taggable|null $pivot
 * @property-read Collection<int, Tag> $tags
 * @property-read Tenant $tenant
 *
 * @method static \Database\Factories\PageFactory factory($count = null, $state = [])
 * @method static Builder<static>|Page newModelQuery()
 * @method static Builder<static>|Page newQuery()
 * @method static Builder<static>|Page onlyTrashed()
 * @method static Builder<static>|Page query()
 * @method static Builder<static>|Page withSearchableRelations()
 * @method static Builder<static>|Page withTrashed(bool $withTrashed = true)
 * @method static Builder<static>|Page withoutTrashed()
 *
 * @mixin \Eloquent
 */
#[Unguarded]
class Page extends Model implements ImageMediaOwner, Sitemapable
{
    use HasFactory, HasImageMedia, HasPublicSearchMirror, LogsModelActivity, RetiresPublicUrls, Searchable, SoftDeletes;

    #[\Override]
    protected function casts(): array
    {
        return [
            'updated_at' => 'datetime:Y-m-d H:i:s',
            'created_at' => 'datetime:Y-m-d H:i:s',
            'last_edited_at' => 'datetime:Y-m-d H:i:s',
            'is_active' => 'boolean',
            'highlights' => 'array',
            'show_table_of_contents' => 'boolean',
            'show_title' => 'boolean',
            'show_breadcrumbs' => 'boolean',
        ];
    }

    #[\Override]
    protected static function booted()
    {
        static::saving(function ($page): void {
            // Ensure highlights is limited to 3 items
            if (is_array($page->highlights) && count($page->highlights) > 3) {
                $page->highlights = array_slice($page->highlights, 0, 3);
            }

            // See News::booted() — coerce rather than fail; the request layer validates.
            $page->layout = (PageLayoutEnum::tryFrom((string) $page->layout) ?? PageLayoutEnum::default())->value;
        });

        static::saved(function (Page $page): void {
            $page->flushPublicCaches();

            // A freshly inserted row's `lang` attribute isn't hydrated from the column's DB
            // default until the model is refreshed — guard here rather than in publicUrl(),
            // which trusts an already-persisted, freshly-queried row (true for every other
            // caller, e.g. NormalizePermalinks).
            if (! is_string($page->getAttribute('lang'))) {
                return;
            }

            if (! $page->wasChanged(['permalink', 'tenant_id', 'lang'])) {
                return;
            }

            // A throwaway instance carrying the pre-save attributes, so publicUrl() can compute
            // the URL this page used to have. On a fresh create getOriginal() is empty (Eloquent
            // syncs original before fill() in the constructor), so this resolves to null and no
            // legacy row is written — there is no "old" URL to preserve yet.
            $original = (new self)->setRawAttributes($page->getRawOriginal(), true);
            $oldUrl = $original->publicUrl();
            $newUrl = $page->publicUrl();

            if ($oldUrl === null || $oldUrl === $newUrl) {
                return;
            }

            app(PublicUrlService::class)->recordLegacyUrl($page, $page->lang, $oldUrl);
        });

        static::deleted(fn (Page $page) => $page->flushPublicCaches());

        static::deleting(function (Page $page): void {
            // Drop the surviving counterpart's back-reference so its language switcher
            // stops linking to a page that is no longer public. This page keeps its own
            // pointer, which is what lets the pairing be re-established on restore.
            PairTranslatedRecord::releaseCounterpart($page);

            if ($page->isForceDeleting()) {
                // taggable_id/taggable_type is polymorphic, so no DB-level FK can cascade
                // this side — detach explicitly or the pivot row orphans.
                $page->tags()->detach();
            }
        });

        static::restored(function (Page $page): void {
            PairTranslatedRecord::repair($page);
        });
    }

    protected static function publicSearchMirror(): string
    {
        return PublicPage::class;
    }

    /**
     * Get the highlights, ensuring max 3 items.
     */
    protected function highlights(): Attribute
    {
        return Attribute::make(get: function ($value) {
            $highlights = is_string($value) ? json_decode($value, true) : $value;
            if (! is_array($highlights)) {
                return [];
            }

            return array_slice(array_filter($highlights), 0, 3);
        });
    }

    private function flushPublicCaches(): void
    {
        $tags = PublicCacheTags::pagesOf($this);

        if ($this->other_lang_id !== null) {
            $otherTenant = $this->otherLanguagePage()->value('tenant_id');
            if ($otherTenant !== null && $otherTenant !== $this->tenant_id) {
                $tags = [
                    ...$tags,
                    ...PublicCacheTags::pagesOf((new self)->forceFill(['tenant_id' => $otherTenant])),
                ];
            }
        }

        // After commit, so a request during the save cannot refill the cache with the old page.
        DB::afterCommit(function () use ($tags): void {
            Cache::tags(array_unique($tags))->flush();
            Cache::tags([ContentPartResolver::CACHE_TAG])->flush();
            SiteSettings::forgetCachedPrivacyPageUrls();
        });
    }

    /**
     * Mark the content as edited now.
     */
    public function markAsEdited(): void
    {
        $this->update(['last_edited_at' => now()]);
    }

    public function registerMediaCollections(): void
    {
        $this->registerImageCollection('featured_image');
    }

    public function afterImageMediaChanged(string $collection): void
    {
        $this->touch();
    }

    public function imageCacheColumns(): array
    {
        return Schema::hasColumn('pages', 'featured_image')
            ? ['featured_image' => ['url' => 'featured_image', 'conversion' => 'large']]
            : [];
    }

    public function legacyImageColumns(): array
    {
        return [
            'featured_image' => ['url' => 'featured_image'],
        ];
    }

    public function getFeaturedImageUrl(): ?string
    {
        $url = $this->imageData('featured_image')['url'] ?? null;

        if ($url === null) {
            return null;
        }

        return str_starts_with($url, 'http') ? $url : url($url);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function otherLanguagePage(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'other_lang_id');
    }

    // Keep backwards compatibility
    public function getOtherLanguage()
    {
        return $this->otherLanguagePage;
    }

    public function publicTranslation(): ?self
    {
        $other = $this->otherLanguagePage;

        return $other !== null && ! $other->trashed() && $other->is_active && filled($other->permalink)
            ? $other
            : null;
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'parent_id');
    }

    /** @return HasMany<Page, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(Page::class, 'parent_id')->orderBy('sort_order');
    }

    /**
     * Ancestor chain from the root down to (not including) this page, for breadcrumbs.
     * Walked one hop at a time rather than a recursive relation — ValidPageParent caps
     * every chain at 3 levels, so this is at most two extra queries.
     *
     * @return list<Page>
     */
    public function ancestors(): array
    {
        $chain = [];
        $node = $this->parent;

        while ($node !== null) {
            if ($node->is_active) {
                $chain[] = $node;
            }
            $node = $node->parent;
        }

        return array_reverse($chain);
    }

    /**
     * Ids of every descendant in this page's subtree, trashed ones included. Used by
     * ValidPageParent to reject a candidate parent that would create a cycle.
     *
     * Walked iteratively, mirroring Navigation::descendantIds() — a recursive relation
     * would N+1 one query per level instead of one query per subtree layer.
     *
     * @return list<int>
     */
    public function descendantIds(): array
    {
        $ids = [];
        $frontier = [$this->id];

        while (true) {
            $children = static::withTrashed()
                ->whereIn('parent_id', $frontier)
                ->whereNotIn('id', [...$ids, $this->id])
                ->pluck('id')
                ->all();

            if ($children === []) {
                return $ids;
            }

            $ids = array_merge($ids, $children);
            $frontier = $children;
        }
    }

    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable')->using(Taggable::class);
    }

    /** @return BelongsTo<Content, $this> */
    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class);
    }

    /** @return MorphMany<PublicUrl, $this> */
    public function publicUrls(): MorphMany
    {
        return $this->morphMany(PublicUrl::class, 'urlable')->latest();
    }

    /**
     * The page's current canonical URL, built directly from its permalink + tenant — no
     * public_urls lookup needed. Null when the page has no permalink yet.
     */
    public function publicUrl(): ?string
    {
        if (blank($this->permalink)) {
            return null;
        }

        $subdomain = $this->tenant_id === Tenant::main()?->id ? 'www' : $this->tenant->alias;

        return route('page', [
            'subdomain' => $subdomain,
            'lang' => $this->lang,
            'permalink' => $this->permalink,
        ]);
    }

    #[Scope]
    protected function withSearchableRelations(Builder $query): void
    {
        $query->with(['tenant', 'tags', 'content.parts']);
    }

    /**
     * No return type declared: matches Searchable::makeAllSearchableUsing()'s own signature
     * exactly. PublicPage re-declares `use Searchable;` on its own class body, which flattens
     * the trait's method back in as PublicPage's own — an incompatible signature here (e.g. a
     * declared return type the trait doesn't have) makes that redeclaration a fatal LSP error.
     *
     * @param  Builder<Page>  $query
     * @return Builder<Page>
     */
    protected function makeAllSearchableUsing(Builder $query)
    {
        return $query->withSearchableRelations();
    }

    public function toSearchableArray(): array
    {
        return [
            ...SearchText::forModel($this),
            'id' => (string) $this->id,
            'title' => $this->title,
            'permalink' => $this->permalink,
            'meta_description' => $this->meta_description,
            'lang' => $this->lang,
            'tenant_id' => $this->tenant_id,
            'tenant_ids' => [$this->tenant_id],
            'tenant_name' => $this->tenant->fullname,
            'tenant_shortname' => $this->tenant->shortname,
            'tag_names' => $this->tags->map(fn ($tag) => $tag->getTranslation('name', $this->lang) ?? $tag->name)->filter()->values()->all(),
            'is_active' => (bool) $this->is_active,
            'created_at' => $this->created_at->timestamp,
            ...($this instanceof PublicPage ? [] : ['updated_at' => $this->updated_at->timestamp]),
        ];
    }

    /**
     * Determine if the model should be searchable.
     *
     * This is the admin index (used by admin search and the other-language picker) and
     * therefore covers everything non-trashed, including inactive pages.
     * Public-facing gating lives in PublicPage::shouldBeSearchable().
     */
    public function shouldBeSearchable(): bool
    {
        return ! $this->trashed();
    }

    /**
     * Get the engine used to index the model.
     * Pages should use Typesense for public search.
     */
    public function searchableUsing()
    {
        return app(EngineManager::class)->engine('typesense');
    }

    public function toSitemapTag(): Url
    {
        $sitemapUrl = Url::create($this->publicUrl() ?? '/'.$this->permalink)
            ->setLastModificationDate($this->last_edited_at ?? $this->updated_at)
            ->setPriority(0.7)
            ->setChangeFrequency(Url::CHANGE_FREQUENCY_MONTHLY);

        // Add featured image if available
        if ($imageUrl = $this->getFeaturedImageUrl()) {
            $sitemapUrl->addImage($imageUrl, $this->title);
        }

        // Add alternate language links if available
        $other = $this->publicTranslation();
        if ($other !== null && ($url = $other->publicUrl()) !== null) {
            $sitemapUrl->addAlternate($url, $other->lang);
        }

        return $sitemapUrl;
    }
}
