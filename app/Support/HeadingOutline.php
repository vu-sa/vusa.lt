<?php

namespace App\Support;

use App\Enums\ContentPartEnum;

/**
 * Closes the gaps in authored headings: under the page's h1 the first level is h2, and each heading
 * sits one level below its parent. Siblings stay siblings and no heading gets deeper than written.
 */
final class HeadingOutline
{
    /** @var list<array{written: int, rendered: int}> the headings above the current position */
    private array $ancestors = [];

    private ?int $sectionLevel = null;

    /**
     * @param  array<array-key, array<string, mixed>>  $parts  each with `type`, `json_content` and `options`
     * @return array<array-key, array<string, mixed>>
     */
    public static function normalize(array $parts): array
    {
        $outline = new self;

        foreach ($parts as &$part) {
            if ($part['type'] === ContentPartEnum::TIPTAP->label()) {
                $outline->walk($part['json_content']);

                continue;
            }

            $level = $outline->blockTitleLevel($part);
            if ($level !== null) {
                $outline->enter($level, $level);
            }
        }

        return $parts;
    }

    /** @param  array<array-key, mixed>  $node */
    private function walk(array &$node): void
    {
        if (($node['type'] ?? null) === 'heading') {
            // The renderer shows an unknown level as h2.
            $written = in_array((int) ($node['attrs']['level'] ?? 2), [3, 4], true) ? (int) $node['attrs']['level'] : 2;
            $rendered = $this->place($written);

            if ($rendered !== $written) {
                $node['attrs']['level'] = $rendered;
                $node['attrs']['looksLike'] = $written;
            }

            return;
        }

        foreach ($node as &$child) {
            if (is_array($child)) {
                $this->walk($child);
            }
        }
    }

    private function place(int $written): int
    {
        $this->leave($written);
        $parent = end($this->ancestors);
        $rendered = $parent === false ? 2 : min($written, $parent['rendered'] + 1);
        $this->ancestors[] = ['written' => $written, 'rendered' => $rendered];

        return $rendered;
    }

    private function enter(int $written, int $rendered): void
    {
        $this->leave($written);
        $this->ancestors[] = ['written' => $written, 'rendered' => $rendered];
    }

    private function leave(int $written): void
    {
        while ($this->ancestors !== [] && end($this->ancestors)['written'] >= $written) {
            array_pop($this->ancestors);
        }
    }

    /** @param  array<string, mixed>  $part */
    private function blockTitleLevel(array $part): ?int
    {
        $options = $part['options'] ?? [];
        $chosen = in_array((int) ($options['headingLevel'] ?? 2), [3, 4], true) ? (int) $options['headingLevel'] : 2;
        $hasTitle = filled($options['title'] ?? null);

        return match ($part['type']) {
            ContentPartEnum::SECTION->label() => $this->sectionLevel = $hasTitle ? $chosen : null,
            ContentPartEnum::HERO->label(),
            ContentPartEnum::HERO_CAROUSEL->label(),
            ContentPartEnum::NEWS->label(),
            ContentPartEnum::CALENDAR->label() => 2,
            // Mirrors useBlockTitleLevel() in usePageHeading.ts.
            ContentPartEnum::TIMETABLE->label() => $this->looseTitleLevel(),
            ContentPartEnum::FORM->label() => ($options['showTitle'] ?? false) ? $this->looseTitleLevel() : null,
            ContentPartEnum::INSTITUTION_LIST->label(),
            ContentPartEnum::SPOTIFY_EMBED->label() => filled($part['json_content']['title'] ?? null) ? 2 : null,
            default => $hasTitle ? $chosen : null,
        };
    }

    private function looseTitleLevel(): int
    {
        return min(4, ($this->sectionLevel ?? 1) + 1);
    }
}
