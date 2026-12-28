import { computed, ref, toValue, type MaybeRefOrGetter } from 'vue';

import type { CuratorSection } from '@/Types/contacts';
import { MENTORING_LANGUAGES, type MentoringLanguage } from '@/Utils/studyLanguages';

export type ContactLanguage = 'all' | MentoringLanguage;

interface ContactWithLanguages {
  duties?: Array<{ languages?: readonly string[] | null }>;
}

const speaks = (contact: ContactWithLanguages, language: MentoringLanguage): boolean =>
  (contact.duties ?? []).some((duty) => duty.languages?.includes(language));

/** Everyone is listed at first, those who mentor in the page's language ahead of the rest. */
export function useContactLanguageFilter<T extends ContactWithLanguages>(
  contacts: MaybeRefOrGetter<T[]>,
  options: {
    enabled: MaybeRefOrGetter<boolean>;
    locale: MaybeRefOrGetter<string>;
    sections?: MaybeRefOrGetter<CuratorSection[] | null | undefined>;
  },
) {
  const chosen = ref<ContactLanguage>('all');

  const separates = (language: MentoringLanguage): boolean => {
    const sectionPeople = toValue(options.sections)?.flatMap((section) => section.people);
    const matches = sectionPeople?.length
      ? sectionPeople.map((person) => person.languages.includes(language))
      : toValue(contacts).map((contact) => speaks(contact, language));

    return matches.includes(true) && matches.includes(false);
  };

  const visible = computed(() => toValue(options.enabled) && MENTORING_LANGUAGES.some(separates));

  const language = computed<ContactLanguage>({
    get: () => (visible.value ? chosen.value : 'all'),
    set: (value) => {
      chosen.value = value;
    },
  });

  // `sort` is stable, so the order within each group stays the page's own.
  const ownLanguageFirst = <P>(people: P[], mentorsInOwn: (person: P) => boolean): P[] =>
    language.value === 'all' && toValue(options.enabled)
      ? [...people].sort((a, b) => Number(mentorsInOwn(b)) - Number(mentorsInOwn(a)))
      : people;

  const ownLanguage = computed(() =>
    MENTORING_LANGUAGES.find((value) => value === toValue(options.locale)),
  );

  const filtered = computed(() => {
    const selected = language.value;
    const own = ownLanguage.value;

    return selected === 'all'
      ? ownLanguageFirst(toValue(contacts), (contact) => own !== undefined && speaks(contact, own))
      : toValue(contacts).filter((contact) => speaks(contact, selected));
  });

  // Someone may mentor one programme in English and another in Lithuanian, so each section asks for itself.
  const sections = computed<CuratorSection[]>(() =>
    (toValue(options.sections) ?? [])
      .map((section) => ({
        ...section,
        people: ownLanguageFirst(
          section.people.filter(
            (person) => language.value === 'all' || person.languages.includes(language.value),
          ),
          (person) =>
            ownLanguage.value !== undefined && person.languages.includes(ownLanguage.value),
        ),
      }))
      .filter((section) => section.people.length > 0),
  );

  return { visible, language, filtered, sections };
}
