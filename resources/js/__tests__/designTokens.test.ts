import { readdirSync, readFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

import { describe, expect, it } from 'vite-plus/test';

/**
 * Guards the colour-system token list (.ai/rules/css.md)
 * so a rename can't silently drop a role or category — the "snapshot test" the rules doc asks
 * for. Contrast itself is checked in Storybook (DesignTokens.stories.ts, a11y: 'error'), not
 * here: jsdom has no CSS cascade, so this only asserts the tokens exist and are wired the way
 * the rules require — var()-indirected in the Tailwind mapping, not inlined, so a surface could
 * re-scope them later.
 */
function readCssImportGraph(path: string): string {
  return readFileSync(path, 'utf-8').replace(
    /@import ['"](\.\/[^'"]+\.css)['"];/g,
    (_, importPath: string) => readCssImportGraph(resolve(dirname(path), importPath)),
  );
}

const appCssPath = resolve(dirname(fileURLToPath(import.meta.url)), '../../css/app.css');
const css = readCssImportGraph(appCssPath);

const ROLES = ['neutral', 'info', 'progress', 'attention', 'success', 'danger'] as const;
const CATEGORIES = Array.from({ length: 8 }, (_, i) => i + 1);

describe('status role tokens', () => {
  it.each(ROLES)('%s is defined in :root and .dark with text/surface/border', (role) => {
    const rootBlock = css.match(/:root\s*\{([\s\S]*?)\n\}/)?.[1] ?? '';
    const darkBlock = css.match(/\n\.dark\s*\{([\s\S]*?)\n\}/)?.[1] ?? '';

    for (const block of [rootBlock, darkBlock]) {
      expect(block).toMatch(new RegExp(`--status-${role}:\\s*oklch`));
      expect(block).toMatch(new RegExp(`--status-${role}-surface:\\s*oklch`));
    }
    // -border is a color-mix of its own role's text token, declared once (:root) — reused via
    // the cascade rather than restated per theme, see base-tokens.css's comment.
    expect(rootBlock).toMatch(
      new RegExp(`--status-${role}-border:\\s*color-mix\\(in oklab, var\\(--status-${role}\\)`),
    );
  });

  it.each(ROLES)('%s is mapped through var(), not inlined, in the Tailwind theme', (role) => {
    expect(css).toMatch(new RegExp(`--color-status-${role}:\\s*var\\(--status-${role}\\);`));
    expect(css).toMatch(
      new RegExp(`--color-status-${role}-surface:\\s*var\\(--status-${role}-surface\\);`),
    );
    expect(css).toMatch(
      new RegExp(`--color-status-${role}-border:\\s*var\\(--status-${role}-border\\);`),
    );
  });
});

describe('categorical tokens', () => {
  it.each(CATEGORIES)('--cat-%i is defined in :root and .dark', (n) => {
    const rootBlock = css.match(/:root\s*\{([\s\S]*?)\n\}/)?.[1] ?? '';
    const darkBlock = css.match(/\n\.dark\s*\{([\s\S]*?)\n\}/)?.[1] ?? '';

    expect(rootBlock).toMatch(new RegExp(`--cat-${n}:\\s*oklch`));
    expect(darkBlock).toMatch(new RegExp(`--cat-${n}:\\s*oklch`));
  });

  it.each(CATEGORIES)(
    '--cat-%i is mapped through var(), not inlined, in the Tailwind theme',
    (n) => {
      expect(css).toMatch(new RegExp(`--color-cat-${n}:\\s*var\\(--cat-${n}\\);`));
    },
  );

  it('no two categorical hues are closer than 25° apart', () => {
    const hues = CATEGORIES.map((n) => {
      const match = css.match(
        new RegExp(`--cat-${n}:\\s*oklch\\([\\d.]+\\s+[\\d.]+\\s+([\\d.]+)\\)`),
      );
      if (!match) {
        throw new Error(`--cat-${n} not found`);
      }
      return Number(match[1]);
    });

    for (let i = 0; i < hues.length; i++) {
      for (let j = i + 1; j < hues.length; j++) {
        const diff = Math.abs(hues[i] - hues[j]);
        const circularDiff = Math.min(diff, 360 - diff);
        expect(circularDiff).toBeGreaterThanOrEqual(25);
      }
    }
  });
});

const jsRoot = resolve(dirname(appCssPath), '../js');
const sources = readdirSync(jsRoot, { recursive: true, encoding: 'utf-8' })
  .filter(
    (path) =>
      /\.(vue|ts)$/.test(path) &&
      !/\.(test|stories)\.ts$|__tests__|^mocks\/|^tests\/|DesignTokens\.vue$/.test(path),
  )
  .map((path) => ({ path, code: readFileSync(resolve(jsRoot, path), 'utf-8') }));

describe('every token has a use', () => {
  // Built from a number (`var(--cat-${category})`) or from the mark's name, so no source spells them out.
  const COMPOSED = /^(cat-\d|season-)/;
  // Read by vue-sonner's own stylesheet.
  const TOAST = /^(success|info|warning|error)-(bg|border|text)$/;
  const everything = `${sources.map(({ code }) => code).join('\n')}\n${css.replace(/^\s*--color-([\w-]+):\s*var\(--\1\);$/gm, '')}`;
  const declared = [
    ...new Set([...css.matchAll(/^\s*--([\w-]+):/gm)].map((match) => match[1]!)),
  ].filter(
    (name) =>
      !COMPOSED.test(name) &&
      !TOAST.test(name) &&
      !/^(color|normal|border-radius|pending|default)/.test(name),
  );

  // Tailwind's own scale: a surface sets every step, used or not, so none falls back to a rounded default.
  const SCALES = /^(radius|text)-/;

  it.each(declared.filter((name) => !SCALES.test(name)))('--%s', (name) => {
    const utility = name.replace(/^(font|animate|scale|duration)-/, '');
    const prefix =
      name === utility
        ? '(?:bg|text|border(?:-[a-z])?|ring|fill|stroke|from|via|to|outline|decoration|shadow|divide|caret|accent)-'
        : `${name.slice(0, -utility.length)}`;

    expect(everything).toMatch(
      new RegExp(`\\(--${name}\\b(?!-)|(?<![\\w-])${prefix}${utility}(?![\\w-])`),
    );
  });
});

describe('the public site', () => {
  const publicSources = sources.filter(({ path }) =>
    /(^|\/)(Public|Brand|RichContent)\//.test(path),
  );

  it('has one typeface; mono is for machine text in admin', () => {
    expect(
      publicSources.filter(({ code }) => /\bfont-mono\b/.test(code)).map(({ path }) => path),
    ).toEqual([]);
  });

  it('never uses plain `rounded`, a fixed 4px that ignores the square corners', () => {
    const plain = /class="[^"]*(?<![\w-])rounded(?![\w-])[^"]*"/;

    expect(publicSources.filter(({ code }) => plain.test(code)).map(({ path }) => path)).toEqual(
      [],
    );
  });
});
