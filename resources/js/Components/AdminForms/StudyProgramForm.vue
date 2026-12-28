<template>
  <FormPage
    :title="title || (isCreate ? entityText('new', 'studyProgram') : $t('Studijų programa'))"
    :bar-title="
      isCreate
        ? entityText('new', 'studyProgram')
        : getTranslatedValue(studyProgram.name, undefined, $t('Studijų programa'))
    "
    :entity-type="ModelEnum.STUDY_PROGRAM"
    required-note
    :back-href="route('studyPrograms.index')"
    :back-label="$t('Studijų programos')"
    :processing="form.processing"
    :dirty="form.isDirty"
    :errors="form.errors"
    :mode="isCreate ? 'create' : 'edit'"
    :available-locales="[]"
    :activity-subject="
      !isCreate && studyProgram.id ? { type: 'study_program', id: studyProgram.id } : undefined
    "
    :created-at="studyProgram?.created_at"
    :updated-at="studyProgram?.updated_at"
    @submit="emit('submit:form', form)"
  >
    <div class="space-y-6">
      <FormFieldWrapper
        id="name"
        :label="$t('forms.fields.title')"
        required
        :error="form.errors.name || form.errors['name.lt'] || form.errors['name.en']"
        v-bind="fieldState('name.lt')"
      >
        <MultiLocaleInput
          v-model:input="form.name"
          :placeholder="FIELD_EXAMPLES.studyProgram"
          @change="check('name.lt')"
        />
      </FormFieldWrapper>

      <div class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,14rem),1fr))] gap-4">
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
            @update:model-value="recheckName()"
          />
        </FormFieldWrapper>

        <FormFieldWrapper
          id="state_code"
          :label="$t('Valstybinis kodas')"
          :hint="$t('Pagal jį programa atpažįstama kasmet atnaujinant sąrašą, pvz., 6121BX004.')"
          :error="form.errors.state_code"
          v-bind="fieldState('state_code')"
        >
          <Input
            id="state_code"
            v-model="stateCode"
            placeholder="6121BX004"
            autocomplete="off"
            @change="recheckName('state_code')"
          />
        </FormFieldWrapper>
      </div>

      <FormFieldWrapper
        id="languages"
        :label="$t('Dėstymo kalba')"
        :hint="$t('Pagal ją viešuose kontaktuose atrenkami šios programos kuratoriai.')"
        :error="form.errors.languages"
      >
        <StudyLanguageTags
          v-model="form.languages"
          :options="STUDY_LANGUAGES"
          :label="$t('Dėstymo kalba')"
        />
      </FormFieldWrapper>
    </div>

    <slot name="usage" />

    <template #aside>
      <FormPanel :title="$t('Nustatymai')">
        <TenantSelectField
          id="tenant_id"
          v-model="form.tenant_id"
          :tenants
          required
          :error="form.errors.tenant_id"
          @update:model-value="recheckName()"
        />
      </FormPanel>
      <FormPanel
        v-if="committeeTypeIds.length || form.committees.length"
        :title="$t('Studijų programos komitetai')"
        :icon="Landmark"
        collapsible
        :open="true"
        :summary="form.committees.map(({ name }) => name).join(', ')"
        :invalid="Boolean(committeesError)"
        data-testid="study-program-committees"
      >
        <FormFieldWrapper
          id="committee_ids"
          :label="$t('Komitetai')"
          :hint="$t('Jų gali būti keli.')"
          :error="committeesError"
        >
          <CollectionRowList
            v-if="form.committees.length"
            :items="form.committees"
            :item-key="(committee) => committee.id"
            frame="panel"
          >
            <template #default="{ item: committee }">
              <div :class="[ROW_PADDING_CLASS, 'flex items-center gap-2 text-sm']">
                <span class="min-w-0 flex-1 py-2 break-words">{{ committee.name }}</span>
                <Button
                  type="button"
                  variant="ghost"
                  size="icon"
                  class="shrink-0"
                  :aria-label="$t('Atsieti komitetą: :name', { name: committee.name })"
                  @click="form.committees = form.committees.filter(({ id }) => id !== committee.id)"
                >
                  <X class="size-4" aria-hidden="true" />
                </Button>
              </div>
            </template>
          </CollectionRowList>
          <CollectionSelectDialog
            v-if="committeeTypeIds.length"
            v-model:open="committeesOpen"
            collection="institutions"
            multiple
            allow-empty
            :title="$t('Studijų programos komitetai')"
            :confirm-label="$t('common.select')"
            :search-placeholder="$t('Ieškoti komiteto pagal pavadinimą')"
            :empty-message="$t('Komitetų nerasta')"
            :base-filter-by="committeeFilter"
            :initial-hits="committeeHits"
            @confirm="
              (hits) =>
                (form.committees = hits.map((hit) => ({ id: hit.recordId, name: hit.title })))
            "
          >
            <template #trigger>
              <Button
                id="committee_ids"
                type="button"
                variant="outline"
                voice="sentence"
                class="w-full"
              >
                <Plus aria-hidden="true" />
                {{ form.committees.length ? $t('Keisti komitetus') : $t('Pasirinkti komitetus') }}
              </Button>
            </template>
          </CollectionSelectDialog>
        </FormFieldWrapper>
      </FormPanel>
    </template>

    <template v-if="enableDelete && !isCreate" #danger-zone>
      <ArchivableDangerZone
        v-if="studyProgram.id"
        entity="studyPrograms"
        noun="studyProgram"
        :record-id="studyProgram.id"
        :name="title"
        :can-delete="!inUse"
        @delete="emit('delete')"
      />
    </template>
  </FormPage>
