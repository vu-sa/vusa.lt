<template>
  <div class="space-y-4" data-slot="study-details-fields">
    <div class="space-y-1.5">
      <Label :for="`${uid}-programs`" class="text-sm font-medium">{{
        $t('Studijų programos')
      }}</Label>
      <StudyScopeSelect
        :id="`${uid}-programs`"
        :program-ids="details.studyProgramIds"
        :degrees="details.studyDegrees"
        :programs="options"
        :locked
        @update:program-ids="(studyProgramIds) => changeScope({ studyProgramIds })"
        @update:degrees="(studyDegrees) => changeScope({ studyDegrees })"
      />
    </div>

    <div
      v-if="offersMentoringLanguage(chosenPrograms, details.studyDegrees)"
      class="space-y-1.5"
      data-testid="mentoring-language"
    >
      <p class="text-sm leading-none font-medium">
        {{ $t('Kuravimo kalba') }}
      </p>
      <StudyLanguageTags
        :model-value="details.languages"
        :options="MENTORING_LANGUAGES"
        :label="$t('Kuravimo kalba')"
        @update:model-value="emit('change', { languages: $event })"
      />
      <p v-if="!details.languages?.length" class="text-xs text-muted-foreground">
        {{
          $t('Nepasirinkus nustatoma pagal studijų programas: :languages', {
            languages: studyLanguagesLabel(inheritedLanguages(chosenPrograms)).toLowerCase(),
          })
        }}
      </p>
    </div>

    <div class="space-y-1.5">
      <div class="flex items-center justify-between gap-2">
        <Label :for="`${uid}-note`" class="text-sm font-medium">{{
          $t('Studijų programos pastaba')
        }}</Label>
        <FormLocaleSwitch v-model:locale="noteLocale" compact />
      </div>
      <Input
        :id="`${uid}-note`"
        :model-value="details.note[noteLocale]"
        maxlength="100"
        :placeholder="$t('pvz. 1 grupė')"
        @update:model-value="
          emit('change', { note: { ...details.note, [noteLocale]: String($event) } })
        "
      />
    </div>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed, inject, ref, useId } from 'vue';

import StudyLanguageTags from '@/Components/AdminForms/StudyLanguageTags.vue';
import StudyScopeSelect from '@/Components/AdminForms/StudyScopeSelect.vue';
import FormLocaleSwitch from '@/Components/Patterns/FormLocaleSwitch.vue';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import type { StudyDetails, StudyDetailsPatch } from '@/Composables/useDutyUserWizard';
import {
  inheritedLanguages,
  MENTORING_LANGUAGES,
  offersMentoringLanguage,
  studyLanguagesLabel,
} from '@/Utils/studyLanguages';

import { DUTY_WIZARD_CONTEXT, type WizardProgram } from './wizardContext';

const props = defineProps<{
  details: StudyDetails;
  /** Programmes the term already has, offered even when they are no longer on the list. */
  held?: WizardProgram[];
  /** What was taken over, so it cannot be taken off. */
  locked?: { programIds: string[]; degrees: string[] };
}>();

const emit = defineEmits<{ change: [patch: StudyDetailsPatch] }>();

const uid = useId();
const noteLocale = ref<'lt' | 'en'>('lt');
const { programs } = inject(DUTY_WIZARD_CONTEXT)!;

const known = computed(() => {
  const listed = new Set(programs.value.map((program) => program.id));

  return [...programs.value, ...(props.held ?? []).filter((program) => !listed.has(program.id))];
});
const options = computed(() =>
  known.value.map((program) => ({ value: program.id, name: program.name, degree: program.degree })),
);
const programsIn = (ids: string[]) => known.value.filter((program) => ids.includes(program.id));
const chosenPrograms = computed(() => programsIn(props.details.studyProgramIds));

/** A language that can no longer be seen or changed must not stay behind. */
const changeScope = (patch: Pick<StudyDetailsPatch, 'studyProgramIds' | 'studyDegrees'>) => {
  const { studyProgramIds, studyDegrees } = { ...props.details, ...patch };
  const offered = offersMentoringLanguage(programsIn(studyProgramIds), studyDegrees);

  emit('change', offered ? patch : { ...patch, languages: null });
};
</script>
