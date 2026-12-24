<template>
  <FormPage
    :title="title || (isCreate ? $t('Nauja studijų programa') : $t('Studijų programa'))"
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
    <div class="space-y-4">
      <FormFieldWrapper
        id="name"
        :label="$t('forms.fields.title')"
        required
        :error="form.errors.name || form.errors['name.lt'] || form.errors['name.en']"
      >
        <MultiLocaleInput v-model:input="form.name" :placeholder="FIELD_EXAMPLES.studyProgram" />
      </FormFieldWrapper>

      <FormFieldWrapper
        id="state_code"
        :label="$t('Valstybinis kodas')"
        :hint="$t('Pagal jį programa atpažįstama kasmet atnaujinant sąrašą, pvz., 6121BX004.')"
        :error="form.errors.state_code"
      >
        <Input id="state_code" v-model="stateCode" placeholder="6121BX004" class="max-w-56" autocomplete="off" />
      </FormFieldWrapper>
    </div>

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
          <StudyLanguageTags v-model="form.languages" :options="STUDY_LANGUAGES" :label="$t('Dėstymo kalba')" />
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

      <FormPanel
        v-if="committeeTypeIds.length || form.committees.length"
        :title="$t('Studijų programos komitetai')"
        :icon="Landmark"
        data-testid="study-program-committees"
      >
        <FormFieldWrapper id="committee_ids" :label="$t('Komitetai')" :hint="$t('Jų gali būti keli.')" :error="committeesError">
          <ul v-if="form.committees.length" class="divide-y divide-border border border-border">
            <li v-for="committee in form.committees" :key="committee.id" class="flex min-h-11 items-center gap-2 pl-3 text-sm">
              <span class="min-w-0 flex-1 py-2 break-words">{{ committee.name }}</span>
              <Button
                type="button"
                variant="ghost"
                size="icon"
                class="shrink-0 pointer-coarse:size-11"
                :aria-label="$t('Atsieti komitetą: :name', { name: committee.name })"
                @click="form.committees = form.committees.filter(({ id }) => id !== committee.id)"
              >
                <X class="size-4" aria-hidden="true" />
              </Button>
            </li>
          </ul>
          <CollectionSelectDialog
            v-if="committeeTypeIds.length"
            v-model:open="committeesOpen"
            collection="institutions"
            multiple
            allow-empty
            :title="$t('Studijų programos komitetai')"
            :confirm-label="$t('Pasirinkti')"
            :search-placeholder="$t('Ieškoti komiteto pagal pavadinimą')"
            :empty-message="$t('Komitetų nerasta')"
            :base-filter-by="committeeFilter"
            :initial-hits="committeeHits"
            @confirm="hits => (form.committees = hits.map(hit => ({ id: hit.recordId, name: hit.title })))"
          >
            <template #trigger>
              <Button id="committee_ids" type="button" variant="outline" voice="sentence" class="w-full">
                <Plus aria-hidden="true" />
                {{ form.committees.length ? $t('Keisti komitetus') : $t('Pasirinkti komitetus') }}
              </Button>
            </template>
          </CollectionSelectDialog>
        </FormFieldWrapper>
      </FormPanel>
    </template>

    <template v-if="enableDelete && !isCreate && !inUse" #danger-zone>
      <div class="flex items-center justify-between gap-4">
        <div>
          <h2 class="text-sm font-semibold text-destructive">
            {{ $t('Ištrinti studijų programą') }}
          </h2>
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
import { GraduationCap, Landmark, Plus, Trash2, X } from '@lucide/vue';
import { computed, ref } from 'vue';

import MultiLocaleInput from '@/Components/AdminForms/MultiLocaleInput.vue';
import FormPage from '@/Components/Layouts/FormPage.vue';
import { ConfirmDialog, FormCheckboxRow, FormPanel } from '@/Components/Patterns';
import { CollectionSelectDialog, normalizeHit } from '@/Components/Pickers';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import { getTranslatedValue } from '@/Composables/useTranslatedTitle';
import { getDegreeOptions } from '@/Utils/Degrees';
import { STUDY_LANGUAGES, type StudyLanguage } from '@/Utils/studyLanguages';
import { ModelEnum } from '@/Types/enums';
import { FIELD_EXAMPLES } from '@/Constants/I18n/Placeholders';

import StudyLanguageTags from './StudyLanguageTags.vue';
import TenantSelectField from './TenantSelectField.vue';
import FormFieldWrapper from './FormFieldWrapper.vue';

const props = withDefaults(defineProps<{
  studyProgram: App.Entities.StudyProgram;
  tenants: Array<App.Entities.Tenant>;
  rememberKey?: 'CreateStudyProgram';
  enableDelete?: boolean;
  /** Assigned to someone, so the server would refuse to delete it. */
  inUse?: boolean;
  committees?: { id: string; name: string }[];
  /** Institution types that look after programmes; none turns the picker off. */
  committeeTypeIds?: number[];
  /** Units besides the programme's own whose committees the user may link. */
  committeeTenantIds?: number[];
}>(), {
  committees: () => [],
  committeeTypeIds: () => [],
  committeeTenantIds: () => [],
});

const emit = defineEmits<{
  (event: 'submit:form', form: unknown): void;
  (event: 'delete'): void;
}>();

const isCreate = computed(() => !props.studyProgram?.id);
const deleteConfirmOpen = ref(false);
const committeesOpen = ref(false);

interface StudyProgramFormData {
  name: { lt: string; en: string };
  degree: string;
  tenant_id: number | null;
  languages: StudyLanguage[] | null;
  state_code: string | null;
  is_offered: boolean;
  committees: { id: string; name: string }[];
}

const initial: StudyProgramFormData = {
  ...props.studyProgram as unknown as StudyProgramFormData,
  state_code: props.studyProgram.state_code ?? null,
  is_offered: !props.studyProgram.retired_at,
  committees: [...props.committees],
};
const form = props.rememberKey ? useForm(props.rememberKey, initial) : useForm(initial);

form.transform(({ committees, ...data }) => ({ ...data, committee_ids: committees.map(({ id }) => id) }) as unknown as StudyProgramFormData);

const committeeFilter = computed(() => {
  const tenantIds = [...new Set([...(form.tenant_id ? [form.tenant_id] : []), ...props.committeeTenantIds])];

  return [`type_ids:[${props.committeeTypeIds.join(',')}]`, ...(tenantIds.length ? [`tenant_ids:[${tenantIds.join(',')}]`] : [])].join(' && ');
});
const committeeHits = computed(() => form.committees.map(({ id, name }) => normalizeHit('institutions', { id, name_lt: name })));
const committeesError = computed(() => Object.entries(form.errors as Record<string, string>)
  .find(([key]) => key.startsWith('committee_ids'))?.[1]);

const stateCode = computed({
  get: () => form.state_code ?? '',
  set: (value: string) => { form.state_code = value.trim() === '' ? null : value.trim().toUpperCase(); },
});

const title = computed(() => getTranslatedValue(form.name));

const degreeOptions = getDegreeOptions();
</script>
