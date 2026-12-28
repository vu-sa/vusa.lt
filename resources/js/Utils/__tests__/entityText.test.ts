import { flushPromises } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import adminEn from '../../../../lang/php_admin_en.json';
import adminLt from '../../../../lang/php_admin_lt.json';

const catalogues: Record<string, Record<string, string>> = { lt: adminLt, en: adminEn };
interface Translator {
  trans: (...args: unknown[]) => string;
  transChoice: (...args: unknown[]) => string;
  setLanguage: (language: { lang: string; messages: Record<string, string> }) => void;
}

const { active } = vi.hoisted(() => ({ active: { translator: null as Translator | null } }));

vi.mock('laravel-vue-i18n', () => ({
  trans: (...args: unknown[]) => active.translator!.trans(...args),
  transChoice: (...args: unknown[]) => active.translator!.transChoice(...args),
}));

/** The real package, so the test covers its plural rules and `:Many` capitals. */
async function speak(lang: 'lt' | 'en'): Promise<void> {
  const { I18n } = await vi.importActual<{ I18n: new (options: object) => Translator }>(
    'laravel-vue-i18n',
  );
  const translator = new I18n({ lang, resolve: () => ({ default: catalogues[lang] }) });
  // The constructor starts its own load; let it settle so it cannot overwrite ours.
  await flushPromises();
  translator.setLanguage({ lang, messages: catalogues[lang]! });
  active.translator = translator;
}

// tests/setup.ts replaces the helper for every other spec.
const { entityText } = await vi.importActual<typeof import('../entityText')>('@/Utils/entityText');

describe('entityText in Lithuanian', () => {
  beforeEach(() => speak('lt'));

  it.each([
    ['new', 'news', 'Nauja naujiena'],
    ['new', 'page', 'Naujas puslapis'],
    ['all', 'institution', 'Visos institucijos'],
    ['all', 'tenant', 'Visi padaliniai'],
    ['search', 'news', 'Ieškoti naujienų'],
    ['empty', 'eventType', 'Renginių tipų dar nėra'],
    ['empty_trash', 'tag', 'Šiukšliadėžėje žymų nėra'],
    ['not_found', 'meeting', 'Posėdžių nerasta'],
    ['edit', 'duty', 'Redaguoti pareigybę'],
    ['delete', 'resource', 'Ištrinti išteklių'],
  ] as const)('%s %s', (action, entity, text) => {
    expect(entityText(action, entity)).toBe(text);
  });

  it.each([
    [1, 'žyma'],
    [2, 'žymos'],
    [10, 'žymų'],
    [11, 'žymų'],
    [21, 'žyma'],
    [22, 'žymos'],
  ])('counts %i %s', (count, noun) => {
    expect(active.translator!.transChoice('entities.tag.model', count)).toBe(noun);
  });
});

describe('entityText in English', () => {
  beforeEach(() => speak('en'));

  it.each([
    ['new', 'news', 'New news article'],
    ['search', 'duty', 'Search duties'],
    ['empty', 'eventType', 'No event types yet'],
    ['edit', 'duty', 'Edit duty'],
  ] as const)('%s %s', (action, entity, text) => {
    expect(entityText(action, entity)).toBe(text);
  });
});
