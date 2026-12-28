import { existsSync, readdirSync, readFileSync, statSync } from 'node:fs';
import { basename, dirname, join, relative, resolve } from 'node:path';

import { describe, expect, it } from 'vite-plus/test';

const root = process.cwd();
const js = join(root, 'resources/js');
const sources = new Map<string, string>();

function read(file: string): string {
  if (!sources.has(file)) sources.set(file, readFileSync(file, 'utf8'));
  return sources.get(file)!;
}

const isSource = (file: string): boolean =>
  /\.(vue|ts)$/.test(file) && !/\.(test|stories|d)\.ts$/.test(file);

function pagesIn(dir: string): string[] {
  return readdirSync(dir, { withFileTypes: true }).flatMap((entry) => {
    const path = join(dir, entry.name);
    if (entry.isDirectory()) return entry.name === '__tests__' ? [] : pagesIn(path);
    return isSource(path) ? [path] : [];
  });
}

function resolveImport(from: string, specifier: string): string | undefined {
  const base = specifier.startsWith('@/')
    ? join(js, specifier.slice(2))
    : resolve(dirname(from), specifier);
  return ['', '.ts', '.vue', '/index.ts']
    .map((suffix) => base + suffix)
    .find((path) => existsSync(path) && statSync(path).isFile());
}

/** Page content blocks import their editing halves, which mount only while an admin edits. Visitors never load these. */
const EDITING_MODULES = new RegExp(
  `^Components/(?:${[
    '(?:TipTap|FileManager|Pickers|AdminForms)/',
    'Search/adminSearchCollections',
    'RichContent/(?:Editor/|Types/index\\.ts|RCIconSelect)',
    'RichContent/RCHeroSection/Hero(?:Buttons?Editable|ButtonHotspot|ImageHotspot|Form)',
    'RichContent/RCHeroCarousel/HeroCarousel(?:Image|SlideSettings)Hotspot',
    'RichContent/RCContentGrid/RCGrid(?:Row|Column)Options',
  ].join('|')})`,
);

/** Labels visitors never see: block editing controls, and the wiki link only the admin graph supplies. */
const isEditingLabel = (file: string, key: string): boolean =>
  (file.startsWith('Components/RichContent/') && key.startsWith('rich-content.')) ||
  key === 'learning.wiki.structure_read';

/** Every module an entry can load, through static and dynamic imports. */
function reachable(entries: string[], boundary?: RegExp): Set<string> {
  const seen = new Set<string>();
  const queue = [...entries];

  while (queue.length) {
    const file = queue.pop()!;
    if (seen.has(file) || !isSource(basename(file))) continue;
    seen.add(file);
    for (const [, , specifier] of read(file).matchAll(
      /(?:from\s*|import\s*\(?\s*)(['"])((?:@\/|\.)[^'"\n]+)\1/g,
    )) {
      const target = resolveImport(file, specifier!);
      if (target && !boundary?.test(relative(js, target))) queue.push(target);
    }
  }

  return seen;
}

function keysOf(scope: 'admin' | 'public'): Set<string> {
  return new Set(
    ['lt', 'en'].flatMap((lang) =>
      Object.keys(JSON.parse(readFileSync(join(root, `lang/php_${scope}_${lang}.json`), 'utf8'))),
    ),
  );
}

/** Calls that use a key only the other side has. */
function foreignKeys(
  files: Set<string>,
  own: Set<string>,
  other: Set<string>,
): { file: string; key: string }[] {
  const calls =
    /(?<![\w.])(?:\$t|\$tChoice|trans|transChoice|wTrans|wTransChoice)\(\s*(['"`])((?:\\.|(?!\1)[^\\])+)\1/g;

  return [...files].flatMap((file) =>
    [...read(file).matchAll(calls)]
      .map((match) => match[2]!.replace(/\\(.)/g, '$1').replaceAll('&quot;', '"'))
      .filter((key) => other.has(key) && !own.has(key))
      .map((key) => ({ file: relative(js, file), key })),
  );
}

describe('translation scopes', () => {
  const publicFiles = reachable(
    [join(js, 'public.ts'), join(js, 'ssr.ts'), ...pagesIn(join(js, 'Pages/Public'))],
    EDITING_MODULES,
  );
  const adminFiles = reachable([join(js, 'admin.ts'), ...pagesIn(join(js, 'Pages/Admin'))]);

  it('reaches components deep in each side', () => {
    expect(publicFiles).toContain(join(js, 'Components/Public/Nav/Mobile/MobileTenantPanel.vue'));
    expect(adminFiles).toContain(join(js, 'Components/Layouts/Shell/WorkspacePicker.vue'));
    expect(publicFiles).not.toContain(join(js, 'Components/Layouts/Shell/WorkspacePicker.vue'));
  });

  it('gives the public site every key its components use', () => {
    const missing = foreignKeys(publicFiles, keysOf('public'), keysOf('admin')).filter(
      ({ file, key }) => !isEditingLabel(file, key),
    );

    expect(missing).toEqual([]);
  });

  it('gives the admin side every key its components use', () => {
    expect(foreignKeys(adminFiles, keysOf('admin'), keysOf('public'))).toEqual([]);
  });
});
