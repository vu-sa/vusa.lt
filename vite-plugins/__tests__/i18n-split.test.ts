import { mkdirSync, mkdtempSync, readFileSync, rmSync, writeFileSync } from 'fs';
import { tmpdir } from 'os';
import { join } from 'path';

import { afterEach, describe, expect, it, vi } from 'vite-plus/test';

import { generateI18nTranslationFiles } from '../i18n-split';

let root: string;

function langWith(file: string, content: string): string {
  root = mkdtempSync(join(tmpdir(), 'i18n-split-'));
  mkdirSync(join(root, 'lang', 'admin', 'lt'), { recursive: true });
  writeFileSync(join(root, 'lang', 'admin', 'lt', file), content);
  return root;
}

afterEach(() => rmSync(root, { recursive: true, force: true }));

describe('generateI18nTranslationFiles', () => {
  it('fails a strict run on a translation file that does not parse, rather than shipping without its keys', () => {
    langWith('broken.php', "<?php return ['a' => 'b'");

    expect(() => generateI18nTranslationFiles(root, { languages: ['lt'], strict: true })).toThrow(
      /broken\.php/,
    );
  });

  it('only warns outside a strict run, so the dev server keeps serving', () => {
    vi.spyOn(console, 'warn').mockImplementation(() => {});
    vi.spyOn(console, 'log').mockImplementation(() => {});
    langWith('broken.php', "<?php return ['a' => 'b'");

    expect(() => generateI18nTranslationFiles(root, { languages: ['lt'] })).not.toThrow();
  });

  it('fails a strict run on malformed JSON too', () => {
    langWith('ok.php', "<?php return ['a' => 'b'];");
    writeFileSync(join(root, 'lang', 'admin', 'lt.json'), '{"a": ');

    expect(() => generateI18nTranslationFiles(root, { languages: ['lt'], strict: true })).toThrow(
      /lt\.json/,
    );
  });

  it('gives each side its own and the shared sentence keys, never the other side’s', () => {
    vi.spyOn(console, 'log').mockImplementation(() => {});
    langWith('forms.php', "<?php return ['save' => 'Išsaugoti'];");
    for (const scope of ['shared', 'public'])
      mkdirSync(join(root, 'lang', scope), { recursive: true });
    for (const scope of ['shared', 'admin', 'public']) {
      writeFileSync(join(root, 'lang', scope, 'lt.json'), JSON.stringify({ [scope]: scope }));
    }

    generateI18nTranslationFiles(root, { languages: ['lt'], strict: true });

    const generated = (scope: string) =>
      JSON.parse(readFileSync(join(root, 'lang', `php_${scope}_lt.json`), 'utf-8'));
    expect(generated('admin')).toEqual({
      shared: 'shared',
      admin: 'admin',
      'forms.save': 'Išsaugoti',
    });
    expect(generated('public')).toEqual({ shared: 'shared', public: 'public' });
  });
});
