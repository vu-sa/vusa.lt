<?php

use App\Services\HtmlSanitizerService;
use App\Support\HeadingOutline;
use App\Tiptap\TiptapEditor;

function outlineText(int ...$levels): array
{
    return ['type' => 'tiptap', 'options' => null, 'json_content' => ['type' => 'doc', 'content' => array_map(
        fn (int $level): array => ['type' => 'heading', 'attrs' => ['level' => $level, 'id' => 'x'], 'content' => [['type' => 'text', 'text' => 'X']]],
        $levels,
    )]];
}

/** @return list<int> */
function outlineLevels(array $parts): array
{
    return collect(HeadingOutline::normalize($parts))->where('type', 'tiptap')
        ->flatMap(fn (array $part): array => array_column(array_column($part['json_content']['content'], 'attrs'), 'level'))
        ->values()->all();
}

it('closes gaps between authored heading levels', function (array $written, array $rendered): void {
    expect(outlineLevels([outlineText(...$written)]))->toBe($rendered);
})->with([
    'only h3' => [[3, 3], [2, 2]],
    'h3 with h4 below' => [[3, 4, 4, 3], [2, 3, 3, 2]],
    'h3 before the first h2' => [[3, 2, 3], [2, 2, 3]],
    'h4 straight under h2' => [[2, 4, 4, 2], [2, 3, 3, 2]],
    'legacy h1 is shown as h2' => [[1, 3], [1, 3]],
    'complete outline' => [[2, 3, 4, 2], [2, 3, 4, 2]],
]);

it('reads the outline across blocks', function (array $block, array $rendered): void {
    expect(outlineLevels([$block, outlineText(3)]))->toBe($rendered);
})->with([
    'titled block' => [['type' => 'shadcn-accordion', 'json_content' => [], 'options' => ['title' => 'DUK']], [3]],
    'untitled block' => [['type' => 'shadcn-accordion', 'json_content' => [], 'options' => null], [2]],
    'hero' => [['type' => 'hero', 'json_content' => [], 'options' => []], [3]],
    'earlier text' => [outlineText(2), [2, 3]],
]);

it('keeps the anchor and the written look of a moved heading', function (): void {
    $doc = HeadingOutline::normalize([outlineText(3)])[0]['json_content'];

    expect(app(HtmlSanitizerService::class)->sanitizeRichContent(new TiptapEditor()->setContent($doc)->getHTML()))
        ->toBe('<h2 id="x" class="rc-as-h3">X</h2>');
});
