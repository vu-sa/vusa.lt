<?php

namespace App\Models;

use App\Enums\ContentPartEnum;
use App\Models\Traits\LogsModelActivity;
use App\Services\ContentService;
use App\Services\HtmlSanitizerService;
use App\Services\Typesense\SyncContentSearch;
use App\Support\Media\ResizableImage;
use App\Support\PublicCacheTags;
use App\Tiptap\TiptapEditor;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\ArrayObject;
use Illuminate\Database\Eloquent\Casts\AsArrayObject;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property int $id
 * @property int $content_id
 * @property string $type
 * @property ArrayObject<array-key, mixed> $json_content
 * @property ArrayObject<array-key, mixed>|null $options
 * @property int $order
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Collection<int, Activity> $activitiesAsSubject
 * @property-read Content $content
 * @property-read mixed $content_summary
 * @property-read mixed $html
 * @property-read array $image_srcsets
 * @property-read array<string, string> $rendered_texts
 *
 * @method static \Database\Factories\ContentPartFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContentPart newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContentPart newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ContentPart query()
 *
 * @mixin \Eloquent
 */
#[Appends(['html', 'image_srcsets', 'rendered_texts'])]
#[Fillable([
    'type',
    'json_content',
    'options',
    'order',
])]
class ContentPart extends Model
{
    use HasFactory, LogsModelActivity;

    protected function imageSrcsets(): Attribute
    {
        return Attribute::make(get: function (): array {
            $content = $this->getAttribute('json_content');

            return $content instanceof ArrayObject ? ResizableImage::sources($content->toArray()) : [];
        });
    }

    /**
     * ContentPart declares #[Fillable] (guarded === ['*']), so
     * LogsModelActivity::defaultActivitylogOptions() picks logFillable(),
     * which would log the raw json_content blob (avg 5 KB, up to 300 KB) on
     * every body edit. Log the plain-text content_summary accessor instead --
     * it is diffable and renderable, json_content is neither.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return $this->defaultActivitylogOptions()
            ->logExcept(['json_content'])
            // Additive, not restrictive: attributesToBeLogged() merges fillable
            // + explicit attributes, so this registers the virtual accessor
            // below alongside type/options/order without dropping them.
            ->logOnly(['content_summary'])
            ->dontLogIfAttributesChangedOnly([
                // dontLogIfAttributesChangedOnly() REPLACES the parent's list
                // rather than extending it, so the global noise guards (see
                // config/activitylog.php) must be re-merged here.
                ...config('activitylog.default_except_attributes', []),
                // ContentService::updateContentParts() renumbers every
                // surviving block's `order` on each save -- without this, a
                // single reorder would log one near-identical entry per block.
                'order',
            ]);
    }

    /**
     * Plain-text excerpt for the activity log -- reuses getSearchableContent()
     * (already maintained per block type for Scout indexing) rather than a
     * second text extractor. Deliberately NOT in #[Appends]: that would ship
     * this on every public content payload, not just the activity log.
     */
    protected function contentSummary(): Attribute
    {
        return Attribute::make(get: fn () => Str::limit(Str::squish($this->getSearchableContent()), 500));
    }

    /**
     * Get the attributes that should be cast.
     *
     * Using AsArrayObject for json_content to preserve JSON object structure.
     * This prevents empty objects {} from becoming empty arrays [] in the database,
     * which would break content types like Hero that expect object properties.
     *
     * @return array<string, string>
     */
    #[\Override]
    protected function casts(): array
    {
        return [
            'json_content' => AsArrayObject::class,
            'options' => AsArrayObject::class,
        ];
    }

