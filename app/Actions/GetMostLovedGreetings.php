<?php

namespace App\Actions;

use App\Models\TreeOrnament;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/** The tree's visible greetings with the most hearts, and how many others there are; the earlier ornament wins a tie. */
class GetMostLovedGreetings
{
    /** @return array{greetings: list<array{text: string, author: string}>, others: int} */
    public static function execute(int $year, int $limit = 5): array
    {
        $visible = TreeOrnament::query()
            ->where('year', $year)
            ->whereNotNull('greeting')
            ->where('greeting', '!=', '')
            ->whereNull('greeting_hidden_at')
            ->whereHas('user', fn (Builder $user) => $user->whereNull('deleted_at'));

        $greetings = (clone $visible)
            ->whereHas('hearts')
            ->with('user')
            ->withCount('hearts')
            ->orderByDesc('hearts_count')
            ->orderBy('hung_at')
            ->orderBy('id')
            ->limit($limit)
            ->get()
            ->map(fn (TreeOrnament $ornament): array => ['text' => Str::squish((string) $ornament->greeting), 'author' => $ornament->user->name]);

        return ['greetings' => array_values($greetings->all()), 'others' => $visible->count() - $greetings->count()];
    }
}
