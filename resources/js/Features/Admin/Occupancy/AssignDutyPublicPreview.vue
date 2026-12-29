<template>
  <section data-testid="assign-public-preview" class="space-y-2.5">
    <p class="text-xs font-medium tracking-wider text-muted-foreground uppercase">
      {{ $t('dutiables.assign.preview_title') }}
    </p>

    <div
      data-surface="public"
      inert
      class="pointer-events-none bg-background text-foreground select-none"
    >
      <ContactWithPhoto :contact="previewContact" :duties="previewDuties" mentoring />
    </div>

    <p
      v-if="descriptionPlain"
      data-testid="assign-preview-description"
      class="flex items-start gap-1.5 text-xs leading-relaxed text-muted-foreground"
    >
      <Info class="mt-0.5 size-3.5 shrink-0" aria-hidden="true" />
      <span class="min-w-0 break-words">{{ descriptionPlain }}</span>
    </p>
  </section>
</template>

<script setup lang="ts">
import { Info } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import type { MemberHit } from '@/Components/Pickers/UserSearchField.vue';
import ContactWithPhoto from '@/Components/Public/ContactWithPhoto.vue';
import { getTranslatedValue } from '@/Composables/useTranslatedTitle';
import type { ContactDuty } from '@/Types/contacts';
import type { AssignmentUser } from '@/Types/DutyAssignment';
import type { ImageData } from '@/Types/media';
import { stripHtml } from '@/Utils/html';
import type { DutyPronouns } from '@/Utils/String';
import { inheritedLanguages, type StudyLanguage } from '@/Utils/studyLanguages';

export interface PreviewProgram {
  id: string;
  name: string;
  degree?: string | null;
  languages?: string[] | null;
}

const props = defineProps<{
  member: AssignmentUser | MemberHit | null;
  dutyId: string | number;
  dutyName: unknown;
  dutyEmail?: string | null;
  dutyDescription?: unknown;
  photoMedia: ImageData | null;
  additionalEmail: string;
  useOriginalDutyName: boolean;
  selectedPrograms: PreviewProgram[];
  studyDegrees: string[];
  studyProgramNote: { lt: string; en: string };
  languages: StudyLanguage[] | null;
  mayBeCurator: boolean;
  termDescription: { lt: string; en: string };
  locale: 'lt' | 'en';
}>();

const escapeHtml = (value: string): string =>
  value.replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;');

const pickBilingual = (text: { lt: string; en: string }, locale: 'lt' | 'en'): string => {
  const primary = text[locale]?.trim();
  if (primary) {
    return primary;
  }

  return text[locale === 'lt' ? 'en' : 'lt']?.trim() ?? '';
};

const noteText = computed(() => pickBilingual(props.studyProgramNote, props.locale) || null);

const descriptionPlain = computed(() => {
  const termPlain = stripHtml(pickBilingual(props.termDescription, props.locale)).trim();
  if (termPlain) {
    return termPlain;
  }

  return stripHtml(getTranslatedValue(props.dutyDescription, props.locale, '')).trim();
});

const effectiveLanguages = computed<string[] | null>(() => {
  if (props.languages?.length) {
    return props.languages;
  }

  if (props.mayBeCurator && (props.selectedPrograms.length > 0 || props.studyDegrees.length > 0)) {
    return inheritedLanguages(props.selectedPrograms);
  }

  return null;
});

const previewContact = computed(() => {
  const person = (props.member ?? {}) as Partial<AssignmentUser>;

  return {
    id: String(person.id ?? ''),
    name: person.name?.trim() || $t('Narys'),
    email: person.email ?? null,
    phone: person.phone ?? null,
    facebook_url: person.facebook_url ?? null,
    pronouns: person.pronouns ?? null,
    show_pronouns: Boolean(person.show_pronouns),
    duty_pronouns: person.duty_pronouns ?? (person.pronouns as DutyPronouns | undefined),
    profile_photo_path: person.profile_photo_path ?? null,
    profile_photo_focal_point: person.profile_photo_focal_point ?? null,
    pivot: {
      photo_media: props.photoMedia ?? null,
    },
  } as unknown as App.Entities.User & {
    duty_pronouns?: DutyPronouns;
    profile_photo_media?: ImageData | null;
  };
});

const previewDuties = computed<ContactDuty[]>(() => [
  {
    id: String(props.dutyId || 'preview'),
    name: getTranslatedValue(props.dutyName, props.locale, $t('Pareigybė')),
    email: props.dutyEmail?.trim() || null,
    description: null,
    languages: effectiveLanguages.value,
    pivot: {
      additional_email: props.additionalEmail.trim() || null,
      use_original_duty_name: props.useOriginalDutyName,
      description: descriptionPlain.value ? escapeHtml(descriptionPlain.value) : null,
      study_programs: props.selectedPrograms.map((program) => ({
        id: program.id,
        name: program.name,
        degree: program.degree ?? null,
      })),
      study_degrees: props.studyDegrees,
      study_program_note: noteText.value,
    },
  } as unknown as ContactDuty,
]);
</script>
