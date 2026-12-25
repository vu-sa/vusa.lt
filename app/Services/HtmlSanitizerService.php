<?php

namespace App\Services;

use App\Services\HtmlSanitizer\EmbedSourceSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Sanitizes user-authored HTML before it is persisted, so stored content can be
 * rendered with `v-html` / `{!! !!}` without allowing script injection.
 */
class HtmlSanitizerService
{
    private readonly HtmlSanitizer $commentSanitizer;

    private readonly HtmlSanitizer $richContentSanitizer;

    private readonly HtmlSanitizer $inlineMarksSanitizer;

    private readonly HtmlSanitizer $inlineMarksWithLinksSanitizer;

    public function __construct()
    {
        $this->commentSanitizer = new HtmlSanitizer($this->commentConfig());
        $this->richContentSanitizer = new HtmlSanitizer($this->richContentConfig());
        $this->inlineMarksSanitizer = new HtmlSanitizer((new HtmlSanitizerConfig)
            ->allowElement('strong')->allowElement('b')->allowElement('em')->allowElement('i')->allowElement('u')
            ->allowElement('a', ['href', 'data-knowledge-id'])
            ->allowLinkSchemes(['https', 'http'])
            ->allowRelativeLinks()
            ->blockElement('p')
            ->withMaxInputLength(10_000));
        $this->inlineMarksWithLinksSanitizer = new HtmlSanitizer((new HtmlSanitizerConfig)
            ->allowElement('strong')->allowElement('b')->allowElement('em')->allowElement('i')->allowElement('u')
            ->allowElement('a', ['href'])
            ->allowLinkSchemes(['https', 'http', 'mailto'])
            ->allowRelativeLinks()
            ->forceAttribute('a', 'rel', 'noopener noreferrer nofollow')
            ->blockElement('p')
            ->withMaxInputLength(20_000));
    }

    /**
     * Sanitize a comment body produced by the Tiptap discussion editor.
     *
     * Keeps the editor's formatting marks, lists, links and @mention spans
     * (whose `data-id` drives notifications) while stripping everything else.
     */
    public function sanitizeCommentBody(string $html): string
    {
        return trim($this->commentSanitizer->sanitize($html));
    }

    /**
     * Sanitize HTML produced by the Tiptap editor's `full` preset — the one
     * behind `MultiLocaleTiptapFormItem`, used for problems and agenda notes.
     *
     * The allowlist deliberately mirrors `createFullExtensions()` in
     * `resources/js/Components/TipTap/extensions/presets.ts`: anything the
     * editor can legitimately produce must survive a round-trip, or saving a
     * record would silently delete the author's content.
     *
     * Known, accepted losses: `style` is stripped everywhere (it is the classic
     * CSS-injection vector), so the `<video>` node loses its inline
     * `width: 100%` and falls back to the stylesheet.
     */
    public function sanitizeRichContent(string $html): string
    {
        return trim($this->richContentSanitizer->sanitize($html));
    }

    /**
     * Sanitize a one-line field from the Tiptap `marks` preset (an article summary): only inline
     * marks and wiki links survive, and the editor's wrapping paragraph is unwrapped so it can sit
     * inside a card. Any other link keeps just its text.
     */
    public function sanitizeInlineMarks(string $html): string
    {
        $sanitized = $this->inlineMarksSanitizer->sanitize($html);

        return trim((string) preg_replace('#<a\b(?![^>]*\bdata-knowledge-id=)[^>]*>(.*?)</a>#s', '$1', $sanitized));
    }

    public function sanitizeInlineMarksWithLinks(string $html): string
    {
        $sanitized = $this->inlineMarksWithLinksSanitizer->sanitize($html);

        return trim((string) preg_replace('#<a rel="noopener noreferrer nofollow">(.*?)</a>#s', '$1', $sanitized));
    }

    /**
     * The same field for a place that is itself a link (a card or list row), where a nested link is invalid.
     */
    public static function withoutLinks(string $inlineHtml): string
    {
        return (string) preg_replace('#</?a\b[^>]*>#', '', $inlineHtml);
    }

