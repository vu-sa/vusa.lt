<template>
  <li
    class="flex items-start gap-3 py-3"
    :class="!applied && 'opacity-60'"
    data-testid="import-item"
  >
    <Checkbox
      :id="`apply-${item.key}`"
      class="mt-1"
      :model-value="applied"
      :disabled="tenantOptions && !tenantChoice"
      :aria-label="$t('Taikyti: :name', { name: item.name })"
      @update:model-value="(value) => emit('toggle', value === true)"
    />
    <div class="min-w-0 flex-1 space-y-1">
      <label :for="`apply-${item.key}`" class="block cursor-pointer text-sm font-medium">{{
        item.name
      }}</label>
      <p class="text-xs text-muted-foreground">
        {{ facts }}
      </p>

      <p v-if="mergedNames.length > 0" class="text-sm text-muted-foreground">
        {{ $t('Sujungiama') }}: {{ mergedNames.join(', ') }}
      </p>

      <dl v-if="listedChanges.length > 0" class="space-y-0.5 text-sm">
        <div v-for="change in listedChanges" :key="change.field" class="flex flex-wrap gap-x-2">
          <dt class="text-muted-foreground">{{ fieldLabel(change.field) }}:</dt>
          <dd class="min-w-0 break-words">
            <template v-if="change.from">
              <del class="text-muted-foreground">{{ display(change.field, change.from) }}</del>
              <span class="mx-1 text-muted-foreground" aria-hidden="true">→</span>
            </template>
            <ins class="no-underline">{{ display(change.field, change.to) }}</ins>
          </dd>
        </div>
      </dl>

      <div v-if="tenantOptions" class="flex max-w-md flex-col gap-1 pt-1">
        <label :for="`tenant-${item.key}`" class="text-sm">
          {{ $t('Sąraše nenurodytas padalinys. Kol nepasirinksi, programa nebus pridėta.') }}
        </label>
        <NativeSelect
          :id="`tenant-${item.key}`"
          :model-value="tenantChoice ?? ''"
          :options="tenantOptions"
          @update:model-value="(value) => emit('tenant', String(value ?? ''))"
        />
      </div>

      <div v-if="item.language_note" class="flex max-w-md flex-col gap-1 pt-1">
        <p class="text-sm">
          {{ $t('Sąraše parašyta „:note“. Kuria kalba dėstoma?', { note: item.language_note }) }}
        </p>
        <StudyLanguageTags
          :model-value="choiceToLanguages(language ?? '')"
          :options="STUDY_LANGUAGES"
          :label="$t('Dėstymo kalba')"
          @update:model-value="(value) => emit('language', languagesToChoice(value))"
        />
      </div>
    </div>
  </li>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import StudyLanguageTags from '@/Components/AdminForms/StudyLanguageTags.vue';
import { Checkbox } from '@/Components/ui/checkbox';
import { NativeSelect } from '@/Components/ui/native-select';
import { archivedStatus } from '@/Constants/statusIcons';
import { getDegreeOptions } from '@/Utils/Degrees';
import {
  choiceToLanguages,
  languagesToChoice,
  STUDY_LANGUAGES,
  studyLanguagesLabel,
} from '@/Utils/studyLanguages';

import type { ImportChange, ImportItem } from './types';

const props = defineProps<{
  item: ImportItem;
  applied: boolean;
  language?: string;
  tenantOptions?: { value: string; label: string }[];
  tenantChoice?: string;
}>();
const emit = defineEmits<{
  toggle: [apply: boolean];
  language: [choice: string];
  tenant: [id: string];
}>();

const degreeLabel = (value: string | null) =>
  getDegreeOptions().find((option) => option.value === value)?.label ?? value;

// The code already stands under the name, and a value that changes is shown once, as the change.
const listedChanges = computed(() =>
  props.item.changes.filter((change) => change.field !== 'state_code'),
);
const changes = (field: ImportChange['field']) =>
  props.item.changes.some((change) => change.field === field);

const facts = computed(() =>
  [
    props.item.state_code,
    changes('tenant') ? null : props.item.tenant,
    changes('degree') ? null : degreeLabel(props.item.degree),
    props.item.languages && !changes('languages')
      ? studyLanguagesLabel(props.item.languages)
      : null,
    props.item.restores ? $t('bus atkurta iš šiukšliadėžės') : null,
    props.item.deregistered_on
      ? $t('išregistruota :date', { date: props.item.deregistered_on })
      : null,
  ]
    .filter(Boolean)
    .join(' · '),
);

const mergedNames = computed(() =>
  props.item.programs.length > 1 ? props.item.programs.map((program) => program.name) : [],
);

function fieldLabel(field: ImportChange['field']): string {
  switch (field) {
    case 'state_code':
      return $t('Valstybinis kodas');
    case 'name_lt':
      return $t('Pavadinimas');
    case 'name_en':
      return $t('Pavadinimas anglų kalba');
    case 'degree':
      return $t('Laipsnis');
    case 'tenant':
      return $t('forms.fields.tenant');
    case 'languages':
      return $t('Dėstymo kalba');
    case 'offered':
      return $t('Būsena');
  }
}

function display(field: ImportChange['field'], value: string | null): string {
  if (field === 'offered')
    return value === '1' || value === 'true' ? $t('archive.live') : $t(archivedStatus.label);
  if (value === null) return '—';
  if (field === 'degree') return degreeLabel(value) ?? value;

  return field === 'languages' ? studyLanguagesLabel(choiceToLanguages(value)) : value;
}
</script>
