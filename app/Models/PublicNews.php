<?php

namespace App\Models;

use App\Support\MorphMap;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Scout\EngineManager;
use Laravel\Scout\Searchable;
use Spatie\MediaLibrary\MediaCollections\Models\Collections\MediaCollection;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * PublicNews - Extends News for public search indexing.
 *
 * The base News model indexes every non-trashed article (drafts and scheduled
 * included) for admin search — see News::shouldBeSearchable(). This sibling
 * carries the publication gating that used to live there, so public search
 * only ever surfaces news that is actually live.
 *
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
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PublicNews newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PublicNews newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PublicNews onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PublicNews query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PublicNews withSearchableRelations()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PublicNews withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PublicNews withoutTrashed()
 *
 * @mixin \Eloquent
 */
#[Table(name: 'news')]
class PublicNews extends News
{
    use Searchable;

    /**
     * Share the parent's morph alias.
     *
     * A morph map is keyed by alias, so it cannot hold two classes under 'news'. Without this
     * override an activity entry or comment recorded against the public mirror would be
     * stored under its own alias and never show up on the News record admins edit.
     */
    #[\Override]
    public function getMorphClass(): string
    {
        return MorphMap::alias(MorphMap::ALIASED_TO_PARENT[static::class]);
    }

    /**
     * Determine if the news article should be indexed for public search.
     * This is the gating News itself used to carry before the admin/public split.
     */
    #[\Override]
    public function shouldBeSearchable(): bool
    {
        return $this->isPubliclyVisible();
    }

    #[\Override]
    public static function makeAllSearchable($chunk = null)
    {
        static::makeAllSearchableQuery()->select('id')
            ->chunkById($chunk ?? config('scout.chunk.searchable', 500), function ($articles): void {
                DB::transaction(function () use ($articles): void {
                    static::query()->publiclyVisible()->whereKey($articles->modelKeys())
                        ->withSearchableRelations()->orderBy('id')->lockForUpdate()->get()->searchableSync();
                });
            });
    }

    #[\Override]
    protected function makeAllSearchableUsing(Builder $query)
    {
        return parent::makeAllSearchableUsing($query)->publiclyVisible();
    }

    /**
     * Get searchable array for Typesense indexing.
     * Same shape as the admin index, minus the draft flag admins don't need publicly.
     */
    #[\Override]
    public function toSearchableArray(): array
    {
        if (! $this->isPubliclyVisible()) {
            return [];
        }

        $array = parent::toSearchableArray();
        unset($array['draft']);
        $array['public_url'] = $this->publicUrl();

        return $array;
    }

    /**
     * Get the index name for the model.
     */
    #[\Override]
    public function searchableAs(): string
    {
        return config('scout.prefix').'public_news';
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
