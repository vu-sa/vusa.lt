import { describe, expect, it } from 'vite-plus/test';

import { useContactLanguageFilter } from '../useContactLanguageFilter';

const contact = (id: string, ...languages: Array<string[] | null>) => ({
  id,
  duties: languages.map((value) => ({ languages: value })),
});
const lithuanian = contact('lt', ['lt']);
const english = contact('en', ['en']);
const mixed = contact('mixed', ['lt', 'en']);

const filterFor = (contacts: ReturnType<typeof contact>[], locale = 'lt', enabled = true) =>
  useContactLanguageFilter(contacts, { enabled, locale });
const ids = (filter: ReturnType<typeof filterFor>) => filter.filtered.value.map((item) => item.id);

describe('useContactLanguageFilter', () => {
  it('opens on everyone, with curators in the page language first', () => {
    expect(ids(filterFor([lithuanian, english, mixed], 'lt'))).toEqual(['lt', 'mixed', 'en']);
    expect(ids(filterFor([lithuanian, english, mixed], 'en'))).toEqual(['en', 'mixed', 'lt']);
  });

  it('lists mixed-language curators under both languages', () => {
    const filter = filterFor([lithuanian, english, mixed]);

    filter.language.value = 'lt';
    expect(ids(filter)).toEqual(['lt', 'mixed']);
    filter.language.value = 'en';
    expect(ids(filter)).toEqual(['en', 'mixed']);
  });

  it('puts the page language first within each section', () => {
    const section = {
      key: 'a',
      kind: 'program' as const,
      name: 'a',
      degree: 'BA',
      people: [
        { contact_id: 'lt', languages: ['lt'] },
        { contact_id: 'en', languages: ['en'] },
      ],
    };
    const filter = useContactLanguageFilter([lithuanian, english], {
      enabled: true,
      locale: 'en',
      sections: [section],
    });

    expect(filter.sections.value[0]!.people.map((person) => person.contact_id)).toEqual([
      'en',
      'lt',
    ]);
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

  it('filters each section by the language mentored there and hides empty ones', () => {
    const section = (key: string, ...languages: string[]) => ({
      key,
      kind: 'program' as const,
      name: key,
      degree: 'BA',
      people: [{ contact_id: 'mixed', languages }],
    });
    const filter = useContactLanguageFilter([lithuanian, english, mixed], {
      enabled: true,
      locale: 'lt',
      sections: [section('a', 'lt'), section('b', 'en')],
    });
    expect(filter.sections.value.map((item) => item.key)).toEqual(['a', 'b']);

    filter.language.value = 'en';
    expect(filter.sections.value.map((item) => item.key)).toEqual(['b']);
  });

  it('is offered when the same curators mentor in different languages per programme', () => {
    const section = {
      key: 'a',
      kind: 'program' as const,
      name: 'a',
      degree: 'BA',
      people: [
        { contact_id: 'one', languages: ['lt'] },
        { contact_id: 'two', languages: ['lt', 'en'] },
      ],
    };
    const filter = useContactLanguageFilter([mixed, mixed], {
      enabled: true,
      locale: 'en',
      sections: [section],
    });

    expect(filter.visible.value).toBe(true);
    expect(filter.sections.value[0]!.people.map((person) => person.contact_id)).toEqual([
      'two',
      'one',
    ]);
  });

  it('stays off outside the curators tab', () => {
    const filter = filterFor([lithuanian, english], 'en', false);

    expect(filter.visible.value).toBe(false);
    expect(ids(filter)).toEqual(['lt', 'en']);
  });
});
