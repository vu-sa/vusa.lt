<?php

namespace App\Services\Tags;

use App\Models\Calendar;
use App\Models\News;
use App\Models\Page;
use App\Models\Tag;
use App\Models\User;
use App\Support\LocalizedRouteSlugs;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

class TagPresenter
{
    /** Per kind, the newest content listed in the tag sheet; the rest is a count. */
    public const int USAGE_LIMIT = 20;

    /**
     * @return array{
     *     id: int, name: array{lt: string, en: string}, description: array{lt: string, en: string},
     *     alias: string|null, is_topic: bool, created_at: string|null, updated_at: string|null, deleted_at: string|null,
     *     public_url: string|null
     * }
     */
    public static function row(Tag $tag): array
    {
        return [
            'id' => (int) $tag->id,
            'name' => self::translations($tag, 'name'),
            'description' => self::translations($tag, 'description'),
            'alias' => $tag->alias,
            'is_topic' => (bool) $tag->is_topic,
            'created_at' => $tag->created_at?->toDateTimeString(),
            'updated_at' => $tag->updated_at?->toDateTimeString(),
            'deleted_at' => $tag->deleted_at?->toDateTimeString(),
            'public_url' => self::publicUrl($tag),
        ];
    }

    /** Topics have their own page on the main site; any other tag has none. */
    public static function publicUrl(Tag $tag): ?string
    {
        if (! $tag->is_topic || ! $tag->alias || $tag->trashed()) {
            return null;
        }

        return LocalizedRouteSlugs::route('topic', ['tag' => $tag->alias, 'subdomain' => 'www'], 'lt');
    }

    /**
     * @return array{
     *     news: array{total: int, items: list<array{id: int, title: string, tenant: string|null, lang: string|null, date: string|null, edit_url: string|null}>},
     *     pages: array{total: int, items: list<array{id: int, title: string, tenant: string|null, lang: string|null, date: string|null, edit_url: string|null}>},
     *     calendar: array{total: int, items: list<array{id: int, title: string, tenant: string|null, lang: string|null, date: string|null, edit_url: string|null}>}
     * }
     */
    public static function usage(Tag $tag, User $viewer): array
    {
        return [
            'news' => self::usageGroup($tag->news(), 'publish_time', 'news.edit', $viewer),
            'pages' => self::usageGroup($tag->pages(), 'created_at', 'pages.edit', $viewer),
            'calendar' => self::usageGroup($tag->calendars(), 'date', 'calendar.edit', $viewer),
        ];
    }

    /**
     * @param  MorphToMany<News|Page|Calendar, Tag>  $relation
     * @return array{total: int, items: list<array{id: int, title: string, tenant: string|null, lang: string|null, date: string|null, edit_url: string|null}>}
     */
    private static function usageGroup(MorphToMany $relation, string $dateColumn, string $editRoute, User $viewer): array
    {
        $items = [];

        foreach ((clone $relation)->with('tenant:id,shortname')->orderByDesc($dateColumn)->limit(self::USAGE_LIMIT)->get() as $model) {
            /** @var News|Page|Calendar $model */
            $date = $model->getAttribute($dateColumn);

            $items[] = [
                'id' => (int) $model->getKey(),
                'title' => self::title($model),
                'tenant' => $model->tenant?->shortname,
                'lang' => $model->getAttribute('lang'),
                'date' => $date?->toDateTimeString(),
                'edit_url' => $viewer->can('update', $model) ? route($editRoute, $model) : null,
            ];
        }

        return ['total' => (clone $relation)->count(), 'items' => $items];
    }

    private static function title(Model $model): string
    {
        $title = $model->getAttribute('title');

        return is_array($title) ? (string) ($title['lt'] ?? $title['en'] ?? '') : (string) $title;
    }

    /**
     * @return array{lt: string, en: string}
     */
    private static function translations(Tag $tag, string $field): array
    {
        return [
            'lt' => (string) $tag->getTranslation($field, 'lt', false),
            'en' => (string) $tag->getTranslation($field, 'en', false),
        ];
    }
}
