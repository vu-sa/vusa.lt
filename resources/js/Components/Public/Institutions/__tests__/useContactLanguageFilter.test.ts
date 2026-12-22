import { describe, expect, it } from 'vitest';

import { useContactLanguageFilter } from '../useContactLanguageFilter';

const contact = (id: string, ...languages: Array<string[] | null>) => ({ id, duties: languages.map(value => ({ languages: value })) });
const lithuanian = contact('lt', ['lt']);
const english = contact('en', ['en']);
const mixed = contact('mixed', ['lt', 'en']);

const filterFor = (contacts: ReturnType<typeof contact>[], locale = 'lt', enabled = true) =>
  useContactLanguageFilter(contacts, { enabled, locale });
const ids = (filter: ReturnType<typeof filterFor>) => filter.filtered.value.map(item => item.id);

describe('useContactLanguageFilter', () => {
  it('opens on everyone in Lithuanian and on English curators in English', () => {
    expect(ids(filterFor([lithuanian, english, mixed], 'lt'))).toEqual(['lt', 'en', 'mixed']);
    expect(ids(filterFor([lithuanian, english, mixed], 'en'))).toEqual(['en', 'mixed']);
  });

  it('lists mixed-language curators under both languages', () => {
    const filter = filterFor([lithuanian, english, mixed]);

    filter.language.value = 'lt';
    expect(ids(filter)).toEqual(['lt', 'mixed']);
    filter.language.value = 'en';
    expect(ids(filter)).toEqual(['en', 'mixed']);
  });

  it('lets an English visitor see everyone', () => {
    const filter = filterFor([lithuanian, english], 'en');

    filter.language.value = 'all';
    expect(ids(filter)).toEqual(['lt', 'en']);
  });

  it.each([
    ['everyone mentors in Lithuanian', [lithuanian, lithuanian]],
    ['everyone mentors in both', [mixed, mixed]],
    ['nobody has a language', [contact('chair', null)]],
  ])('is hidden and lists everyone when %s', (_, contacts) => {
    const filter = filterFor(contacts, 'en');

    expect(filter.visible.value).toBe(false);
    expect(filter.filtered.value).toHaveLength(contacts.length);
  });

  it('offers other languages only where someone mentors in one', () => {
    expect(filterFor([lithuanian, english]).languages.value).toEqual(['lt', 'en']);

    const filter = filterFor([lithuanian, contact('polish', ['other'])]);
    filter.language.value = 'other';
    expect(ids(filter)).toEqual(['polish']);
  });

  it('filters each section by the language mentored there and hides empty ones', () => {
    const section = (key: string, ...languages: string[]) => ({ key, kind: 'program' as const, name: key, degree: 'BA', people: [{ contact_id: 'mixed', languages }] });
    const filter = useContactLanguageFilter([lithuanian, english, mixed], { enabled: true, locale: 'lt', sections: [section('a', 'lt'), section('b', 'en')] });
    expect(filter.sections.value.map(item => item.key)).toEqual(['a', 'b']);

    filter.language.value = 'en';
    expect(filter.sections.value.map(item => item.key)).toEqual(['b']);
  });

  it('stays off outside the curators tab', () => {
    const filter = filterFor([lithuanian, english], 'en', false);

    expect(filter.visible.value).toBe(false);
    expect(ids(filter)).toEqual(['lt', 'en']);
  });
});
