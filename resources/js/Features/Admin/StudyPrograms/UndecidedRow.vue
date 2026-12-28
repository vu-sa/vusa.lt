<template>
  <li
    class="grid gap-3 py-4 md:grid-cols-[minmax(0,1fr)_minmax(0,26rem)] md:gap-6"
    data-testid="import-undecided"
  >
    <div class="min-w-0">
      <p class="text-sm font-medium break-words">
        {{ program.name }}
      </p>
      <p class="text-xs text-muted-foreground">
        {{ [program.tenant, usage].filter(Boolean).join(' · ') }}
      </p>
      <p v-if="program.parts.unrecognised.length > 0" class="text-xs text-muted-foreground">
        {{ $t('Neatpažinta') }}: {{ program.parts.unrecognised.join('; ') }}
      </p>
    </div>
    <div class="space-y-2">
      <NativeSelect
        :model-value="choice"
        :options
        :aria-label="$t('Ką daryti su :name', { name: program.name })"
        @update:model-value="(value) => choose(String(value ?? ''))"
      />
      <SingleSelect
        v-if="searching"
        :model-value="picked"
        :options="officialOptions"
        label-field="label"
        value-field="state_code"
        :placeholder="$t('Ieškok pagal pavadinimą ar kodą')"
        :aria-label="$t('Oficiali programa')"
        @update:model-value="
          (value) => value && emit('decide', { action: 'link', state_code: value.state_code })
        "
      />
      <StudyScopeSelect
        v-if="decision?.action === 'split'"
        :program-ids="decision.state_codes"
        :degrees="decision.degrees"
        :programs="scopePrograms"
        :aria-label="$t('Programos ir pakopos vietoj :name', { name: program.name })"
        @update:program-ids="(codes) => split({ state_codes: codes })"
        @update:degrees="(degrees) => split({ degrees })"
      />
    </div>
  </li>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import StudyScopeSelect from '@/Components/AdminForms/StudyScopeSelect.vue';
import { NativeSelect } from '@/Components/ui/native-select';
import { SingleSelect } from '@/Components/ui/single-select';

import type { ImportDecision, OfficialProgram, UndecidedProgram } from './types';

type OfficialOption = OfficialProgram & { label: string };

const props = defineProps<{
  program: UndecidedProgram;
  officialOptions: OfficialOption[];
  decision?: ImportDecision;
}>();
const emit = defineEmits<{ decide: [decision: ImportDecision | null] }>();

const SEARCH = 'search';
const SPLIT = 'split';
const searching = ref(false);

const candidates = computed(() =>
  props.program.candidates
    .map((code) => props.officialOptions.find((option) => option.state_code === code))
    .filter((option) => option !== undefined),
);

const options = computed(() => [
  { value: '', label: $t('Pasirink, ką daryti') },
  ...candidates.value.map((option) => ({
    value: `link:${option.state_code}`,
    label: $t('Tai :name', { name: option.label }),
  })),
  { value: SEARCH, label: $t('Ieškoti kitos oficialios programos') },
  { value: SPLIT, label: $t('Tai kelios programos arba visa pakopa') },
  { value: 'retire', label: $t('Nebesiūlyti priskiriant narius') },
  { value: 'leave', label: $t('Palikti kaip yra') },
]);

const choice = computed(() => {
  if (searching.value) return SEARCH;
  if (!props.decision) return '';

  return props.decision.action === 'link'
    ? `link:${props.decision.state_code}`
    : props.decision.action;
});

const scopePrograms = computed(() =>
  props.officialOptions.map((option) => ({
    value: option.state_code,
    name: option.name,
    degree: option.degree,
    detail: [option.tenant, option.state_code].filter(Boolean).join(' · '),
  })),
);

const picked = computed(() => {
  const { decision } = props;

  return decision?.action === 'link'
    ? (props.officialOptions.find((option) => option.state_code === decision.state_code) ?? null)
    : null;
});

const usage = computed(() => {
  if (props.program.terms_count === 0) return $t('niekam nepriskirta');

  return props.program.current_terms_count > 0
    ? $t('dabar priskirta: :current, iš viso: :total', {
        current: String(props.program.current_terms_count),
        total: String(props.program.terms_count),
      })
    : $t('tik buvusiose pareigose: :total', { total: String(props.program.terms_count) });
});

// The select reports both halves of one choice in a row, before the new decision comes back as a prop.
let draft = { state_codes: [] as string[], degrees: [] as string[] };

function split(change: Partial<typeof draft>): void {
  draft = { ...draft, ...change };
  emit('decide', { action: 'split', ...draft });
}

function choose(value: string): void {
  searching.value = value === SEARCH;

  if (value.startsWith('link:')) emit('decide', { action: 'link', state_code: value.slice(5) });
  else if (value === SPLIT)
    split({
      state_codes: [...props.program.parts.state_codes],
      degrees: [...props.program.parts.degrees],
    });
  else if (value === 'retire' || value === 'leave') emit('decide', { action: value });
  else emit('decide', null);
}
</script>