    #[\Override]
    protected static function booted(): void
    {
        static::saving(function (self $part): void {
            if ($part->type === ContentPartEnum::FORM->value) {
                $options = array_intersect_key((array) $part->options, array_flip(['formId', 'width', 'verticalSpacing', 'showTitle']));
                if (is_string($options['formId'] ?? null)) {
                    $options['formId'] = strtolower($options['formId']);
                }

                if (isset($options['showTitle'])) {
                    $options['showTitle'] = filter_var($options['showTitle'], FILTER_VALIDATE_BOOLEAN);
                }

                $part->options = new ArrayObject($options);
                $part->json_content = new ArrayObject;

                return;
            }

            // Read through getAttribute(): a part being saved without content at
            // all is a NOT NULL violation the database should report, not a fatal
            // in this listener.
            $json = $part->getAttribute('json_content');

            if ($json instanceof ArrayObject) {
                $part->json_content = new ArrayObject($part->normalizeFormDataScalars($part->sanitizeJsonContentHtml($json->toArray())));
            }

            // options is nullable — absent stays absent.
            $options = $part->getAttribute('options');

            if ($options instanceof ArrayObject) {
                $part->options = new ArrayObject($part->normalizeFormDataScalars($options->toArray()));
            }
        });

        static::saved(function (self $part): void {
            $part->forgetPublicContentCaches();
            SyncContentSearch::afterCommit((int) $part->content_id);
        });
        static::deleted(function (self $part): void {
            $part->forgetPublicContentCaches();
            SyncContentSearch::afterCommit((int) $part->content_id);
        });
    }

    private function forgetPublicContentCaches(): void
    {
        $this->loadMissing('content.page', 'content.tenantHomepageContent');
        $content = $this->content;

        if ($content->page !== null) {
            $page = $content->page;
            Cache::tags([PublicCacheTags::pages((int) $page->tenant_id, (string) $page->lang)])->flush();
        }

        // Every homepage: a tenant without its own falls back to the main tenant's.
        if ($content->tenantHomepageContent !== null) {
            Cache::tags(['homepage'])->flush();
        }
    }

    /**
     * Option/content keys that hold booleans or integers but arrive as their string
     * equivalents ("1"/"0", "true"/"false", "8000") when the editor form was submitted
     * as FormData — Inertia's FormData serializer encodes every scalar that way (see
     * EditHomePage.vue's `forceFormData`). A stored "0" reads as truthy on the JS side
     * and flips the switch semantics, so normalize by key name on every write path.
     * Unlisted keys and unrecognizable values keep their type.
     */
    private const array FORMDATA_BOOLEAN_KEYS = [
        'autoplay', 'showNavigation', 'showThumbnails', 'showArrows', 'showIndicators',
        'showAvatar', 'showCaption', 'showLightbox', 'showPlus',
        'is_active', 'allTenants', 'mobileStacking', 'equalHeight',
        'textLeft', 'imageLeft', 'overlayOverhang', 'dividers',
    ];

    private const array FORMDATA_INTEGER_KEYS = ['autoplayDelay', 'limit', 'year', 'endNumber'];

    /**
     * @param  array<array-key, mixed>  $node
     * @return array<array-key, mixed>
     */
    private function normalizeFormDataScalars(array $node): array
    {
        foreach ($node as $key => $value) {
            if (is_array($value)) {
                $node[$key] = $this->normalizeFormDataScalars($value);

                continue;
            }

            if (! is_string($value) && ! is_int($value)) {
                continue;
            }

            if (is_string($value)) {
                // Browsers read \r\n in HTML as \n, so a stored \r fails hydration.
                $node[$key] = $value = str_replace("\r\n", "\n", $value);
            }

            if (in_array($key, self::FORMDATA_BOOLEAN_KEYS, true)) {
                // FILTER_NULL_ON_FAILURE returns null for non-boolean-ish strings —
                // keep the original value in that case.
                $boolean = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                $node[$key] = $boolean ?? $value;
            } elseif (in_array($key, self::FORMDATA_INTEGER_KEYS, true) && is_numeric($value)) {
                $node[$key] = (int) $value;
            }
        }

        return $node;
    }