</template>

<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Landmark, Plus, X } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import MultiLocaleInput from '@/Components/AdminForms/MultiLocaleInput.vue';
import { ArchivableDangerZone } from '@/Components/Archive';
import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import { ROW_PADDING_CLASS } from '@/Components/Collection/rowList';
import FormPage from '@/Components/Layouts/FormPage.vue';
import { FormPanel } from '@/Components/Patterns';
import { CollectionSelectDialog, normalizeHit } from '@/Components/Pickers';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import { useLiveValidation } from '@/Composables/useLiveValidation';
import { getTranslatedValue } from '@/Composables/useTranslatedTitle';
import { FIELD_EXAMPLES } from '@/Constants/I18n/Placeholders';
import { ModelEnum } from '@/Types/enums';
import { getDegreeOptions } from '@/Utils/Degrees';
import { entityText } from '@/Utils/entityText';
import { STUDY_LANGUAGES, type StudyLanguage } from '@/Utils/studyLanguages';

import FormFieldWrapper from './FormFieldWrapper.vue';
import StudyLanguageTags from './StudyLanguageTags.vue';
import TenantSelectField from './TenantSelectField.vue';

const props = withDefaults(
  defineProps<{
    studyProgram: App.Entities.StudyProgram;
    tenants: InstanceType<typeof TenantSelectField>['$props']['tenants'];
    rememberKey?: 'CreateStudyProgram';
    enableDelete?: boolean;
    /** Assigned to someone, so the server would refuse to delete it. */
    inUse?: boolean;
    committees?: { id: string; name: string }[];
    /** Institution types that look after programmes; none turns the picker off. */
    committeeTypeIds?: number[];
    /** Units besides the programme's own whose committees the user may link. */
    committeeTenantIds?: number[];
  }>(),
  {
    committees: () => [],
    committeeTypeIds: () => [],
    committeeTenantIds: () => [],
  },
);

const emit = defineEmits<{
  (event: 'submit:form', form: unknown): void;
  (event: 'delete'): void;
}>();

const isCreate = computed(() => !props.studyProgram?.id);
const committeesOpen = ref(false);

interface StudyProgramFormData {
  name: { lt: string; en: string };
  degree: string;
  tenant_id: number | null;
  languages: StudyLanguage[] | null;
  state_code: string | null;
  committees: { id: string; name: string }[];
}

const initial: StudyProgramFormData = {
  ...(props.studyProgram as unknown as StudyProgramFormData),
  state_code: props.studyProgram.state_code ?? null,
  committees: [...props.committees],
};
const form = (
  props.rememberKey ? useForm(props.rememberKey, initial) : useForm(initial)
).withPrecognition(() =>
  isCreate.value
    ? { method: 'post', url: route('studyPrograms.store') }
    : { method: 'patch', url: route('studyPrograms.update', props.studyProgram.id) },
);
const { check, fieldState } = useLiveValidation(form);

form.transform(
  ({ committees, ...data }) =>
    ({ ...data, committee_ids: committees.map(({ id }) => id) }) as unknown as StudyProgramFormData,
);

const committeeFilter = computed(() => {
  const tenantIds = [
    ...new Set([...(form.tenant_id ? [form.tenant_id] : []), ...props.committeeTenantIds]),
  ];

  return [
    `type_ids:[${props.committeeTypeIds.join(',')}]`,
    ...(tenantIds.length ? [`tenant_ids:[${tenantIds.join(',')}]`] : []),
  ].join(' && ');
});
const committeeHits = computed(() =>
  form.committees.map(({ id, name }) => normalizeHit('institutions', { id, name_lt: name })),
);
const committeesError = computed(
  () =>
    Object.entries(form.errors as Record<string, string>).find(([key]) =>
      key.startsWith('committee_ids'),
    )?.[1],
);

const stateCode = computed({
  get: () => form.state_code ?? '',
  set: (value: string) => {
    form.state_code = value.trim() === '' ? null : value.trim().toUpperCase();
  },
});

/** A name may repeat in another unit or degree, or when the programme has a state code. */
function recheckName(changed?: 'state_code') {
  const fields = [...(changed ? [changed] : []), ...(form.name.lt ? ['name.lt' as const] : [])];

  if (fields.length > 0) {
    check(fields);
  }
}

const title = computed(() => getTranslatedValue(form.name));

const degreeOptions = getDegreeOptions();
</script>
