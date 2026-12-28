// @vitest-environment node
import { readdirSync, readFileSync } from 'node:fs';
import { join } from 'node:path';

import { describe, expect, it } from 'vite-plus/test';

/** Charts, number tiles and their panels: `.ai/rules/visual-text.md`. */
const VISUALS = [
  'Components/Statistics',
  'Components/Overview',
  'Components/Analytics',
  'Features/Admin/VisakStatistics',
  'Features/Admin/SiteAnalytics',
];
const root = join(process.cwd(), 'resources/js');
const strings: Record<string, string> = JSON.parse(
  readFileSync(join(process.cwd(), 'lang/php_admin_lt.json'), 'utf8'),
);

const files = VISUALS.flatMap((folder) =>
  readdirSync(join(root, folder), { recursive: true, encoding: 'utf8' })
    .filter((file) => file.endsWith('.vue'))
    .map((file) => join(folder, file)),
);

/** What the reader sees without asking: not the ⓘ, screen-reader summaries, labels or empty states. */
function visibleTemplate(source: string): string {
  return (source.split(/^<\/template>/m)[0] ?? '')
    .replace(/<template[^>]*#info>[\s\S]*?<\/template>/g, '')
    .replace(/<InfoHint[\s\S]*?(?:<\/InfoHint>|\/>)/g, '')
    .replace(/<EmptyState[\s\S]*?\/>/g, '')
    .replace(/<TooltipContent[\s\S]*?<\/TooltipContent>/g, '')
    .replace(/:(?:summary|aria-label|title|label)="[^"]*"/g, '');
}

function isSentence(text: string): boolean {
  return text
    .split('|')
    .some(
      (form) =>
        /[.!]$/.test(form.trim()) &&
        !/\sd\.$/.test(form.trim()) &&
        form.trim().split(/\s+/).length >= 4,
    );
}

describe('text in visuals', () => {
  it('tells a sentence from a label', () => {
    expect(isSentence('Tiek pat, kiek pernai.')).toBe(true);
    expect(isSentence('Aktyvūs per 30 d.')).toBe(false);
    expect(isSentence('Posėdžių nebuvo')).toBe(false);
  });

  it.each(files)('%s shows no sentences', (file) => {
    const template = visibleTemplate(readFileSync(join(root, file), 'utf8'));
    const shown = [...template.matchAll(/'([a-z_]+(?:\.[a-z0-9_]+)+)'/g)].map((match) => match[1]!);

    expect(shown.filter((key) => isSentence(strings[key] ?? ''))).toEqual([]);
  });
});
