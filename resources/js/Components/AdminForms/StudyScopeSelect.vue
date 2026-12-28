<template>
  <MultiSelect
    :id
    :aria-label
    :model-value="selected"
    :options
    value-field="key"
    :locked-values="lockedKeys"
    :placeholder="$t('Pasirink programas arba visą pakopą')"
    :empty-text="$t('common.nothing_found')"
    @update:model-value="select"
  >
    <template #selected-item="{ item }">
      <span class="max-w-60 truncate sm:max-w-72" :title="item.label">{{ item.name }}</span>
    </template>
    <template #option="{ item }">
      <span class="min-w-0">
        <span class="block break-words" :class="item.degree && 'font-medium'">{{ item.name }}</span>
        <span
          v-if="item.detail || lockedKeys.includes(item.key)"
          class="block text-xs text-muted-foreground"
        >
          {{
            [item.detail, lockedKeys.includes(item.key) && $t('Perimta')]
              .filter(Boolean)
              .join(' · ')
          }}
        </span>
      </span>
    </template>
  </MultiSelect>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { MultiSelect } from '@/Components/ui/multi-select';
import { STUDY_LEVELS, studyLevelLabel, wholeLevelLabel } from '@/Utils/studyLevels';

interface ScopeOption {
  key: string;
  name: string;
  label: string;
  detail: string;
  program?: string;
  degree?: string;
}

const props = defineProps<{
  id?: string;
  ariaLabel?: string;
  programs: { value: string; name: string; degree?: string | null; detail?: string | null }[];
  /** Programmes and levels that must stay chosen. */
  locked?: { programIds: string[]; degrees: string[] };
}>();

const programIds = defineModel<string[]>('programIds', { required: true });
const degrees = defineModel<string[]>('degrees', { required: true });

const options = computed<ScopeOption[]>(() => [
  ...STUDY_LEVELS.filter(
    (degree) =>
      degrees.value.includes(degree) || props.programs.some((program) => program.degree === degree),
  ).map((degree) => ({
    key: `level:${degree}`,
    name: wholeLevelLabel(degree),
    label: wholeLevelLabel(degree),
    detail: '',
    degree,
  })),
  ...props.programs.map((program) => {
    const detail = [studyLevelLabel(program.degree), program.detail].filter(Boolean).join(' · ');

    return {
      key: `program:${program.value}`,
      name: program.name,
      label: [program.name, detail].filter(Boolean).join(' · '),
      detail,
      program: program.value,
    };
  }),
]);

const lockedKeys = computed(() => [
  ...(props.locked?.degrees ?? []).map((degree) => `level:${degree}`),
  ...(props.locked?.programIds ?? []).map((id) => `program:${id}`),
]);

const find = (key: string) => options.value.find((option) => option.key === key);
const selected = computed(() =>
  [
    ...degrees.value.map((degree) => find(`level:${degree}`)),
    ...programIds.value.map((id) => find(`program:${id}`)),
  ].filter((option) => option !== undefined),
);

function select(items: ScopeOption[]): void {
  // Someone may hold a programme this list does not offer; choosing another must not drop it.
  const unlisted = programIds.value.filter((id) => !find(`program:${id}`));

  degrees.value = items.flatMap((item) => item.degree ?? []);
  programIds.value = [...unlisted, ...items.flatMap((item) => item.program ?? [])];
}
</script>
