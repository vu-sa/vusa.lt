<?php

namespace App\Models;

use App\Actions\PairTranslatedRecord;
use App\Contracts\ImageMediaOwner;
use App\Feed\FeedHtml;
use App\Feed\FeedItem;
use App\Models\Traits\HasImageMedia;
use App\Models\Traits\HasPublicSearchMirror;
use App\Models\Traits\LogsModelActivity;
use App\Models\Traits\RetiresPublicUrls;
use App\Services\ContentResolution\ContentPartResolver;
use App\Services\HtmlSanitizerService;
use App\Services\PublicUrlService;
use App\Services\Typesense\SearchText;
use App\Support\LocalizedRouteSlugs;
use App\Support\Media\ImageData;
use App\Support\PublicCacheTags;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Laravel\Scout\EngineManager;
use Laravel\Scout\Searchable;
use Spatie\Feed\Feedable;
use Spatie\MediaLibrary\MediaCollections\Models\Collections\MediaCollection;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\SchemaOrg\NewsArticle;
use Spatie\SchemaOrg\Organization;
use Spatie\Sitemap\Contracts\Sitemapable;
use Spatie\Sitemap\Tags\Url;

/**
 * @property int $id
 * @property string $title
 * @property string|null $permalink
 * @property string|null $short
 * @property string $lang
 * @property int|null $other_lang_id
 * @property int $content_id
 * @property int $important
 * @property int $tenant_id
 * @property Carbon|null $publish_time
 * @property string|null $main_points
 * @property array<array-key, mixed>|null $highlights
 * @property bool $show_breadcrumbs
 * @property string|null $read_more
 * @property int|null $draft
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Carbon|null $last_edited_at
 * @property Carbon|null $deleted_at
 * @property-read Collection<int, Activity> $activitiesAsSubject
 * @property-read Content $content
 * @property-read MediaCollection<int, Media> $media
 * @property-read News|null $other_language_news
 * @property-read Collection<int, PublicUrl> $publicUrls
 * @property-read Taggable|null $pivot
 * @property-read Collection<int, Tag> $tags
 * @property-read Tenant $tenant
 * @property-read User|null $user
 *
 * @method static \Database\Factories\NewsFactory factory($count = null, $state = [])
 * @method static Builder<static>|News newModelQuery()
 * @method static Builder<static>|News newQuery()
 * @method static Builder<static>|News onlyTrashed()
 * @method static Builder<static>|News publiclyVisible()
 * @method static Builder<static>|News query()
 * @method static Builder<static>|News withSearchableRelations()
 * @method static Builder<static>|News withTrashed(bool $withTrashed = true)
 * @method static Builder<static>|News withoutTrashed()
 *
 * @mixin \Eloquent
 */
#[Table(name: 'news')]
#[Unguarded]
class News extends Model implements Feedable, ImageMediaOwner, Sitemapable
{
    use HasFactory, HasImageMedia, HasPublicSearchMirror, LogsModelActivity, RetiresPublicUrls, Searchable, SoftDeletes;

    /** The conventional prose reading pace, used by {@see readingTimeMinutes()}. */
    private const int WORDS_PER_MINUTE = 200;

    #[\Override]
    protected function casts(): array
    {
        return [
            'updated_at' => 'datetime:Y-m-d H:i:s',
            'created_at' => 'datetime:Y-m-d H:i:s',
            'last_edited_at' => 'datetime:Y-m-d H:i:s',
            // TODO: convert to datetime in database
            'publish_time' => 'datetime',
            'highlights' => 'array',
            'show_breadcrumbs' => 'boolean',
        ];
    }

