<template>
  <FormPage
    :title="formTitle || (isEditing ? $t('Forma') : $t('Nauja registracijos forma'))"
    :bar-title="
      isEditing
        ? getTranslatedValue(props.form.name, undefined, $t('Forma'))
        : $t('Nauja registracijos forma')
    "
    :entity-type="ModelEnum.FORM"
    required-note
    :activity-subject="isEditing && form.id ? { type: 'form', id: String(form.id) } : undefined"
    :public-url="publicUrl('lt')"
    :created-at="form.created_at as string | undefined"
    :updated-at="form.updated_at as string | undefined"
    :back-href="isEditing && form.id ? route('forms.show', form.id) : route('forms.index')"
    :back-label="isEditing ? $t('Į formą') : $t('Formos')"
    :processing="form.processing"
    :dirty="form.isDirty"
    :errors="form.errors"
    :field-ids
    :mode="isEditing ? 'edit' : 'create'"
    :locale="activeLocale"
    :available-locales="['lt', 'en']"
    :missing-locale-counts
    @update:locale="activeLocale = $event"
    @submit="emit('submit:form', form)"
  >
    <FormFieldWrapper
      id="form-name"
      :label="$t('forms.fields.name')"
      required
      :error="form.errors[`name.${activeLocale}`]"
    >
      <Input
        id="form-name"
        v-model="form.name[activeLocale]"
        :placeholder="FIELD_EXAMPLES.form[activeLocale]"
      />
    </FormFieldWrapper>

    <FormFieldWrapper
      id="form-description"
      :label="$t('forms.fields.description')"
      :error="form.errors[`description.${activeLocale}`]"
    >
      <TiptapEditor
        :key="activeLocale"
        v-model="form.description[activeLocale]"
        :lang="activeLocale"
        tools="description"
        html
      />
    </FormFieldWrapper>

    <FormSection
      :title="$t('forms.sections.form_fields')"
      :description="$t('forms.helpers.registrations_count', { count: String(registrationsCount) })"
    >
      <div v-if="hasRegistrations" class="mb-2">
        <Link
          :href="route('forms.show', form.id)"
          class="text-xs font-medium text-primary underline underline-offset-2"
        >
          {{ $t('forms.helpers.view_registrations') }}
        </Link>
      </div>

      <div
        v-if="hasRegistrations"
        class="flex items-center gap-2 u-inset border border-border p-2.5 text-xs text-muted-foreground"
      >
        <Info class="size-4 shrink-0" />
        <span>{{
          $t('Formos laukelių pridėti ar ištrinti nebegalima, nes forma jau turi registracijų.')
        }}</span>
      </div>

      <template v-if="form.form_fields.length">
        <div class="flex flex-wrap items-center justify-end gap-2">
          <Button
            v-if="form.form_fields.length > 1"
            type="button"
            variant="outline"
            size="sm"
            voice="sentence"
            class="u-touch"
            @click="isReordering = !isReordering"
          >
            <ArrowUpDown class="size-4" aria-hidden="true" />
            {{ isReordering ? $t('Baigti tvarkymą') : $t('Keisti tvarką') }}
          </Button>
        </div>

        <component
          :is="fieldList"
          :items="form.form_fields"
          :item-key="fieldKey"
          frame="panel"
          @update:items="reorderFields"
        >
          <template #default="{ item: model }">
            <CollectionRow :class="ROW_PADDING_CLASS">
              <div class="flex min-w-0 items-center gap-2.5">
                <span class="text-muted-foreground">
                  <Type v-if="model.type === 'string'" class="size-4" />
                  <CheckSquare v-else-if="model.type === 'boolean'" class="size-4" />
                  <List v-else-if="model.type === 'enum'" class="size-4" />
                  <Hash v-else-if="model.type === 'number'" class="size-4" />
                  <Calendar v-else-if="model.type === 'date'" class="size-4" />
                  <Type v-else class="size-4" />
                </span>

                <span
                  v-if="model.is_required"
                  class="font-semibold text-destructive"
                  :title="$t('Privalomas laukas')"
                  >*</span
                >

                <span class="truncate font-medium">
                  {{ getTranslatedValue(model.label) || '—' }}
                </span>
              </div>

              <template v-if="!isReordering" #trailing>
                <div class="flex shrink-0 items-center gap-1">
                  <Button
                    type="button"
                    variant="ghost"
                    size="icon-sm"
                    :aria-label="$t('common.edit')"
                    @click="handleEditFormField(model)"
                  >
                    <Pencil class="size-4" aria-hidden="true" />
                  </Button>
                  <Button
                    v-if="!hasRegistrations"
                    type="button"
                    variant="ghost"
                    size="icon-sm"
                    class="text-destructive hover:text-destructive"
                    :aria-label="$t('common.delete')"
                    @click="handleDeleteFormField(model)"
                  >
                    <Trash2 class="size-4" aria-hidden="true" />
                  </Button>
                </div>
              </template>
            </CollectionRow>
          </template>
        </component>

        <FillActionButton
          v-if="!hasRegistrations"
          :label="$t('common.add')"
          data-testid="add-form-field"
          @click="handleNewFormFieldCreate"
        />
      </template>
      <EmptyState
        v-else
        :title="$t('forms.no_fields')"
        :action-label="hasRegistrations ? undefined : $t('common.add')"
        @action="handleNewFormFieldCreate"
      />
    </FormSection>

    <template #aside>
      <FormPanel :title="$t('Paskelbimas ir nuoroda')" :icon="Send">
        <div class="space-y-3">
          <PermalinkField
            :permalink="form.path.lt"
            :base-url="registrationBaseUrl('lt')"
            label="LT"
            :view-url="publicUrl('lt')"
            :changed="pathChanged('lt')"
            @update:permalink="onPathInput('lt', $event)"
          />
          <PermalinkField
            :permalink="form.path.en"
            :base-url="registrationBaseUrl('en')"
            label="EN"
            :view-url="publicUrl('en')"
            :changed="pathChanged('en')"
            @update:permalink="onPathInput('en', $event)"
          />
          <div
            v-if="pathChangedOnExistingForm"
            :class="[
              'flex items-center gap-2 border p-2.5 text-xs font-medium',
              'border-status-attention-border bg-status-attention-surface text-status-attention',
            ]"
          >
            <AlertTriangle class="size-4 shrink-0" />
            <span>{{ $t('Atsargiai: pakeitus nuorodą, sena nuoroda nebeveiks!') }}</span>
          </div>
        </div>

        <TenantSelectField
          v-if="assignableTenants && assignableTenants.length > 0"
          id="form-tenant"
          v-model="form.tenant_id"
          :tenants="assignableTenants"
          :error="form.errors.tenant_id"
        />

        <FormFieldWrapper id="form-publish-time" :label="$t('forms.fields.form_publish_time')">
          <DateTimePicker
            id="form-publish-time"
            v-model="publishTimeDate"
            :time-zone="VILNIUS_TIMEZONE"
            clearable
            @change="onPublishTimeChange"
          />
        </FormFieldWrapper>
      </FormPanel>

      <FormPanel :title="$t('forms.sections.answers')" :icon="Inbox">
        <FormFieldWrapper
          id="form-close-time"
          :label="$t('forms.fields.close_time')"
          :error="form.errors.close_time"
        >
          <DateTimePicker
            id="form-close-time"
            v-model="closeTimeDate"
            :time-zone="VILNIUS_TIMEZONE"
            clearable
            @change="onCloseTimeChange"
          />
        </FormFieldWrapper>

        <FormFieldWrapper
          v-if="form.close_time"
          id="form-closed-message"
          :label="$t('forms.fields.closed_message')"
          :error="form.errors[`closed_message.${activeLocale}`]"
        >
          <Textarea
            id="form-closed-message"
            v-model="form.closed_message[activeLocale]"
            rows="2"
            :placeholder="FIELD_EXAMPLES.formClosed[activeLocale]"
          />
        </FormFieldWrapper>

        <FormCheckboxRow
          v-model="form.is_anonymous"
          class="-mx-4 -mb-4 border-t"
          :label="$t('forms.fields.is_anonymous')"
          :hint="
            hasRegistrations
              ? $t('forms.validation.answered_anonymity')
              : $t('forms.helpers.is_anonymous')
          "
          :disabled="hasRegistrations"
        />
      </FormPanel>
    </template>

    <template v-if="isEditing && enableDelete" #danger-zone>
      <FormDangerZone
        entity="form"
        :name="formTitle"
        :note="$t('forms.delete_notes.form')"
        @confirm="emit('delete')"
      />
    </template>

    <FormFieldForm
      v-model:open="showFormFieldModal"
      :field-models="fieldModelOptions"
      :has-registrations
      :form-field="selectedFormField"
      :saved-field="savedFormField"
      @submit="handleFormFieldSubmitted"
    />
  </FormPage>