    private function commentConfig(): HtmlSanitizerConfig
    {
        return (new HtmlSanitizerConfig)
            ->allowElement('p')
            ->allowElement('br')
            ->allowElement('strong')
            ->allowElement('b')
            ->allowElement('em')
            ->allowElement('i')
            ->allowElement('s')
            ->allowElement('u')
            ->allowElement('ul')
            ->allowElement('ol', ['start'])
            ->allowElement('li')
            ->allowElement('a', ['href', 'class'])
            ->allowElement('span', ['class'])
            ->allowAttribute('data-id', 'span')
            ->allowAttribute('data-type', 'span')
            ->allowAttribute('data-label', 'span')
            ->allowLinkSchemes(['https', 'http', 'mailto'])
            ->allowRelativeLinks()
            ->forceAttribute('a', 'rel', 'noopener noreferrer nofollow')
            ->withMaxInputLength(500_000);
    }

    private function richContentConfig(): HtmlSanitizerConfig
    {
        $config = (new HtmlSanitizerConfig)
            // Blocks (StarterKit, minus the disabled codeBlock). `class` on `p` carries
            // the `align` attribute (App\Tiptap\TextAlign).
            ->allowElement('p', ['class'])
            ->allowElement('br')
            ->allowElement('hr')
            ->allowElement('blockquote')
            ->allowElement('ul')
            ->allowElement('ol')
            ->allowElement('li')
            ->allowElement('code')
            ->allowElement('pre')
            // Allow CustomHeading attributes (id for anchors, class for styling).
            ->allowElement('h2', ['id', 'class'])
            ->allowElement('h3', ['id', 'class'])
            ->allowElement('h4', ['id', 'class'])
            // Allow h1/h5/h6 so Symfony sanitizer does not drop legacy heading elements and their text.
            ->allowElement('h1', ['id', 'class'])
            ->allowElement('h5', ['id', 'class'])
            ->allowElement('h6', ['id', 'class'])
            // Inline marks
            ->allowElement('strong')
            ->allowElement('b')
            ->allowElement('em')
            ->allowElement('i')
            ->allowElement('s')
            ->allowElement('u')
            ->allowElement('sub')
            ->allowElement('sup')
            ->allowElement('span', ['class'])
            ->allowElement('a', ['href', 'class', 'target'])
            // Wiki links: the id is what the knowledge base indexes and previews.
            ->allowAttribute('data-knowledge-id', 'a')
            // AccessibleImage
            ->allowElement('img', ['src', 'alt', 'title', 'width', 'height', 'class', 'loading'])
            ->allowAttribute('data-align', 'img')
            // Video
            ->allowElement('video', ['src', 'controls', 'width', 'height'])
            ->allowElement('source', ['src', 'type'])
            // Youtube renders an <iframe> inside a marker <div>
            ->allowElement('div', ['class'])
            ->allowAttribute('data-youtube-video', 'div')
            ->allowElement('iframe', ['src', 'width', 'height', 'title', 'allow', 'allowfullscreen', 'frameborder'])
            // TableKit
            ->allowElement('table', ['class'])
            // Not emitted by TableKit, but present in pasted/imported tables — and
            // a dropped <colgroup> takes its <col> children's layout with it.
            ->allowElement('colgroup', ['span'])
            ->allowElement('col', ['span', 'width'])
            ->allowElement('thead')
            ->allowElement('tbody')
            ->allowElement('tfoot')
            ->allowElement('tr', ['class'])
            ->allowElement('th', ['colspan', 'rowspan', 'colwidth', 'align', 'class'])
            ->allowElement('td', ['colspan', 'rowspan', 'colwidth', 'align', 'class'])
            ->allowLinkSchemes(['https', 'http', 'mailto'])
            // Uploaded files (e.g. `/uploads/files/...`) are linked by app-relative
            // paths — without this, Symfony strips the `href` and the link vanishes.
            ->allowRelativeLinks()
            // `data:` is required — AccessibleImage is configured with
            // `allowBase64: true`, and a data: URI in an <img src> is not a
            // script-execution context.
            ->allowMediaSchemes(['https', 'http', 'data'])
            // Uploaded images are referenced by app-relative paths.
            ->allowRelativeMedias()
            ->forceAttribute('a', 'rel', 'noopener noreferrer nofollow')
            ->withMaxInputLength(500_000);

        // Image hosts stay unrestricted (editors paste from anywhere), so embeds
        // are pinned to YouTube separately. See EmbedSourceSanitizer.
        return $config->withAttributeSanitizer(new EmbedSourceSanitizer);
    }
}
