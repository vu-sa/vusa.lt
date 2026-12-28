<template>
  <div
    class="flex flex-wrap gap-2"
    role="group"
    :aria-label="label"
    data-slot="study-language-tags"
  >
    <button
      v-for="language in options"
      :key="language"
      type="button"
      :aria-pressed="isChosen(language)"
      :data-language="language"
      :class="[
        'inline-flex h-9 items-center gap-1.5 rounded-md border px-3 text-sm transition-colors u-touch',
        'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring',
        isChosen(language)
          ? 'border-foreground/40 bg-card font-medium text-foreground'
          : 'border-dashed border-muted-foreground/50 text-muted-foreground hover:border-foreground/40 hover:text-foreground',
      ]"
      @click="toggle(language)"
    >
      <component
        :is="isChosen(language) ? Check : Plus"
        class="size-3.5 shrink-0"
        aria-hidden="true"
      />
      {{ studyLanguagesLabel([language]) }}
    </button>
  </div>
</template>

<script setup lang="ts">
import { Check, Plus } from '@lucide/vue';

import { studyLanguagesLabel, type StudyLanguage } from '@/Utils/studyLanguages';

const props = defineProps<{
  options: readonly StudyLanguage[];
  /** The group's accessible name. */
  label: string;
}>();

/** Null when none is chosen, in the order of `options`. */
const model = defineModel<StudyLanguage[] | null>({ default: null });

const isChosen = (language: StudyLanguage): boolean => model.value?.includes(language) ?? false;

function toggle(language: StudyLanguage): void {
  const chosen = props.options.filter((option) =>
    option === language ? !isChosen(option) : isChosen(option),
  );
  model.value = chosen.length > 0 ? chosen : null;
}
</script>
