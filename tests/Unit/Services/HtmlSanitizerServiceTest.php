<?php

use App\Services\HtmlSanitizerService;

beforeEach(function (): void {
    $this->sanitizer = new HtmlSanitizerService;
});

describe('rich content: legitimate editor output survives', function (): void {
    /**
     * The allowlist mirrors Tiptap's `full` preset. If any of these are dropped,
     * saving a problem or an agenda note silently deletes the author's content —
     * which is a worse outcome than the XSS we are guarding against.
     */
    test('keeps every node the full preset can produce', function (string $html, string $expected): void {
        expect($this->sanitizer->sanitizeRichContent($html))->toContain($expected);
    })->with([
        'paragraph' => ['<p>Tekstas</p>', '<p>Tekstas</p>'],
        'heading h2' => ['<h2 id="tema">Tema</h2>', '<h2 id="tema">Tema</h2>'],
        'heading h3' => ['<h3 id="sub">Sub</h3>', '<h3 id="sub">Sub</h3>'],
        'heading h4' => ['<h4 id="sub-point">Sub point</h4>', '<h4 id="sub-point">Sub point</h4>'],
        'heading size/accent class' => ['<h2 id="t" class="rc-h-md rc-h-accent-yellow">T</h2>', 'class="rc-h-md rc-h-accent-yellow"'],
        'paragraph alignment class' => ['<p class="rc-align-center">T</p>', '<p class="rc-align-center">T</p>'],
        'dot tag (filled)' => ['<span class="rc-tag rc-tag-filled rc-tag-yellow">Maskotė</span>', '<span class="rc-tag rc-tag-filled rc-tag-yellow">Maskotė</span>'],
        'dot tag (plain)' => ['<span class="rc-tag rc-tag-plain rc-tag-green">Live</span>', '<span class="rc-tag rc-tag-plain rc-tag-green">Live</span>'],
        'bold' => ['<p><strong>bold</strong></p>', '<strong>bold</strong>'],
        'italic' => ['<p><em>italic</em></p>', '<em>italic</em>'],
        'strike' => ['<p><s>gone</s></p>', '<s>gone</s>'],
        'underline' => ['<p><u>under</u></p>', '<u>under</u>'],
        'subscript' => ['<p>H<sub>2</sub>O</p>', '<sub>2</sub>'],
        'superscript' => ['<p>x<sup>2</sup></p>', '<sup>2</sup>'],
        'inline code' => ['<p><code>$x</code></p>', '<code>$x</code>'],
        'blockquote' => ['<blockquote><p>cite</p></blockquote>', '<blockquote>'],
        'horizontal rule' => ['<p>a</p><hr><p>b</p>', '<hr'],
        'bullet list' => ['<ul><li>vienas</li></ul>', '<li>vienas</li>'],
        'ordered list' => ['<ol><li>pirmas</li></ol>', '<li>pirmas</li>'],
        'link' => ['<p><a href="https://vusa.lt">VU SR</a></p>', 'href="https://vusa.lt"'],
        'image' => ['<img src="/uploads/foto.png" alt="Foto" width="640">', 'src="/uploads/foto.png"'],
        'image alt text' => ['<img src="/uploads/foto.png" alt="Aprašymas">', 'alt="Aprašymas"'],
        // The `=` padding comes back HTML-encoded as `&#61;`, which the browser
        // decodes on parse — the image still resolves.
        'base64 image' => [
            '<img src="data:image/png;base64,iVBORw0KGgo=" alt="inline">',
            'src="data:image/png;base64,iVBORw0KGgo',
        ],
        'image alignment' => ['<img src="/a.png" data-align="left">', 'data-align="left"'],
        'video' => ['<video controls="true" src="/uploads/klipas.mp4"></video>', 'src="/uploads/klipas.mp4"'],
        'youtube embed' => [
            '<div data-youtube-video><iframe src="https://www.youtube.com/embed/abc123"></iframe></div>',
            'src="https://www.youtube.com/embed/abc123"',
        ],
        'table cell' => ['<table><tbody><tr><td colspan="2">langelis</td></tr></tbody></table>', '<td colspan="2">'],
        'table header' => ['<table><thead><tr><th>Antraštė</th></tr></thead></table>', '<th>Antraštė</th>'],
    ]);

    /**
     * Not producible by the current editor, but present in legacy and imported
     * HTML (calendar descriptions synced from external feeds, pre-Tiptap news).
     * Symfony's sanitizer drops a disallowed element together with its text, so
     * omitting these deletes whole paragraphs the first time a record is re-saved.
     */
    test('keeps legacy and imported structural elements', function (string $html, string $expected): void {
        expect($this->sanitizer->sanitizeRichContent($html))->toContain($expected);
    })->with([
        'heading h1' => ['<h1>Pavadinimas</h1>', '<h1>Pavadinimas</h1>'],
        'heading h5' => ['<h5>Smulkiau</h5>', '<h5>Smulkiau</h5>'],
        'heading h6' => ['<h6>Dar smulkiau</h6>', '<h6>Dar smulkiau</h6>'],
        'preformatted' => ['<pre>  lygiuota  </pre>', '<pre>'],
        'nested text in a heading' => ['<h1>Su <strong>paryškinimu</strong></h1>', '<strong>paryškinimu</strong>'],
        'table colgroup' => [
            '<table><colgroup><col span="2"></colgroup><tbody><tr><td>a</td></tr></tbody></table>',
            '<colgroup>',
        ],
    ]);

    test('a disallowed element still cannot smuggle script through a heading', function (): void {
        expect($this->sanitizer->sanitizeRichContent('<h1 onclick="alert(1)">Antraštė</h1>'))
            ->toContain('Antraštė')
            ->not->toContain('onclick');
    });

    test('keeps a full document intact', function (): void {
        $html = '<h2 id="t">Problema</h2><p>Aprašymas su <strong>bold</strong> ir '
            .'<a href="https://vusa.lt">nuoroda</a>.</p>'
            .'<img src="/uploads/a.png" alt="A">'
            .'<table><tbody><tr><td>1</td></tr></tbody></table>';

        $clean = $this->sanitizer->sanitizeRichContent($html);

        expect($clean)
            ->toContain('<h2 id="t">Problema</h2>')
            ->toContain('<strong>bold</strong>')
            ->toContain('href="https://vusa.lt"')
            ->toContain('src="/uploads/a.png"')
            ->toContain('<td>1</td>');
    });
});

