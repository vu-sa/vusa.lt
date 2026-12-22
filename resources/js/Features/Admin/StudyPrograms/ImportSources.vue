<template>
  <div class="space-y-10">
    <FormSection :title="$t('VU priėmimo sąrašai')">
      <p class="max-w-2xl text-sm text-muted-foreground">
        {{ $t('Iš jų sužinomos naujos programos, jų padalinys ir dėstymo kalba. Įkelk šių metų magistro ir pedagogikos programų sąrašą bei bakalauro ir vientisųjų studijų priėmimo statistiką.') }}
        <a href="https://www.vu.lt/stojantiesiems/bakalauro-ir-vientisosios-studijos" target="_blank" rel="noopener noreferrer" class="font-medium text-brand underline underline-offset-4">{{ $t('Bakalauro statistika vu.lt') }}</a>
      </p>
      <FileChoice
        id="admission"
        accept="application/pdf,.pdf"
        multiple
        :button-label="$t('Pasirinkti PDF')"
        :files="admissionFiles"
        :error="admissionError ?? errors.admission_text"
        @change="files => emit('update:admissionFiles', files)"
      />
    </FormSection>

    <FormSection :title="$t('Studijų programų registras')">
      <p class="max-w-2xl text-sm text-muted-foreground">
        {{ $t('Iš jo sužinomi oficialūs pavadinimai, pakopa ir išregistruotos programos. Failas kartais atsidaro tik po kelių minučių.') }}
        <a :href="REGISTRY_URL" target="_blank" rel="noopener noreferrer" class="font-medium text-brand underline underline-offset-4">{{ $t('Atsisiųsti CSV') }}</a>
      </p>
      <FileChoice
        id="registry"
        accept=".csv,text/csv"
        :button-label="$t('Pasirinkti CSV')"
        :files="registryFile ? [registryFile] : []"
        :error="errors.registry"
        @change="files => emit('update:registryFile', files[0] ?? null)"
      />
    </FormSection>

    <p class="max-w-2xl text-sm text-muted-foreground">
      {{ $t('Geriausia įkelti abu šaltinius. Bakalauro statistikoje nėra valstybinių kodų, todėl jai būtinas registras. Kol nepatvirtinsi, niekas nepasikeis.') }}
    </p>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';

import FormSection from '@/Components/Patterns/FormSection.vue';

import FileChoice from './FileChoice.vue';

const REGISTRY_URL = 'https://get.data.gov.lt/datasets/gov/nsa/smpkr/studiju_mokymu_programu_duomenys/StudijuPrograma/:format/csv';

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
</script>