    /**
     * `short` is Tiptap HTML (NewsForm.vue, `full` preset minus tables) rendered
     * with `v-html` in the public news list (NewsCard.vue, NewsElement.vue).
     *
     * News is not translatable — locales are separate rows — so unlike the
     * `sanitizedHtmlTranslations()` models this is a plain `Attribute` mutator.
     * The `full` allowlist is a superset of what this editor produces, so nothing
     * an author can legitimately write is stripped.
     */
    protected function short(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => $value === null
                ? null
                : app(HtmlSanitizerService::class)->sanitizeRichContent($value),
        );
    }

    public function registerMediaCollections(): void
    {
        $this->registerImageCollection('image');
    }

    /**
     * An article's image is part of what was edited, so it counts as an edit of the article.
     */
    public function afterImageMediaChanged(string $collection): void
    {
        $this->touch();
    }

    /**
     * Readers not yet moved to media keep reading `image` and `image_author`.
     *
     * Transitional(legacy-images): remove once nothing reads the columns, then drop them.
     */
    public function imageCacheColumns(): array
    {
        return Schema::hasColumn('news', 'image')
            ? ['image' => ['url' => 'image', 'author' => 'image_author', 'conversion' => 'large']]
            : [];
    }

    public function legacyImageColumns(): array
    {
        return ['image' => ['url' => 'image', 'author' => 'image_author']];
    }

    #[\Override]
    protected static function booted()
    {
        static::saving(function (News $news): void {
            $news->evictBeforeRestrictingPublication();

            // Ensure highlights is limited to 3 items
            if (is_array($news->highlights) && count($news->highlights) > 3) {
                $news->highlights = array_slice($news->highlights, 0, 3);
            }
        });

        static::saved(function ($news): void {
            $news->flushPublicationCachesAfterCommit();
            $news->recordRetiredUrl();
        });

        static::deleted(function (News $news): void {
            $news->flushPublicationCachesAfterCommit();
        });

        static::deleting(function (News $news): void {
            // Drop the surviving counterpart's back-reference so its language switcher
            // stops linking to an article that is no longer public. This article keeps
            // its own pointer, so the pairing can be re-established on restore.
            PairTranslatedRecord::releaseCounterpart($news);

            if ($news->isForceDeleting()) {
                // taggable_id/taggable_type is polymorphic, so no DB-level FK can cascade
                // this side — detach explicitly or the pivot row orphans.
                $news->tags()->detach();
            }
        });

        static::restored(function (News $news): void {
            PairTranslatedRecord::repair($news);
        });
    }

    private function recordRetiredUrl(): void
    {
        // A freshly inserted row's `lang` attribute isn't hydrated from the column's DB
        // default until the model is refreshed — guard here rather than in publicUrl(),
        // which trusts an already-persisted, freshly-queried row (true for every other
        // caller, e.g. NormalizePermalinks).
        $lang = $this->getAttributes()['lang'] ?? null;
        if (! is_string($lang)) {
            return;
        }

        if (! $this->wasChanged(['permalink', 'tenant_id', 'lang'])) {
            return;
        }

        // A throwaway instance carrying the pre-save attributes, so publicUrl() can compute
        // the URL this article used to have. On a fresh create getOriginal() is empty
        // (Eloquent syncs original before fill() in the constructor), so this resolves to
        // null and no legacy row is written — there is no "old" URL to preserve yet.
        $original = (new self)->setRawAttributes($this->getRawOriginal(), true);
        $oldUrl = $original->publicUrl();
        $newUrl = $this->publicUrl();

        if ($oldUrl === null || $oldUrl === $newUrl) {
            return;
        }

        app(PublicUrlService::class)->recordLegacyUrl($this, $lang, $oldUrl);
    }

    private function isRestrictingPublication(): bool
    {
        return $this->exists && $this->isDirty(['draft', 'publish_time'])
            && ! $this->isPubliclyVisible()
            && (new self)->setRawAttributes($this->getRawOriginal())->isPubliclyVisible();
    }

    private function evictBeforeRestrictingPublication(): void
    {
        if (! $this->isRestrictingPublication()) {
            return;
        }

        try {
            self::removeFromPublicSearch($this->id);
        } catch (\Exception $exception) {
            report($exception);

            throw ValidationException::withMessages([
                'publish_time' => __('editor.news_search_removal_failed'),
            ]);
        }
    }

    private function flushPublicationCachesAfterCommit(): void
    {
        $tags = [...PublicCacheTags::newsOf($this), ContentPartResolver::CACHE_TAG];
        $otherTenant = $this->other_language_news()->value('tenant_id');
        if ($otherTenant !== null) {
            $tags[] = PublicCacheTags::newsSitemap($otherTenant);
        }

        DB::afterCommit(fn () => Cache::tags(array_unique($tags))->flush());
    }

    public function syncPublicSearchIndex(): void
    {
        if ($this->isRestrictingPublication()) {
            return;
        }

        DB::afterCommit(fn () => DB::transaction(function (): void {
            $article = PublicNews::query()->lockForUpdate()->find($this->id);
            if ($article?->isPubliclyVisible()) {
                $article->searchableSync();
            } else {
                self::removeFromPublicSearch($this->id);
            }
        }));
    }

    protected static function publicSearchMirror(): string
    {
        return PublicNews::class;
    }

    public static function removeFromPublicSearch(int|string $key): void
    {
        (new PublicNews)->forceFill(['id' => $key])->unsearchableSync();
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

    /**
     * Mark the content as edited now.
     */
    public function markAsEdited(): void
    {
        $this->update(['last_edited_at' => now()]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function other_language_news(): HasOne
    {
        return $this->hasOne(News::class, 'id', 'other_lang_id');
    }

    /** @return MorphToMany<Tag, $this, Taggable> */
    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable')->using(Taggable::class);
    }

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
     * The article's current canonical URL, built directly from its permalink + tenant — no
     * public_urls lookup needed. Null when the article has no permalink yet.
     */
    public function publicUrl(): ?string
    {
        if (blank($this->permalink)) {
            return null;
        }

        $subdomain = $this->tenant_id === Tenant::main()?->id ? 'www' : $this->tenant->alias;

        return LocalizedRouteSlugs::route('news', [
            'subdomain' => $subdomain,
            'news' => $this->permalink,
        ], $this->lang);
    }

    /**
     * Rough minutes-to-read, shown beside the author and date in the article header.
     *
     * Counts only the article's text blocks — `ContentPart::$html` is null for everything that is
     * not tiptap — plus the excerpt, at the conventional 200 words per minute. Rounded up, and
     * never below 1: "0 min read" reads as an error rather than as "this is short".
     */
    public function readingTimeMinutes(): int
    {
        $text = trim(strip_tags($this->renderBodyHtml().' '.($this->short ?? '')));

        if ($text === '') {
            return 1;
        }

        // Split on whitespace rather than `str_word_count()`, which decides what a word character
        // is from the C locale and therefore breaks Lithuanian words apart at every ą/č/ę/ū.
        $words = count(preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: []);

        return max(1, (int) ceil($words / self::WORDS_PER_MINUTE));
    }

    #[Scope]
    protected function publiclyVisible(Builder $query): void
    {
        $query->where('draft', false)->where('publish_time', '<=', now());
    }

    public function isPubliclyVisible(): bool
    {
        return ! $this->trashed()
            && $this->draft !== null && ! $this->draft
            && $this->publish_time !== null && $this->publish_time->lte(now());
    }

    public static function publicationCacheSeconds(int $maximum, Carbon $observedAt): int
    {
        $next = static::query()->where('draft', false)->where('publish_time', '>', $observedAt)->min('publish_time');

        return $next === null ? $maximum : min($maximum, max(0, Carbon::parse($next)->timestamp - now()->timestamp - 1));
    }

    public function publicTranslation(): ?self
    {
        $other = $this->other_language_news;

        return $other?->isPubliclyVisible() && filled($other->permalink) ? $other : null;
    }

    public function toFeedItem(): FeedItem
    {
        $coverUrl = $this->getAbsoluteCoverUrl();
        $coverHtml = $coverUrl !== ''
            ? '<img src="'.$coverUrl.'" alt="'.e($this->title).'" style="max-width: 100%; height: auto; margin-bottom: 2rem">'
            : '';

        $summary = FeedHtml::absolutize($coverHtml.$this->short);
        $body = FeedHtml::absolutize($coverHtml.$this->renderBodyHtml());

        $linkPrefix = $this->lang === 'lt' ? 'naujiena/' : 'news/';
        $legacyGuidPath = $linkPrefix.$this->permalink;

        // Chained calls would collapse the fluent type back to the parent Spatie\Feed\FeedItem
        // (its methods return `self`, not `static`), hiding App\Feed\FeedItem's own methods
        // from PHPStan. Call each setter as a separate statement instead.
        $item = FeedItem::create();
        $item->id($this->id);
        $item->title($this->title);
        $item->summary($summary);
        $item->content($body);
        $item->updated(Carbon::parse($this->publish_time));
        $item->link($this->publicUrl() ?? $legacyGuidPath);
        $item->guid($legacyGuidPath);
        $item->authorName($this->tenant->shortname);
        $item->authorEmail($this->getFeedAuthorEmail());
        $item->alternates($this->getFeedAlternateLinks());

        $tagNames = $this->getFeedTagNames();
        if ($tagNames !== []) {
            $item->category(...$tagNames);
        }

        if ($coverUrl !== '') {
            $item->image($coverUrl)
                ->enclosure($coverUrl)
                ->enclosureLength($this->getCoverSize())
                ->enclosureType($this->getCoverMime());
        }

        return $item;
    }

    /**
     * Absolute URL of the cover image (with fallback), or empty string when none.
     */
    protected function getAbsoluteCoverUrl(): string
    {
        $url = $this->getImageUrl();

        if ($url === null) {
            return '';
        }

        return str_starts_with($url, 'http') ? $url : url($url);
    }

    /**
     * Render the full article body from ContentPart blocks as HTML.
     * Falls back to the short excerpt when the body is empty.
     */
    protected function renderBodyHtml(): string
    {
        $parts = $this->content->parts;

        if ($parts->isEmpty()) {
            return $this->short;
        }

        return $parts->map(fn (ContentPart $part) => $part->html ?? '')->implode("\n");
    }

    /**
     * Tag names for feed <category> elements, localized to the article's locale.
     *
     * @return list<string>
     */
    protected function getFeedTagNames(): array
    {
        return $this->tags
            ->map(function (Tag $tag) {
                $name = $tag->name;

                return is_array($name) ? ($name[$this->lang] ?? $name['lt'] ?? null) : $name;
            })
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Generic info@ address on the tenant's public host (leading "www." stripped),
     * e.g. info@vusa.lt or info@mif.vusa.lt.
     */
    protected function getFeedAuthorEmail(): string
    {
        $host = preg_replace('/^www\./', '', $this->tenant->publicHostname());

        return 'info@'.$host;
    }

    /**
     * Per-item alternate-language links for the feed.
     *
     * @return list<array{hreflang: string, href: string}>
     */
    protected function getFeedAlternateLinks(): array
    {
        $other = $this->publicTranslation();

        return $other === null ? [] : [
            ['hreflang' => $other->lang, 'href' => $other->publicUrl()],
        ];
    }

    /**
     * Cover image byte size on the public disk, or 0 when unavailable.
     */
    protected function getCoverSize(): int
    {
        $media = $this->getFirstMedia('image');

        return $media !== null ? (int) $media->size : 0;
    }

    /**
     * Cover image MIME type, guessed from the file extension (no disk access).
     */
    protected function getCoverMime(): string
    {
        $media = $this->getFirstMedia('image');

        return $media !== null ? (string) $media->mime_type : 'image/jpeg';
    }

    /**
     * Get the public-facing image URL, or null when there is none to show.
     *
     * Use this method for public display (news pages, feeds, sitemaps, schema) — callers
     * decide how to represent "no image" (an empty card slot, an omitted schema/feed
     * field, a site-default OG image), rather than this method inventing a placeholder.
     */
    public function getImageUrl(): ?string
    {
        return $this->getFirstMedia('image')?->getUrl();
    }

    public function toNewsArticleSchema()
    {
        $schema = new NewsArticle;

        $imageUrl = $this->getImageUrl();
        if ($imageUrl !== null) {
            $imageUrl = str_starts_with($imageUrl, 'http') ? $imageUrl : url($imageUrl);
            $schema = $schema->image($imageUrl);
        }

        $schema = $schema->datePublished($this->publish_time);
        $schema = $schema->dateModified($this->updated_at);
        $schema = $schema->headline($this->title);

        // Add description from short field
        if ($this->short) {
            $schema = $schema->description(strip_tags($this->short));
        }

        // Add highlights as article abstract/about if available
        if (! empty($this->highlights)) {
            $schema = $schema->abstract(implode(' • ', $this->highlights));
        }

        $organization = (new Organization)
            ->name($this->tenant->shortname)
            ->url(route('home', ['subdomain' => $this->tenant->subdomain(), 'lang' => $this->lang]));

        // Add full organization name if available
        if ($this->tenant->fullname) {
            $organization = $organization->alternateName($this->tenant->fullname);
        }

        $schema = $schema->author($organization);
        $schema = $schema->publisher($organization);

        if ($url = $this->publicUrl()) {
            $schema = $schema->mainEntityOfPage($url)->url($url);
        }

        return $schema;
    }

    public static function getFeedItems()
    {
        return News::query()
            ->publiclyVisible()
            ->orderByDesc('publish_time')
            ->take(15)
            ->with(['tags', 'content.parts', 'tenant', 'other_language_news', 'media'])
            ->get();
    }

    #[Scope]
    protected function withSearchableRelations(Builder $query): void
    {
        $query->with(['tags', 'content.parts', 'tenant', 'other_language_news', 'media']);
    }

    /**
     * @param  Builder<News>  $query
     * @return Builder<News>
     */
    protected function makeAllSearchableUsing(Builder $query)
    {
        return $query->withSearchableRelations();
    }

    public function toSearchableArray(): array
    {
        $publishTimestamp = $this->publish_time ? $this->publish_time->timestamp : $this->created_at->timestamp;

        return [
            ...SearchText::forModel($this),
            'id' => (string) $this->id,
            'title' => $this->title,
            'short' => $this->short,
            'permalink' => $this->permalink,
            'image' => $this->imageData('image')['thumb'] ?? null,
            ...ImageData::searchFields($this->imageData('image'), 'image'),
            // Falls back to created_at rather than now() so unscheduled drafts (no
            // publish_time yet) sort by when they were made, not by index time —
            // this collection now also carries records that are never published.
            'publish_time' => $publishTimestamp,
            'lang' => $this->lang,
            'tenant_id' => $this->tenant_id,
            'tenant_ids' => [$this->tenant_id],
            'tenant_name' => $this->tenant->fullname,
            'tenant_shortname' => $this->tenant->shortname,
            'year' => (int) ($this->publish_time ?? $this->created_at)->format('Y'),
            'tag_names' => $this->tags->map(fn ($tag) => $tag->getTranslation('name', $this->lang) ?? $tag->name)->filter()->values()->all(),
            'important' => (bool) $this->important,
            'draft' => (bool) $this->draft,
            'created_at' => $this->created_at->timestamp,
            ...($this instanceof PublicNews ? [] : ['updated_at' => $this->updated_at->timestamp]),
        ];
    }

    /**
     * Determine if the model should be searchable.
     *
     * This is the admin index (used by admin search and the other-language picker) and
     * therefore covers everything non-trashed, including drafts and scheduled articles.
     * Public-facing gating lives in PublicNews::shouldBeSearchable().
     */
    public function shouldBeSearchable(): bool
    {
        return ! $this->trashed();
    }

    /**
     * Get the engine used to index the model.
     * News should use Typesense for public search.
     */
    public function searchableUsing()
    {
        return app(EngineManager::class)->engine('typesense');
    }

    public function toSitemapTag(): Url
    {
        // The slug and the language prefix both come from the route, so a sitemap entry
        // can never drift from the URL the site actually serves.
        $url = LocalizedRouteSlugs::route('news', [
            'subdomain' => $this->tenant->subdomain(),
            'news' => $this->permalink,
        ], $this->lang);

        $sitemapUrl = Url::create($url)
            ->setLastModificationDate($this->updated_at)
            ->setPriority(0.6)
            ->setChangeFrequency(Url::CHANGE_FREQUENCY_NEVER);

        // Add image if available
        $imageUrl = $this->getImageUrl();
        if ($imageUrl !== null) {
            $imageUrl = str_starts_with($imageUrl, 'http') ? $imageUrl : url($imageUrl);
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