describe('rich content: hostile markup is removed', function (): void {
    test('strips dangerous constructs', function (string $html, string $forbidden): void {
        expect($this->sanitizer->sanitizeRichContent($html))->not->toContain($forbidden);
    })->with([
        'script tag' => ['<p>hi</p><script>alert(1)</script>', '<script'],
        'img onerror' => ['<img src="x" onerror="alert(1)">', 'onerror'],
        'body onload' => ['<p onmouseover="alert(1)">hover</p>', 'onmouseover'],
        'javascript href' => ['<a href="javascript:alert(1)">click</a>', 'javascript:'],
        'inline style' => ['<p style="position:fixed;top:0">overlay</p>', 'style='],
        'iframe from another host' => [
            '<iframe src="https://evil.example/phish"></iframe>',
            'evil.example',
        ],
        'form' => ['<form action="https://evil.example"><input name="pw"></form>', '<form'],
        'object' => ['<object data="evil.swf"></object>', '<object'],
    ]);

    test('an anchor is forced to rel=noopener', function (): void {
        expect($this->sanitizer->sanitizeRichContent('<a href="https://x.lt">x</a>'))
            ->toContain('rel="noopener noreferrer nofollow"');
    });

    test('a data: URI cannot smuggle a script through an iframe', function (): void {
        $clean = $this->sanitizer->sanitizeRichContent(
            '<iframe src="data:text/html,<script>alert(1)</script>"></iframe>'
        );

        expect($clean)->not->toContain('alert(1)');
    });
});

describe('comment profile is unchanged', function (): void {
    test('still strips script from a comment body', function (): void {
        expect($this->sanitizer->sanitizeCommentBody('<p>hi</p><script>alert(1)</script>'))
            ->toBe('<p>hi</p>');
    });

    test('does not gain rich-content elements', function (): void {
        expect($this->sanitizer->sanitizeCommentBody('<h2>Big</h2><img src="/a.png">'))
            ->not->toContain('<h2>')
            ->not->toContain('<img');
    });
});

describe('inline marks with links', function (): void {
    test('unwraps paragraphs and keeps only safe inline HTML', function (): void {
        $html = '<p><strong onclick="bad()">Svarbu</strong> <b>B</b> <em>E</em> <i>I</i> <u>U</u>'
            .' <a href="javascript:bad()">Bad link</a><script>bad()</script><img src="/image.png"></p>';

        expect($this->sanitizer->sanitizeInlineMarksWithLinks($html))
            ->toBe('<strong>Svarbu</strong> <b>B</b> <em>E</em> <i>I</i> <u>U</u> Bad link');
    });

    test('keeps safe links and replaces user supplied rel', function (string $url): void {
        $html = '<a href="'.$url.'" rel="opener" target="_blank" data-knowledge-id="12">Link</a>';

        $clean = $this->sanitizer->sanitizeInlineMarksWithLinks($html);

        expect(html_entity_decode($clean, ENT_QUOTES | ENT_HTML5, 'UTF-8'))->toContain('href="'.$url.'"');
        expect($clean)
            ->toContain(' rel="noopener noreferrer nofollow">Link</a>')
            ->not->toContain('target=')
            ->not->toContain('data-knowledge-id=');
    })->with(['https://vusa.lt', 'http://vusa.lt', 'mailto:info@vusa.lt', '/apie']);
});

describe('comment formatting round trip', function (): void {
    test('preserves the supported comment HTML', function (string $html, string $expected): void {
        expect($this->sanitizer->sanitizeCommentBody($html))->toContain($expected);
    })->with([
        'marks and line breaks' => ['<p><strong>B</strong><em>I</em><u>U</u><s>S</s><br>Next</p>', '<strong>B</strong><em>I</em><u>U</u><s>S</s><br />Next'],
        'nested lists and numbering' => ['<ul><li><p>First</p><ol start="3"><li><p>Third</p></li></ol></li></ul>', '<ol start="3"><li><p>Third</p></li></ol>'],
        'relative link' => ['<a href="/mano/meetings">Meeting</a>', 'href="/mano/meetings"'],
        'mention identity' => ['<span class="comment-mention" data-type="mention" data-id="u1" data-label="Ona">@Ona</span>', 'data-id="u1"'],
    ]);

    test('keeps the comment security boundary', function (string $html, string $forbidden): void {
        expect($this->sanitizer->sanitizeCommentBody($html))->not->toContain($forbidden);
    })->with([
        'unsafe link' => ['<a href="javascript:alert(1)">Bad</a>', 'javascript:'],
        'event handler' => ['<p onclick="alert(1)">Text</p>', 'onclick'],
        'inline styles' => ['<span style="position:fixed">Text</span>', 'style='],
        'image' => ['<img src="https://example.com/a.png">', '<img'],
        'iframe' => ['<iframe src="https://example.com"></iframe>', '<iframe'],
        'quote' => ['<blockquote><p>Quote</p></blockquote>', '<blockquote'],
        'code' => ['<code>Code</code>', '<code'],
    ]);
});
