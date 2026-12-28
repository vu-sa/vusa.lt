<template>
  <div class="space-y-10">
    <FormSection :title="$t('VU priėmimo sąrašai')">
      <p class="max-w-2xl text-sm text-muted-foreground">
        {{
          $t(
            'Iš jų sužinomos naujos programos, jų padalinys ir dėstymo kalba. Atsisiųsk abu ir įkelk kartu.',
          )
        }}
      </p>
      <SourceLinks :links="admissionLinks" />
      <p class="max-w-2xl text-sm text-muted-foreground">
        {{ $t('Naujesnių metų dokumentų ieškok vu.lt:') }}
        <a
          :href="BACHELOR_ADMISSION_PAGE"
          target="_blank"
          rel="noopener noreferrer"
          class="font-medium text-brand underline underline-offset-4"
          >{{ $t('bakalauro priėmimas') }}</a>,
        <a
          :href="MASTER_ADMISSION_PAGE"
          target="_blank"
          rel="noopener noreferrer"
          class="font-medium text-brand underline underline-offset-4"
          >{{ $t('magistrantūros priėmimas') }}</a>.
      </p>
      <FileChoice
        id="admission"
        accept="application/pdf,.pdf"
        multiple
        :button-label="$t('Pasirinkti PDF')"
        :files="admissionFiles"
        :error="admissionError ?? errors.admission_text"
        @change="(files) => emit('update:admissionFiles', files)"
      />
    </FormSection>

    <FormSection :title="$t('Studijų programų registras')">
      <p class="max-w-2xl text-sm text-muted-foreground">
        {{
          $t(
            'Iš jo sužinomi oficialūs pavadinimai, pakopa ir išregistruotos programos. Failas kartais atsidaro tik po kelių minučių.',
          )
        }}
      </p>
      <SourceLinks :links="registryLinks" />
      <FileChoice
        id="registry"
        accept=".csv,text/csv"
        :button-label="$t('Pasirinkti CSV')"
        :files="registryFile ? [registryFile] : []"
        :error="errors.registry"
        @change="(files) => emit('update:registryFile', files[0] ?? null)"
      />
    </FormSection>

    <p class="max-w-2xl text-sm text-muted-foreground">
      {{
        $t(
          'Geriausia įkelti abu šaltinius. Bakalauro statistikoje nėra valstybinių kodų, todėl jai būtinas registras. Kol nepatvirtinsi, niekas nepasikeis.',
        )
      }}
    </p>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import FormSection from '@/Components/Patterns/FormSection.vue';

import FileChoice from './FileChoice.vue';
import {
  BACHELOR_ADMISSION_PAGE,
  BACHELOR_STATISTICS_URL,
  MASTER_ADMISSION_PAGE,
  MASTER_LIST_URL,
  REGISTRY_URL,
  SOURCE_YEAR,
} from './sourceDocuments';
import SourceLinks from './SourceLinks.vue';

defineProps<{
  admissionFiles: File[];
  registryFile: File | null;
  admissionError?: string | null;
  errors: Record<string, string | undefined>;
}>();

const emit = defineEmits<{
  'update:admissionFiles': [files: File[]];
  'update:registryFile': [file: File | null];
}>();

const admissionLinks = computed(() => [
  {
    href: MASTER_LIST_URL,
    label: $t('Magistro ir pedagogikos programų sąrašas, :year m.', { year: SOURCE_YEAR }),
    format: 'PDF',
  },
  {
    href: BACHELOR_STATISTICS_URL,
    label: $t('Bakalauro ir vientisųjų studijų priėmimo statistika, :year m.', {
      year: SOURCE_YEAR,
    }),
    format: 'PDF',
  },
]);
const registryLinks = computed(() => [
  { href: REGISTRY_URL, label: $t('Visos registro programos'), format: 'CSV' },
]);
</script>