</template>

<script setup lang="ts">
import { Link, useForm, usePage } from '@inertiajs/vue3';
import {
  AlertTriangle,
  ArrowUpDown,
  Calendar,
  CheckSquare,
  Hash,
  Inbox,
  Info,
  List,
  Pencil,
  Send,
  Trash2,
  Type,
} from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, toRaw, watch } from 'vue';

import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import { ROW_PADDING_CLASS } from '@/Components/Collection/rowList';
import SortableRowList from '@/Components/Collection/SortableRowList.vue';
import FormPage from '@/Components/Layouts/FormPage.vue';
import {
  FormCheckboxRow,
  FormDangerZone,
  FormPanel,
  EmptyState,
  FillActionButton,
} from '@/Components/Patterns';
import FormSection from '@/Components/Patterns/FormSection.vue';
import TiptapEditor from '@/Components/TipTap/TiptapEditor.vue';
import { Button } from '@/Components/ui/button';
import { DateTimePicker } from '@/Components/ui/date-picker';
import { Input } from '@/Components/ui/input';
import { Textarea } from '@/Components/ui/textarea';
import { getTranslatedValue } from '@/Composables/useTranslatedTitle';
import { FIELD_EXAMPLES } from '@/Constants/I18n/Placeholders';
import { ModelEnum } from '@/Types/enums';
import { formFieldTemplate } from '@/Types/formTemplates';
import { parseDate, VILNIUS_TIMEZONE } from '@/Utils/dateTime';
import { localizedSlug } from '@/Utils/LocalizedRoutes';
import { generateSlug } from '@/Utils/String';