    private const array HTML_CONTENT_PATHS = [
        'shadcn-accordion' => ['*.html'],
        'person-quote' => ['html'],
        'hero' => ['title', 'description'],
        'hero-carousel' => ['*.title', '*.description'],
        'carousel-slide-deck' => ['*.description'],
        'process-steps' => ['*.title', '*.text'],
    ];

    /**
     * @param  array<array-key, mixed>  $content
     * @return array<array-key, mixed>
     */
    public function sanitizeJsonContentHtml(array $content): array
    {
        // Any `html` key is markup whatever the block type, so a new block is covered by default.
        $content = $this->sanitizeHtmlKeys($content);

        foreach (self::HTML_CONTENT_PATHS[$this->type] ?? [] as $path) {
            $content = $this->sanitizeHtmlPath($content, explode('.', $path));
        }

        return $content;
    }

    /**
     * @param  array<array-key, mixed>  $node
     * @return array<array-key, mixed>
     */
    private function sanitizeHtmlKeys(array $node): array
    {
        foreach ($node as $key => $value) {
            if (is_array($value)) {
                $node[$key] = $this->sanitizeHtmlKeys($value);
            } elseif ($key === 'html' && is_string($value)) {
                $node[$key] = app(HtmlSanitizerService::class)->sanitizeRichContent($value);
            }
        }

        return $node;
    }

