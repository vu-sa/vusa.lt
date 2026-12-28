<template>
  <FormPage
    :title="$t('Studijų programų sąrašo atnaujinimas')"
    :lead="
      preview
        ? $t('Peržiūrėk pakeitimus. Nuimk varnelę nuo tų, kurių nereikia.')
        : $t('Kartą per metus, pasibaigus priėmimui, palygink mūsų sąrašą su oficialiais.')
    "
    :entity-type="ModelEnum.STUDY_PROGRAM"
    :back-href="route('studyPrograms.index')"
    :back-label="$t('Studijų programos')"
    :save-label="preview ? $t('Atnaujinti sąrašą') : $t('Palyginti')"
    :processing="reading || sources.processing || applying"
    :disabled="
      preview ? state?.appliedCount.value === 0 : admissionFiles.length === 0 && !registryFile
    "
    :dirty="Boolean(preview) || admissionFiles.length > 0 || Boolean(registryFile)"
    max-width="5xl"
    @submit="preview ? (confirmOpen = true) : compare()"
  >
    <template v-if="preview" #header-actions>
      <Button
        type="button"
        variant="outline"
        size="sm"
        @click="router.delete(route('studyPrograms.import.discard'))"
      >
        {{ $t('Pradėti iš naujo') }}
      </Button>
    </template>

    <ImportReview v-if="preview && state" :key="preview.fingerprint" :preview :state />
    <ImportSources
      v-else
      v-model:admission-files="admissionFiles"
      v-model:registry-file="registryFile"
      :admission-error
      :errors="sources.errors"
    />

    <ConfirmDialog
      v-model:open="confirmOpen"
      :title="$t('Atnaujinti studijų programų sąrašą?')"
      :description="confirmation"
      :confirm-label="$t('Atnaujinti')"
      @confirm="apply"
    />
  </FormPage>
</template>

<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import FormPage from '@/Components/Layouts/FormPage.vue';
import { ConfirmDialog } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import ImportReview from '@/Features/Admin/StudyPrograms/ImportReview.vue';
import ImportSources from '@/Features/Admin/StudyPrograms/ImportSources.vue';
import {
  DOCUMENT_SEPARATOR,
  readPdfLayoutText,
} from '@/Features/Admin/StudyPrograms/pdfLayoutText';
import { registryExcerpt } from '@/Features/Admin/StudyPrograms/registryExcerpt';
import type { ImportPreview } from '@/Features/Admin/StudyPrograms/types';
import { useImportDecisions } from '@/Features/Admin/StudyPrograms/useImportDecisions';
import { ModelEnum } from '@/Types/enums';

const props = defineProps<{ preview: ImportPreview | null }>();

const admissionFiles = ref<File[]>([]);
const registryFile = ref<File | null>(null);
const admissionError = ref<string | null>(null);
const reading = ref(false);
const applying = ref(false);
const confirmOpen = ref(false);

const sources = useForm<{ registry: File | null; admission_text: string | null }>({
  registry: null,
  admission_text: null,
});
const state = computed(() => (props.preview ? useImportDecisions(props.preview) : null));

const confirmation = computed(() => {
  if (!state.value) return '';

  const applied = $t('Bus pritaikyta pakeitimų: :count.', {
    count: String(state.value.appliedCount.value),
  });
  const open = state.value.undecidedCount.value;

  return open > 0
    ? `${applied} ${$t('Nenuspręsta ir nesikeis: :count.', { count: String(open) })}`
    : applied;
});

async function compare(): Promise<void> {
  admissionError.value = null;
  reading.value = true;

  try {
    const texts = await Promise.all(admissionFiles.value.map(readPdfLayoutText));
    // A scanned PDF has no text; sent with a registry file it would be dropped without a word.
    if (texts.some((text) => text.trim() === '')) throw new Error('No text in the PDF');
    sources.admission_text = texts.length > 0 ? texts.join(DOCUMENT_SEPARATOR) : null;
  } catch {
    admissionError.value = $t(
      'Nepavyko perskaityti PDF. Patikrink, ar tai VU priėmimo sąrašas, ir pabandyk dar kartą.',
    );

    return;
  } finally {
    reading.value = false;
  }

  const registry = registryFile.value;
  sources.registry = registry
    ? new File([registryExcerpt(await registry.text())], registry.name, { type: 'text/csv' })
    : null;
  sources.post(route('studyPrograms.import.preview'), { forceFormData: true });
}

function apply(): void {
  if (!state.value) return;

  router.post(route('studyPrograms.import.apply'), state.value.payload(), {
    onStart: () => {
      applying.value = true;
    },
    onFinish: () => {
      applying.value = false;
    },
  });
}
</script>