import FormFieldForm from './FormFieldForm.vue';
import FormFieldWrapper from './FormFieldWrapper.vue';
import PermalinkField from './PermalinkField.vue';
import TenantSelectField from './TenantSelectField.vue';

type Locale = 'lt' | 'en';

interface FormFieldItem {
  id: string | number;
  type?: string;
  label?: Record<string, string> | string;
  order?: number;
  is_required?: boolean;
  [key: string]: string | number | boolean | string[] | Record<string, string> | null | undefined;
}

interface FormValues {
  id?: string | number;
  name: Record<Locale, string>;
  description: Record<Locale, string>;
  path: Record<Locale, string>;
  tenant_id?: number | null;
  publish_time?: string | null;
  close_time: string | null;
  closed_message: Record<Locale, string>;
  is_anonymous: boolean;
  form_fields: FormFieldItem[];
  created_at?: string;
  updated_at?: string;
}

const props = defineProps<{
  form: Record<string, unknown>;
  assignableTenants?: Array<App.Entities.Tenant>;
  fieldModelOptions?: Array<{ value: string; label: string }>;
  fieldModelFields?: Array<{ value: string; label: string }>;
  enableDelete?: boolean;
}>();

const emit = defineEmits<{
  (event: 'submit:form', form: unknown): void;
  (event: 'delete'): void;
}>();

const activeLocale = ref<Locale>('lt');
const isReordering = ref(false);

const showFormFieldModal = ref(false);
const selectedFormField = ref<typeof formFieldTemplate & { id?: string | number; order?: number }>(
  formFieldTemplate,
);

// Translatable columns normalisation
const form = useForm<FormValues>({
  ...props.form,
  name: (props.form.name ?? { lt: '', en: '' }) as Record<Locale, string>,
  description: (props.form.description ?? { lt: '', en: '' }) as Record<Locale, string>,
  path: (props.form.path ?? { lt: '', en: '' }) as Record<Locale, string>,
  close_time: (props.form.close_time ?? null) as string | null,
  closed_message: {
    lt: '',
    en: '',
    ...(props.form.closed_message as Record<Locale, string> | null),
  } as Record<Locale, string>,
  is_anonymous: Boolean(props.form.is_anonymous),
  form_fields: (props.form.form_fields ?? []) as FormFieldItem[],
});

const savedFormField = computed(() =>
  (props.form.form_fields as FormFieldItem[] | undefined)?.find(
    (field) => field.id === selectedFormField.value.id,
  ),
);

const isEditing = computed(() => Boolean(form.id));
const formTitle = computed(() => form.name?.lt || form.name?.en || '');

const registrationsCount = computed(() => Number(props.form.registrations_count) || 0);
const hasRegistrations = computed(() => registrationsCount.value > 0);

