import { readdirSync, readFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

import { describe, expect, it } from 'vite-plus/test';

/** A `:has()` rule that ends in `*` restyles the whole page on every inserted element (.ai/rules/css.md). */
const root = resolve(dirname(fileURLToPath(import.meta.url)), '../..');

const read = (folder: string, extension: RegExp): string[] =>
  readdirSync(resolve(root, folder), { recursive: true, encoding: 'utf-8' })
    .filter((path) => extension.test(path) && !path.includes('__tests__'))
    .map((path) => readFileSync(resolve(root, folder, path), 'utf-8'));

const css = read('css', /\.css$/)
  .join('\n')
  .replace(/\/\*[\s\S]*?\*\//g, '');
const hasClasses = new Set(
  read('js', /\.(vue|ts)$/).flatMap(
    (source) => source.match(/(?<=[\s'"`])(?:[\w-]+:)*(?:group-|peer-)?has-\[[^\s'"`]+/g) ?? [],
  ),
);

function utilityBlock(name: string): string {
  const start = css.indexOf(`@utility ${name} {`);
  return start === -1 ? '' : css.slice(start, css.indexOf('\n}', start));
}

describe(':has() selectors', () => {
  it('finds the classes it checks', () => {
    expect([...hasClasses].some((name) => name.endsWith(':u-pending-cell'))).toBe(true);
  });

  it('never style every child from a class', () => {
    const everyChild = [...hasClasses].filter((name) => /:\*{1,2}:|:\[&[^\]]*\*\]:/.test(name));
    expect(everyChild).toEqual([]);
  });

  it('never use a utility that styles every child', () => {
    const utilities = new Set(
      [...hasClasses]
        .map((name) => name.split(':').at(-1)!)
        .filter((name) => name.startsWith('u-')),
    );
    expect([...utilities].filter((name) => /\*\s*[,{]/.test(utilityBlock(name)))).toEqual([]);
  });

  it('never end in * in a stylesheet', () => {
    expect(css.match(/:has\([^{};]*[\s>+~]\*\s*[,{]/g) ?? []).toEqual([]);
  });
});
