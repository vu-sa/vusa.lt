<template>
  <div>
    <p class="pb-6 text-sm text-muted-foreground">
      {{ sourceSummary }}
    </p>

    <ImportGroup
      name="undecided"
      :title="$t('Reikia tavo sprendimo')"
      :hint="$t('Šių programų nepavyko vienareikšmiškai atpažinti. Ko nenuspręsi, tas nepasikeis.')"
      :count="preview.undecided.length"
      start-open
    >
      <ul class="divide-y divide-border">
        <UndecidedRow v-for="program in preview.undecided" :key="program.id" :program :official-options :decision="state.decisions[program.id]" @decide="decision => state.decide(program.id, decision)" />
      </ul>
    </ImportGroup>

    <ImportGroup v-for="group in groups" :key="group.name" :name="group.name" :title="group.title" :hint="group.hint" :count="group.items.length" :start-open="group.items.some(asksSomething)">
      <ul class="divide-y divide-border">
        <ImportItemRow
          v-for="item in group.items"
          :key="item.key"
          :item
          :applied="state.isApplied(item)"
          :tenant-options="state.needsTenant(item) ? tenantOptions : undefined"
          :tenant-choice="state.tenants[item.state_code]"
          :language="state.languages[item.state_code]"
          @toggle="apply => state.toggle(item, apply)"
          @language="choice => state.setLanguage(item, choice)"
          @tenant="id => state.setTenant(item, id)"
        />
      </ul>
    </ImportGroup>

    <ImportGroup name="unmatched" :title="$t('Nepavyko susieti su registru')" :hint="$t('Šios programos yra VU sąraše, bet registre jų kodas nerastas arba neaiškus. Jei kurios trūksta, sukurk ją ranka.')" :count="unmatched.length">
      <ul class="divide-y divide-border">
        <li v-for="name in unmatched" :key="name" class="py-2 text-sm">
          {{ name }}
        </li>
      </ul>
    </ImportGroup>

    <ImportGroup name="not-listed" :title="$t('Nėra įkeltuose sąrašuose')" :hint="$t('Šiemet jos gali nepriimti naujų studentų arba trūksta kurio nors sąrašo. Jos lieka nepakeistos.')" :count="preview.not_listed.length">
      <ul class="divide-y divide-border">
        <li v-for="program in preview.not_listed" :key="program.id" class="py-2 text-sm">
          {{ program.name }} <span class="text-xs text-muted-foreground">{{ [program.state_code, program.tenant].filter(Boolean).join(' · ') }}</span>
        </li>
      </ul>
    </ImportGroup>

    <p v-if="preview.unchanged_count > 0" class="border-t border-border pt-4 text-sm text-muted-foreground">
      {{ $t('Be pakeitimų: :count', { count: String(preview.unchanged_count) }) }}
    </p>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { getDegreeOptions } from '@/Utils/Degrees';

import ImportGroup from './ImportGroup.vue';
import ImportItemRow from './ImportItemRow.vue';
import UndecidedRow from './UndecidedRow.vue';
import type { ImportItem, ImportPreview } from './types';
import type { useImportDecisions } from './useImportDecisions';

const props = defineProps<{ preview: ImportPreview; state: ReturnType<typeof useImportDecisions> }>();

const asksSomething = (item: ImportItem): boolean => item.language_note !== null || props.state.needsTenant(item);
const questionsFirst = (items: ImportItem[]): ImportItem[] => [...items].sort((a, b) => Number(asksSomething(b)) - Number(asksSomething(a)));

const groups = computed(() => [
  { name: 'linked', title: $t('Atpažintos programos'), hint: $t('Gaus valstybinį kodą ir oficialius duomenis. Tos pačios programos įrašai bus sujungti.'), items: questionsFirst(props.preview.linked) },
  { name: 'new', title: $t('Naujos programos'), hint: $t('Yra VU sąrašuose, bet dar ne pas mus.'), items: questionsFirst(props.preview.new) },
  { name: 'changed', title: $t('Pasikeitusios programos'), hint: $t('Pasikeitė pavadinimas, pakopa, kalba arba padalinys.'), items: questionsFirst(props.preview.changed) },
  { name: 'deregistered', title: $t('Išregistruotos programos'), hint: $t('Nebebus siūlomos priskiriant narius. Istorija liks.'), items: props.preview.deregistered },
]);

const unmatched = computed(() => [...new Set(props.preview.sources.admission?.unmatched ?? [])]);

const officialOptions = computed(() => {
  const degrees = getDegreeOptions();

  return props.preview.official.map(program => ({
    ...program,
    label: [program.name, degrees.find(option => option.value === program.degree)?.label, program.tenant, program.state_code].filter(Boolean).join(' · '),
  }));
});

const tenantOptions = computed(() => [
  { value: '', label: $t('Pasirink padalinį') },
  ...props.preview.tenants.map(tenant => ({ value: String(tenant.id), label: tenant.name })),
]);

const sourceSummary = computed(() => {
  const { admission, registry } = props.preview.sources;

  return [
    admission ? $t('VU sąrašuose programų: :count', { count: String(admission.count) }) : $t('VU sąrašai neįkelti'),
    registry
      ? $t('Registre programų: :count (naujausias pakeitimas :date)', { count: String(registry.count), date: registry.latest_change ?? '—' })
      : $t('Registras neįkeltas'),
  ].join(' · ');
});
</script>
