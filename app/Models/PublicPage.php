<?php

namespace App\Models;

use App\Support\MorphMap;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Laravel\Scout\EngineManager;
use Laravel\Scout\Searchable;
use Spatie\MediaLibrary\MediaCollections\Models\Collections\MediaCollection;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * PublicPage - Extends Page for public search indexing.
 *
 * The base Page model indexes every non-trashed page (inactive and scheduled
 * included) for admin search — see Page::shouldBeSearchable(). This sibling
 * carries the publication gating that used to live there, so public search
 * only ever surfaces pages that are actually live.
 *
 * @property int $id
 * @property string $title
 * @property string|null $permalink
 * @property string $lang
 * @property int|null $other_lang_id
 * @property int $content_id
 * @property int|null $parent_id
 * @property int $sort_order
 * @property bool $is_active
 * @property array $highlights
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
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PublicPage newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PublicPage newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PublicPage onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PublicPage query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PublicPage withSearchableRelations()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PublicPage withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PublicPage withoutTrashed()
 *
 * @mixin \Eloquent
 */
#[Table(name: 'pages')]
class PublicPage extends Page
{
    use Searchable;

    /**
     * Share the parent Page's morph alias — see App\Models\PublicNews::getMorphClass().
     */
    #[\Override]
    public function getMorphClass(): string
    {
        return MorphMap::alias(MorphMap::ALIASED_TO_PARENT[static::class]);
    }

    /**
     * Determine if the page should be indexed for public search.
     * This is the gating Page itself used to carry before the admin/public split.
     */
    #[\Override]
    public function shouldBeSearchable(): bool
    {
        if ($this->trashed()) {
            return false;
        }

        return (bool) $this->is_active;
    }

    /**
     * Re-declaring `use Searchable` replaces Page's version with the trait's empty one.
     *
     * @param  Builder<Page>  $query
     * @return Builder<Page>
     */
    #[\Override]
    protected function makeAllSearchableUsing(Builder $query)
    {
        return $query->withSearchableRelations();
    }

    /**
     * Get searchable array for Typesense indexing.
     * Omit admin-only fields from the public search document.
     */
    #[\Override]
    public function toSearchableArray(): array
    {
        if (! $this->shouldBeSearchable()) {
            return [];
        }

        $array = parent::toSearchableArray();
        unset($array['is_active'], $array['tenant_shortname']);
        $array['public_url'] = $this->publicUrl();

        return $array;
    }

    /**
     * Get the index name for the model.
     */
    #[\Override]
    public function searchableAs(): string
    {
        return config('scout.prefix').'public_pages';
    }

    /**
     * Get the engine used to index the model.
     */
    #[\Override]
    public function searchableUsing()
    {
        return app(EngineManager::class)->engine('typesense');
    }
}
