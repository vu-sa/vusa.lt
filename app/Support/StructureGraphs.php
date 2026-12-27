<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

/**
 * The structure graphs the frontend draws, read from the same JSON files, so a saved
 * graph key or node id can be checked against what actually exists.
 */
class StructureGraphs
{
    /** @var array<string, array{title: array<string, string>, nodes: array<string, array<string, string>>}>|null */
    private static ?array $graphs = null;

    /** @return list<string> */
    public static function keys(): array
    {
        return array_keys(self::graphs());
    }

    public static function hasNode(string $graph, string $node): bool
    {
        return isset(self::graphs()[$graph]['nodes'][$node]);
    }

    /** "Vilniaus universitetas · Senatas"; the raw key once a graph or node is gone. */
    public static function label(string $graph, ?string $node, string $locale): string
    {
        $data = self::graphs()[$graph] ?? null;
        $title = $data['title'][$locale] ?? $graph;

        return $node === null ? $title : $title.' · '.($data['nodes'][$node][$locale] ?? $node);
    }

    public static function directory(): string
    {
        return resource_path('js/Components/StructureGraph/graphs');
    }

    /** @return array<string, array{title: array<string, string>, nodes: array<string, array<string, string>>}> */
    private static function graphs(): array
    {
        if (self::$graphs !== null) {
            return self::$graphs;
        }
        $graphs = [];
        foreach (File::json(self::directory().'/index.json') as $entry) {
            $graph = File::json(self::directory()."/{$entry['key']}.json");
            $graphs[$entry['key']] = ['title' => $entry['title'], 'nodes' => array_column($graph['nodes'], 'label', 'id')];
        }

        return self::$graphs = $graphs;
    }
}
