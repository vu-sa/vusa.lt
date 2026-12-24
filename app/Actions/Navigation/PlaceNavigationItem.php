<?php

namespace App\Actions\Navigation;

use App\Models\Navigation;
use App\Services\NavigationPresenter;
use Illuminate\Validation\ValidationException;

/**
 * Moves one item within its menu column (or footer column); the others keep their order among themselves.
 */
class PlaceNavigationItem
{
    /** @param int $afterId The item to follow, or 0 to come first. */
    public static function execute(Navigation $item, int $afterId): void
    {
        $siblings = Navigation::query()
            ->where('parent_id', $item->parent_id)
            ->where('lang', $item->lang)
            ->whereKeyNot($item->id)
            ->orderBy('order')
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->filter(fn (Navigation $sibling): bool => self::column($sibling) === self::column($item))
            ->values();

        $previous = $siblings->search(fn (Navigation $sibling): bool => $sibling->id === $afterId);

        if ($afterId !== 0 && $previous === false) {
            throw ValidationException::withMessages(['after_id' => trans('navigation.validation.after_missing')]);
        }

        $siblings->splice($previous === false ? 0 : $previous + 1, 0, [$item]);

        foreach ($siblings as $order => $sibling) {
            $sibling->order = $order;

            if ($sibling->isDirty('order')) {
                $sibling->save();
            }
        }
    }

    private static function column(Navigation $item): string
    {
        $attributes = $item->extra_attributes ?? [];

        return NavigationPresenter::location($attributes['location'] ?? null) === 'footer'
            ? 'footer'
            : (string) ($attributes['column'] ?? 1);
    }
}