    /**
     * @param  array<array-key, mixed>  $node
     * @param  list<string>  $path
     * @return array<array-key, mixed>
     */
    private function sanitizeHtmlPath(array $node, array $path): array
    {
        $key = array_shift($path);

        foreach ($node as $name => $value) {
            if ($key !== '*' && $key !== $name) {
                continue;
            }

            if ($path !== [] && is_array($value)) {
                $node[$name] = $this->sanitizeHtmlPath($value, $path);
            } elseif ($path === [] && is_string($value)) {
                $node[$name] = app(HtmlSanitizerService::class)->sanitizeRichContent($value);
            }
        }

        return $node;
    }

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class);
    }

    /**
     * Get pre-rendered HTML for TipTap content types.
     * Uses caching based on updated_at timestamp for automatic invalidation.
     */
    protected function html(): Attribute
    {
        return Attribute::make(get: function () {
            // Only render HTML for tiptap-based content types
            if (! in_array($this->type, ['tiptap', 'shadcn-card'])) {
                return null;
            }
            // Use updated_at timestamp in cache key for automatic invalidation on edit
            $cacheKey = $this->htmlCacheKey();

            return Cache::remember($cacheKey, 86400, fn () => $this->renderTiptapHtml($this->json_content->toArray()));
        });
    }

    /**
     * Editor documents inside a block as ready HTML, so public pages need no editor code to show them.
     * Keyed by their path in json_content, e.g. `0.description`.
     */
    protected function renderedTexts(): Attribute
    {
        return Attribute::make(get: function (): array {
            $content = $this->getAttribute('json_content');

            if (! $content instanceof ArrayObject) {
                return [];
            }

            $documents = match ($this->type) {
                'hero-carousel' => Arr::mapWithKeys($content->toArray(), fn (mixed $slide, int|string $index): array => ["{$index}.description" => $slide['description'] ?? null]),
                'spotify-embed' => ['body' => $content['body'] ?? null],
                default => [],
            };
            $documents = array_filter($documents, fn (mixed $document): bool => ! empty(data_get($document, 'content')));

            if ($documents === []) {
                return [];
            }

            return Cache::remember($this->htmlCacheKey().'_texts', 86400, fn (): array => array_filter(
                array_map($this->renderTiptapHtml(...), $documents),
                is_string(...),
            ));
        });
    }

    /**
     * Render TipTap JSON content to HTML using the PHP TipTap editor.
     *
     * @param  array<array-key, mixed>  $content
     */
    protected function renderTiptapHtml(array $content): ?string
    {
        try {
            $editor = new TiptapEditor;

            // The JSON document itself is not HTML, so the write-time mutator can
            // do nothing for this path — a crafted node (an <img> with onerror,
            // say) only becomes markup here, at render.
            // srcset is added after sanitizing, which would strip it.
            return ResizableImage::withSrcset(app(HtmlSanitizerService::class)
                ->sanitizeRichContent($editor->setContent($content)->getHTML()));
        } catch (\Throwable $e) {
            Log::warning("TipTap rendering failed for ContentPart {$this->id}: {$e->getMessage()}");

            return null;
        }
    }

    /**
     * Clear the HTML cache for this content part.
     */
    public function clearHtmlCache(): void
    {
        $cacheKey = $this->htmlCacheKey();
        Cache::forget($cacheKey);
        Cache::forget($cacheKey.'_texts');
    }

    private function htmlCacheKey(): string
    {
        $version = hash('sha256', json_encode($this->json_content, JSON_THROW_ON_ERROR));

        $savedAt = $this->exists ? $this->updated_at->timestamp : 'unsaved';

        return "content_part_html_{$this->id}_{$savedAt}_{$version}";
    }

    /**
     * Validate that the content type is valid
     */
    public function isValidType(): bool
    {
        return ContentPartEnum::tryFrom($this->type) !== null;
    }

    /**
     * Get searchable content
     */
    public function getSearchableContent(): string
    {
        return match ($this->type) {
            'tiptap' => $this->extractTextFromTiptap($this->json_content),
            'shadcn-card' => ($this->options['title'] ?? '').' '.$this->extractTextFromTiptap($this->json_content),
            'shadcn-accordion' => $this->accordionSearchText(),
            'hero' => $this->heroSearchText(),
            'news', 'calendar' => $this->json_content['title'] ?? '',
            'carousel-slide-deck' => $this->slideDeckSearchText(),
            'hero-carousel' => $this->heroCarouselSearchText(),
            'card-stack' => $this->joinItemFields($this->json_content ?? [], ['title', 'description']),
            'photo-gallery' => $this->joinItemFields($this->json_content ?? [], ['alt']),
            'content-grid' => $this->contentGridSearchText(),
            'link-list' => $this->linkListSearchText(),
            'event-list' => ($this->options['title'] ?? '').' '.($this->options['subtitle'] ?? '').' '.
                ($this->options['emptyMessage'] ?? ''),
            'person-quote' => $this->personQuoteSearchText(),
            // A marker block: the blocks it wraps are indexed as their own parts.
            'section' => ($this->options['title'] ?? '').' '.($this->options['subtitle'] ?? ''),
            'timetable' => ($this->options['title'] ?? '').' '.$this->joinItemFields($this->json_content ?? [], ['title']),
            'process-steps' => $this->processStepsSearchText(),
            default => '',
        };
    }

    /**
     * Each item's fields in order, every value followed by a space.
     *
     * @param  iterable<array<string, mixed>>  $items
     * @param  list<string>  $fields
     */
    private function joinItemFields(iterable $items, array $fields): string
    {
        $content = '';

        foreach ($items as $item) {
            foreach ($fields as $field) {
                $content .= ($item[$field] ?? '').' ';
            }
        }

        return $content;
    }

    private function accordionSearchText(): string
    {
        $content = '';

        foreach ($this->json_content as $item) {
            $content .= ($item['label'] ?? '').' ';
            $content .= $this->extractTextFromTiptap($item['content'] ?? []);
        }

        return $content;
    }

    private function heroSearchText(): string
    {
        $content = ($this->json_content['title'] ?? '').' '.($this->json_content['description'] ?? '');

        foreach ($this->json_content['buttons'] ?? [] as $button) {
            $content .= ' '.($button['text'] ?? '');
        }

        return $content;
    }

    private function slideDeckSearchText(): string
    {
        $content = '';

        foreach ($this->json_content as $slide) {
            $content .= $this->joinItemFields([$slide], ['title', 'badge']);
            $content .= $this->extractTextFromTiptap($slide['description'] ?? []).' ';
        }

        return $content;
    }

    private function heroCarouselSearchText(): string
    {
        $content = '';

        foreach ($this->json_content as $slide) {
            $content .= $this->joinItemFields([$slide], ['eyebrow', 'title', 'subtitle']);
            $content .= $this->extractTextFromTiptap($slide['description'] ?? []).' ';
            $content .= $this->joinItemFields($slide['buttons'] ?? [], ['text']);
        }

        return $content;
    }

    private function contentGridSearchText(): string
    {
        $content = ($this->options['title'] ?? '').' '.($this->options['subtitle'] ?? '').' ';

        foreach ($this->json_content as $row) {
            foreach ($row['columns'] ?? [] as $column) {
                $content .= $this->contentGridColumnText($column['content'] ?? []);
            }
        }

        return $content;
    }

    /**
     * @param  array<string, mixed>  $columnContent
     */
    private function contentGridColumnText(array $columnContent): string
    {
        return match ($columnContent['type'] ?? null) {
            'tiptap' => $this->extractTextFromTiptap($columnContent['value'] ?? []).' ',
            'image' => ($columnContent['alt'] ?? '').' ',
            'card' => ($columnContent['value']['title'] ?? '').' '.($columnContent['value']['description'] ?? '').' ',
            default => '',
        };
    }

    /**
     * Author-written text only: resolved news/page titles are indexed under their own
     * documents and would go stale when the referenced record is renamed.
     */
    private function linkListSearchText(): string
    {
        $content = ($this->options['title'] ?? '').' '.($this->options['subtitle'] ?? '');

        foreach ($this->json_content['links'] ?? [] as $link) {
            $content .= ' '.($link['title'] ?? '');
        }

        return $content;
    }

    private function personQuoteSearchText(): string
    {
        $snapshot = $this->json_content['snapshot'] ?? [];

        return $this->extractTextFromTiptap($this->json_content['quote'] ?? [])
            .' '.($snapshot['name'] ?? '').' '.($snapshot['attribution'] ?? '');
    }

    private function processStepsSearchText(): string
    {
        $content = ($this->options['title'] ?? '').' '.($this->options['subtitle'] ?? '').' ';

        foreach ($this->json_content ?? [] as $step) {
            $content .= $this->stepFieldText($step['title'] ?? null).' '.$this->stepFieldText($step['text'] ?? null).' ';
        }

        return $content;
    }

    /**
     * Step fields are Tiptap JSON in new parts and HTML strings in older ones.
     */
    private function stepFieldText(mixed $value): string
    {
        return is_array($value) ? $this->extractTextFromTiptap($value) : strip_tags($value ?? '');
    }

    /**
     * Extract plain text from Tiptap JSON structure
     *
     * @param  mixed  $json
     */
    protected function extractTextFromTiptap($json): string
    {
        // The top-level call for 'tiptap'/'shadcn-card' passes $this->json_content
        // itself, which the AsArrayObject cast wraps in Illuminate's ArrayObject --
        // not a plain array, so it used to fail the is_array() check below and
        // silently return '' for the single most common block type. Nested calls
        // already pass plain arrays (json_decode never re-wraps children), so this
        // only ever has an effect on the outermost call.
        if ($json instanceof Arrayable) {
            $json = $json->toArray();
        }

        if (empty($json) || ! is_array($json)) {
            return '';
        }

        $text = '';

        // Handle direct text nodes
        if (isset($json['text'])) {
            $text .= $json['text'].' ';
        }

        // Recursively process content arrays
        if (isset($json['content']) && is_array($json['content'])) {
            foreach ($json['content'] as $item) {
                $text .= $this->extractTextFromTiptap($item).' ';
            }
        }

        return $text;
    }
}
