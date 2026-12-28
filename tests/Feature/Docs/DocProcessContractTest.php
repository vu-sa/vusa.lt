<?php

use Illuminate\Support\Facades\File;
use Symfony\Component\Yaml\Yaml;

/**
 * A process page in `docs/darbu-eigos/` owns its steps. Its walkthrough and Storybook process point at the same step
 * ids, so a step that changes in one place fails here until the others follow.
 */

/** @return array<string, array{walkthrough: ?string, story: ?string, steps: array<string, string>, screenshots: list<string>}> */
function processPages(): array
{
    $pages = [];

    foreach (File::files(base_path('docs/darbu-eigos')) as $file) {
        preg_match('/\A---\R(.*?)\R---\R(.*)\z/s', $file->getContents(), $page);
        $frontmatter = Yaml::parse($page[1]);
        preg_match_all('/^### \d+\. .*\{#([a-z0-9-]+)\}\h*$/m', $page[2], $headings, PREG_OFFSET_CAPTURE);
        $steps = [];

        foreach ($headings[1] as $index => [$id, $offset]) {
            $rest = substr($page[2], $offset);
            $steps[$id] = preg_split('/^#{1,3} /m', $rest, 2)[0];
        }

        preg_match_all('/<DocScreenshot name="([^"]+)"/', $page[2], $screenshots);
        $pages['docs/darbu-eigos/'.$file->getFilename()] = [
            'walkthrough' => $frontmatter['walkthrough'] ?? null,
            'story' => $frontmatter['story'] ?? null,
            'steps' => $steps,
            'screenshots' => $screenshots[1],
        ];
    }

    return $pages;
}

/** @return list<array{process: string, step: string, shows: string}> */
function walkthroughSteps(string $path): array
{
    $source = File::get(base_path($path));
    preg_match_all("/walkthroughStep\(\\\$\w+, '([^']+)', '([^']+)', (?:shows: )?'([^']+)'\)/", $source, $calls, PREG_SET_ORDER);
    expect($calls)->toHaveCount(substr_count($source, 'walkthroughStep('), "{$path}: pass the process, step and label as plain strings");

    return array_map(fn (array $call): array => ['process' => $call[1], 'step' => $call[2], 'shows' => $call[3]], $calls);
}

/** @return list<string> */
function storySteps(string $path): array
{
    preg_match("/processSteps\((.*?)\]\)/s", File::get(base_path($path)), $strip);
    preg_match_all("/\{ id: '([^']+)'/", $strip[1] ?? '', $ids);

    return $ids[1];
}

it('walks through the same steps as the page', function (): void {
    foreach (processPages() as $path => $page) {
        if ($page['walkthrough'] === null) {
            continue;
        }

        $calls = walkthroughSteps($page['walkthrough']);
        expect(array_column($calls, 'step'))->toBe(array_keys($page['steps']), "{$path} and {$page['walkthrough']} list different steps")
            ->and(array_unique(array_column($calls, 'process')))->toHaveCount(1);

        foreach ($calls as ['step' => $step, 'shows' => $label]) {
            expect(str_contains($page['steps'][$step], "**{$label}**"))->toBeTrue("{$path}#{$step} does not mention **{$label}**");
        }

        $frames = array_map(fn (array $call): string => "{$call['process']}-{$call['step']}", $calls);
        expect(array_values(array_diff($page['screenshots'], $frames)))->toBe([], "{$path} shows pictures its walkthrough does not take");
    }
});

it('tells the story in the order of the page', function (): void {
    foreach (processPages() as $path => $page) {
        if ($page['story'] === null) {
            continue;
        }

        $story = storySteps($page['story']);
        expect(File::get(base_path($page['story'])))->toContain("', '".basename($path, '.md')."', [");
        expect($story)->not->toBeEmpty()
            ->toBe(array_values(array_intersect(array_keys($page['steps']), $story)), "{$page['story']} and {$path} disagree on the steps");
    }
});

it('gives every walkthrough and Storybook process a page', function (): void {
    $pages = collect(processPages());
    $relative = fn (string $file): string => str_replace(base_path().'/', '', $file);
    $walkthroughs = collect(File::glob(base_path('tests/Browser/Walkthroughs/*Test.php')))->map($relative);
    $stories = collect(File::allFiles(resource_path('js')))
        ->filter(fn (SplFileInfo $file): bool => str_ends_with($file->getFilename(), '.stories.ts')
            && str_contains((string) file_get_contents($file->getPathname()), "title: 'Admin/Processes/"))
        ->map(fn (SplFileInfo $file): string => $relative($file->getPathname()));

    expect($walkthroughs->sort()->values()->all())->toBe($pages->pluck('walkthrough')->filter()->sort()->values()->all())
        ->and($stories->sort()->values()->all())->toBe($pages->pluck('story')->filter()->sort()->values()->all());
});