const fieldIds = {
  'name.lt': 'form-name',
  'name.en': 'form-name',
  tenant_id: 'form-tenant',
};

const missingLocaleCounts = computed(() => ({
  lt: (form.name?.lt ?? '').trim() === '' ? 1 : 0,
  en: (form.name?.en ?? '').trim() === '' ? 1 : 0,
}));

const originalPath: Record<Locale, string> = {
  lt: (props.form.path as Record<string, string> | undefined)?.lt ?? '',
  en: (props.form.path as Record<string, string> | undefined)?.en ?? '',
};

// A saved form without an address is reached only through the pages that embed it, so renaming it adds none.
const pathTouched = ref<Record<Locale, boolean>>({ lt: isEditing.value, en: isEditing.value });

const pathChanged = (locale: Locale) =>
  originalPath[locale] !== '' && form.path[locale] !== originalPath[locale];

const pathChangedOnExistingForm = computed(() => pathChanged('lt') || pathChanged('en'));

const registrationBaseUrl = (locale: Locale) =>
  `${usePage().props.app.url}/${locale}/${localizedSlug('registrationString', locale)}`;

const publicUrl = (locale: Locale) =>
  form.path[locale] ? `${registrationBaseUrl(locale)}/${form.path[locale]}` : undefined;

const onPathInput = (locale: Locale, value: string) => {
  pathTouched.value[locale] = true;
  form.path[locale] = value;
};

// Keep URL in sync with name until manually edited
(['lt', 'en'] as Locale[]).forEach((locale) => {
  watch(
    () => form.name?.[locale],
    (name) => {
      if (pathTouched.value[locale]) {
        return;
      }

      form.path[locale] = generateSlug(String(name || ''));
    },
  );
});

const publishTimeDate = ref<Date | null>(parseDate(form.publish_time as string | null));

const onPublishTimeChange = (date: Date | null) => {
  form.publish_time = date ? date.toISOString() : null;
};

const closeTimeDate = ref<Date | null>(parseDate(form.close_time));

const onCloseTimeChange = (date: Date | null) => {
  form.close_time = date ? date.toISOString() : null;
};

const fieldKey = (field: FormFieldItem) => field.id;

// A dynamic component drops the lists' generics, so the slot would type its item as unknown.
type FieldList = new () => {
  $props: {
    items: FormFieldItem[];
    itemKey: typeof fieldKey;
    frame: 'panel';
    'onUpdate:items'?: (fields: FormFieldItem[]) => void;
  };
  $slots: { default: (props: { item: FormFieldItem; index: number }) => unknown };
};
const fieldList = computed(
  () => (isReordering.value ? SortableRowList : CollectionRowList) as unknown as FieldList,
);

function reorderFields(fields: FormFieldItem[]): void {
  form.form_fields = fields;
  updateFieldOrders();
}

function updateFieldOrders(): void {
  form.form_fields.forEach((field: FormFieldItem, idx: number) => {
    field.order = idx + 1;
  });
}

function handleNewFormFieldCreate() {
  selectedFormField.value = structuredClone(formFieldTemplate);
  selectedFormField.value.id = `new-${crypto.randomUUID()}`;
  selectedFormField.value.order = form.form_fields.length + 1;
  showFormFieldModal.value = true;
}

function handleEditFormField(model: unknown) {
  selectedFormField.value = structuredClone(toRaw(model) as typeof formFieldTemplate);
  showFormFieldModal.value = true;
}

function handleDeleteFormField(model: FormFieldItem) {
  const formFieldIndex = form.form_fields.findIndex(
    (field: FormFieldItem) => field.id === model.id,
  );
  if (formFieldIndex !== -1) {
    form.form_fields.splice(formFieldIndex, 1);
    updateFieldOrders();
  }
}

function handleFormFieldSubmitted(formField: unknown) {
  const fieldItem = formField as FormFieldItem;
  const formFieldIndex = form.form_fields.findIndex(
    (field: FormFieldItem) => field.id === fieldItem.id,
  );

  if (formFieldIndex !== -1) {
    form.form_fields[formFieldIndex] = fieldItem;
  } else {
    form.form_fields.push(fieldItem);
  }

  updateFieldOrders();
  showFormFieldModal.value = false;
}

defineExpose({
  form,
  showFormFieldModal,
  selectedFormField,
  handleDeleteFormField,
  handleEditFormField,
  handleNewFormFieldCreate,
  onPathInput,
  pathChangedOnExistingForm,
});
</script>
