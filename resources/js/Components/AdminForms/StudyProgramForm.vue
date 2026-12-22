<template>
  <FormPage
    :title="isCreate ? $t('Nauja studijų programa') : (title || $t('Studijų programa'))"
    :bar-title="isCreate ? $t('Nauja studijų programa') : getTranslatedValue(studyProgram.name, undefined, $t('Studijų programa'))"
    :entity-type="ModelEnum.STUDY_PROGRAM"
    :back-href="route('studyPrograms.index')"
    :back-label="$t('Studijų programos')"
    :processing="form.processing"
    :dirty="form.isDirty"
    :errors="form.errors"
    :mode="isCreate ? 'create' : 'edit'"
    :available-locales="[]"
    :activity-subject="!isCreate && studyProgram.id ? { type: 'study_program', id: studyProgram.id } : undefined"
    :created-at="studyProgram?.created_at"
    :updated-at="studyProgram?.updated_at"
    @submit="emit('submit:form', form)"
  >
    <FormSection
      :title="$t('forms.context.main_info')"
    >
      <FormFieldWrapper
        id="name"
        :label="$t('forms.fields.title')"
        required
        :error="form.errors.name || form.errors['name.lt'] || form.errors['name.en']"
      >
        <MultiLocaleInput v-model:input="form.name" />
      </FormFieldWrapper>

      <FormFieldWrapper
        id="state_code"
        :label="$t('Valstybinis kodas')"
        :hint="$t('Pagal jį programa atpažįstama kasmet atnaujinant sąrašą, pvz., 6121BX004.')"
        :error="form.errors.state_code"
      >
        <Input id="state_code" v-model="stateCode" class="max-w-56" autocomplete="off" />
      </FormFieldWrapper>
    </FormSection>

    <slot name="usage" />

    <template #aside>
      <FormPanel :title="$t('Priskyrimas')" :icon="GraduationCap">
        <FormFieldWrapper
          id="degree"
          :label="$t('forms.fields.degree')"
          required
          :error="form.errors.degree"
        >
          <NativeSelect
            id="degree"
            v-model="form.degree"
            :options="degreeOptions"
            :placeholder="$t('forms.placeholders.select_degree')"
          />
        </FormFieldWrapper>

        <FormFieldWrapper
          id="languages"
          :label="$t('Dėstymo kalba')"
          :hint="$t('Pagal ją viešuose kontaktuose atrenkami šios programos kuratoriai.')"
          :error="form.errors.languages"
        >
          <NativeSelect id="languages" v-model="languageChoice" :options="studyLanguageOptions($t('Nenurodyta'))" />
        </FormFieldWrapper>

        <TenantSelectField
          id="tenant_id"
          v-model="form.tenant_id"
          :tenants
          required
          :error="form.errors.tenant_id"
        />

        <FormCheckboxRow
          id="is_offered"
          v-model="form.is_offered"
          :label="$t('Siūloma priskiriant narius')"
          :hint="$t('Nebesiūloma programa lieka buvusiose pareigose.')"
        />
      </FormPanel>
    </template>

    <template v-if="enableDelete && !isCreate && !inUse" #danger-zone>
      <div class="flex items-center justify-between gap-4">
        <div>
          <h4 class="text-sm font-semibold text-destructive">
            {{ $t('Ištrinti studijų programą') }}
          </h4>
          <p class="text-xs text-muted-foreground">
            {{ $t('Studijų programa bus perkelta į šiukšliadėžę.') }}
          </p>
        </div>
        <Button
          type="button"
          variant="destructive"
          size="sm"
          class="u-touch shrink-0"
          @click="deleteConfirmOpen = true"
        >
          <Trash2 class="mr-1.5 size-4" />
          {{ $t('Ištrinti') }}
        </Button>
      </div>

      <ConfirmDialog
        v-model:open="deleteConfirmOpen"
        :title="$t('Ištrinti studijų programą?')"
        :description="$t('Studijų programa bus perkelta į šiukšliadėžę.')"
        :confirm-label="$t('Ištrinti')"
        destructive
        @confirm="emit('delete')"
      />
    </template>
  </FormPage>
</template>

<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { GraduationCap, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';

import MultiLocaleInput from '@/Components/AdminForms/MultiLocaleInput.vue';
import FormPage from '@/Components/Layouts/FormPage.vue';
import { ConfirmDialog, FormCheckboxRow, FormPanel } from '@/Components/Patterns';
import FormSection from '@/Components/Patterns/FormSection.vue';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import { getTranslatedValue } from '@/Composables/useTranslatedTitle';
import { getDegreeOptions } from '@/Utils/Degrees';
import { choiceToLanguages, languagesToChoice, studyLanguageOptions } from '@/Utils/studyLanguages';
import { ModelEnum } from '@/Types/enums';

import TenantSelectField from './TenantSelectField.vue';
import FormFieldWrapper from './FormFieldWrapper.vue';

const props = defineProps<{
  studyProgram: App.Entities.StudyProgram;
  tenants: Array<App.Entities.Tenant>;
  rememberKey?: 'CreateStudyProgram';
  enableDelete?: boolean;
  /** Assigned to someone, so the server would refuse to delete it. */
  inUse?: boolean;
}>();

const emit = defineEmits<{
  (event: 'submit:form', form: unknown): void;
  (event: 'delete'): void;
}>();

const isCreate = computed(() => !props.studyProgram?.id);
const deleteConfirmOpen = ref(false);

interface StudyProgramFormData {
  name: { lt: string; en: string };
  degree: string;
  tenant_id: number | null;
  languages: string[] | null;
  state_code: string | null;
  is_offered: boolean;
}

const initial: StudyProgramFormData = {
  ...props.studyProgram as unknown as StudyProgramFormData,
  state_code: props.studyProgram.state_code ?? null,
  is_offered: !props.studyProgram.retired_at,
};
const form = props.rememberKey ? useForm(props.rememberKey, initial) : useForm(initial);

const languageChoice = computed({
  get: () => languagesToChoice(form.languages),
  set: (choice: string) => { form.languages = choiceToLanguages(choice); },
});

const stateCode = computed({
  get: () => form.state_code ?? '',
  set: (value: string) => { form.state_code = value.trim() === '' ? null : value.trim().toUpperCase(); },
});

const title = computed(() => getTranslatedValue(form.name));

const degreeOptions = getDegreeOptions();
</script>
