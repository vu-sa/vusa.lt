<?php

namespace App\Services;

use App\Models\Navigation;
use Illuminate\Support\Carbon;

/**
 * @phpstan-type MenuItem array{id: int, name: string, url: string, parent_id: int, lang: string, order: int, is_active: bool, extra_attributes: array<array-key, mixed>|null}
 */
class NavigationPresenter
{
    /** @return list<MenuItem> */
    public static function menuItems(string $lang, string $location): array
    {
        return Navigation::query()->where('lang', $lang)->orderBy('order')->orderBy('id')->get()
            ->filter(fn (Navigation $item) => self::location($item->extra_attributes['location'] ?? null) === $location)
            ->map(self::item(...))
            ->values()
            ->all();
    }

    /** @return array{id: int, name: string, url: string, parent_id: int, lang: string, order: int, is_active: bool, extra_attributes: array<array-key, mixed>|null, created_at: string|null, updated_at: string|null} */
    public static function linkedRoot(Navigation $item): array
    {
        /** @var Carbon|null $createdAt */
        $createdAt = $item->getAttribute('created_at');
        /** @var Carbon|null $updatedAt */
        $updatedAt = $item->getAttribute('updated_at');

        return self::item($item) + [
            'created_at' => $createdAt?->toJSON(),
            'updated_at' => $updatedAt?->toJSON(),
        ];
    }

    public static function location(mixed $location): string
    {
        return $location === 'footer' ? 'footer' : 'header';
    }

    /** @return MenuItem */
    private static function item(Navigation $item): array
    {
        return [
            'id' => $item->id,
            'name' => $item->name,
            'url' => $item->url,
            'parent_id' => $item->parent_id,
            'lang' => $item->lang,
            'order' => $item->order,
            'is_active' => $item->is_active,
            'extra_attributes' => $item->extra_attributes,
        ];
    }
}
