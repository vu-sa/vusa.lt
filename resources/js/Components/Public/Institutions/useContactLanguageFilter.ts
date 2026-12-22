import { computed, ref, toValue, type MaybeRefOrGetter } from 'vue';

import type { CuratorSection } from '@/Types/contacts';
import type { StudyLanguage } from '@/Utils/studyLanguages';

export type ContactLanguage = 'all' | StudyLanguage;

interface ContactWithLanguages {
  duties?: Array<{ languages?: readonly string[] | null }>;
}

const speaks = (contact: ContactWithLanguages, language: StudyLanguage): boolean =>
  (contact.duties ?? []).some(duty => duty.languages?.includes(language));

/** English pages open on the English-speaking curators; everyone else stays one press away. */
export function useContactLanguageFilter<T extends ContactWithLanguages>(
  contacts: MaybeRefOrGetter<T[]>,
  options: {
    enabled: MaybeRefOrGetter<boolean>;
    locale: MaybeRefOrGetter<string>;
    sections?: MaybeRefOrGetter<CuratorSection[] | null | undefined>;
  },
) {
  const chosen = ref<ContactLanguage | null>(null);

  const separates = (language: StudyLanguage): boolean => {
    const matching = toValue(contacts).filter(contact => speaks(contact, language)).length;

    return matching > 0 && matching < toValue(contacts).length;
  };

  const visible = computed(() => toValue(options.enabled) && (separates('lt') || separates('en') || separates('other')));
  const languages = computed<StudyLanguage[]>(() => [
    'lt',
    'en',
    ...(toValue(contacts).some(contact => speaks(contact, 'other')) ? ['other' as const] : []),
  ]);

  const language = computed<ContactLanguage>({
    get: () => {
      if (!visible.value) {
        return 'all';
      }

      return chosen.value ?? (toValue(options.locale) === 'en' && separates('en') ? 'en' : 'all');
    },
    set: (value) => { chosen.value = value; },
  });

  const filtered = computed(() => {
    const selected = language.value;

    return selected === 'all' ? toValue(contacts) : toValue(contacts).filter(contact => speaks(contact, selected));
  });

  // Someone may mentor one programme in English and another in Lithuanian, so each section asks for itself.
  const sections = computed<CuratorSection[]>(() => (toValue(options.sections) ?? [])
    .map(section => ({
      ...section,
      people: section.people.filter(person => language.value === 'all' || person.languages.includes(language.value)),
    }))
    .filter(section => section.people.length > 0));

  return { visible, languages, language, filtered, sections };
}
