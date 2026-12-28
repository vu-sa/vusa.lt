<template>
  <SheetForm
    v-model:locale="locale"
    :open
    :title="$t('forms.sections.form_field')"
    :save-label="$t('common.submit')"
    :dirty="model.isDirty"
    required-note
    initial-focus="form-field-label"
    :available-locales="['lt', 'en']"
    :missing-locale-counts
    @update:open="emit('update:open', $event)"
    @submit="handleSubmit"
  >
    <FormFieldWrapper id="form-field-label" :label="$t('forms.fields.name')" required>
      <Input
        id="form-field-label"
        v-model="model.label[locale]"
        :placeholder="FIELD_EXAMPLES.formField[locale]"
        data-testid="form-field-label"
      />
    </FormFieldWrapper>

    <FormFieldWrapper id="form-field-description" :label="$t('Trumpas paaiškinimas')">
      <TiptapEditor
        :key="locale"
        v-model="model.description[locale]"
        :lang="locale"
        tools="description"
        :placeholder="examples.description[locale]"
        html
      />
    </FormFieldWrapper>

    <FormFieldWrapper id="type" :label="$t('Tipas')" required>
      <NativeSelect
        id="type"
        v-model="model.type"
        :options
        :disabled="hasRegistrations"
        :placeholder="$t('Pasirink tipą')"
      />
    </FormFieldWrapper>

    <FormFieldWrapper v-if="subtypeOptions.length > 0" id="subtype" :label="$t('Subtipas')">
      <NativeSelect
        id="subtype"
        v-model="model.subtype"
        :options="subtypeOptions"
        :disabled="hasRegistrations"
        :placeholder="$t('Pasirink subtipą')"
        :placeholder-value="null"
        placeholder-selectable
      />
    </FormFieldWrapper>

    <template v-if="model.type === 'enum' || model.type === 'select'">
      <FormFieldWrapper v-if="!model.use_model_options" id="options" :label="$t('Reikšmės')">
        <DynamicListInput
          v-model="model.options"
          :create-item="onCreate"
          allow-empty
          :can-remove="canRemoveChoice"
          :empty-text="$t('Nėra pridėtų reikšmių')"
          :add-first-text="$t('Pridėti pirmą reikšmę')"
          :add-text="$t('Pridėti reikšmę')"
        >
          <template #item="{ item, index }">
            <div class="flex flex-row items-center gap-2">
              <FormFieldWrapper :id="`option-value-${index}`" :label="$t('Reikšmė')" required>
                <Input
                  :id="`option-value-${index}`"
                  :model-value="item.value ?? undefined"
                  :disabled="item.locked"
                  :placeholder="examples.optionValue[locale]"
                  @update:model-value="item.value = $event"
                />
              </FormFieldWrapper>
              <FormFieldWrapper :id="`option-label-${index}`" :label="$t('Pavadinimas')" required>
                <Input
                  :id="`option-label-${index}`"
                  v-model="item.label[locale]"
                  :placeholder="examples.optionLabel[locale]"
                />
              </FormFieldWrapper>
            </div>
          </template>
        </DynamicListInput>
      </FormFieldWrapper>

      <Collapsible v-model:open="advancedOpen">
        <CollapsibleTrigger as-child>
          <button
            type="button"
            class="flex w-full items-center justify-between border border-border bg-secondary px-3 py-2 text-sm font-semibold transition-colors u-touch hover:bg-accent"
          >
            <span>{{ $t('Papildomi nustatymai') }}</span>
            <ChevronDown
              class="size-4 text-muted-foreground transition-transform duration-200"
              :class="{ 'rotate-180': advancedOpen }"
            />
          </button>
        </CollapsibleTrigger>
        <CollapsibleContent>
          <div class="space-y-4 border border-t-0 border-border bg-card p-4">
            <FormCheckboxRow
              id="use_model_options"
              v-model="model.use_model_options"
              :label="$t('Naudoti sistemos modelio reikšmes')"
              :disabled="hasRegistrations"
            />
            <FormFieldWrapper id="option_source" :label="$t('Duomenų šaltinis')">
              <NativeSelect
                id="option_source"
                :model-value="model.option_source"
                :options="fieldModels"
                :disabled="hasRegistrations || !model.use_model_options"
                :placeholder="$t('Pasirink modelį')"
                :placeholder-value="null"
                placeholder-selectable
                @update:model-value="
                  model.option_source = typeof $event === 'string' ? $event : null
                "
              />
            </FormFieldWrapper>
          </div>
        </CollapsibleContent>
      </Collapsible>
    </template>

    <FormCheckboxRow
      id="is_required"
      v-model="model.is_required"
      :label="$t('Privalomas laukas')"
      :disabled="hasRegistrations && !savedField?.is_required"
    />

    <FormFieldWrapper id="default_value" :label="$t('Automatiškai įrašomas atsakymas')">
      <Input
        id="default_value"
        v-model="model.default_value[locale]"
        :placeholder="examples.defaultValue[locale]"
      />
    </FormFieldWrapper>

    <FormFieldWrapper id="placeholder" :label="$t('Pagalbinis tekstas laukelyje')">
      <Input
        id="placeholder"
        v-model="model.placeholder[locale]"
        :placeholder="examples.placeholder[locale]"
      />
    </FormFieldWrapper>
  </SheetForm>
</template>

<script setup lang="ts">
import { useForm, type InertiaForm } from '@inertiajs/vue3';
import { ChevronDown } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, toRaw, watch } from 'vue';

import FormCheckboxRow from '@/Components/Patterns/FormCheckboxRow.vue';
import SheetForm from '@/Components/Patterns/SheetForm.vue';
import TiptapEditor from '@/Components/TipTap/TiptapEditor.vue';
import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/Components/ui/collapsible';
import { DynamicListInput } from '@/Components/ui/dynamic-list-input';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import { FIELD_EXAMPLES, FORM_FIELD_EXAMPLES as examples } from '@/Constants/I18n/Placeholders';
import { missingTranslationCounts, type FormLocale } from '@/Utils/formLocale';

import FormFieldWrapper from './FormFieldWrapper.vue';

const props = defineProps<{
  open: boolean;
  formField: App.Entities.FormField | Record<string, unknown>;
  savedField?: Record<string, unknown>;
  hasRegistrations?: boolean;
  fieldModels?: { value: string; label: string }[];
}>();

const emit = defineEmits<{
  submit: [form: unknown];
  'update:open': [value: boolean];
}>();

interface Translation {
  lt: string;
  en: string;
}
interface ChoiceDraft {
  value: string | number | null;
  label: Translation;
  locked: boolean;
}

interface FieldDraft {
  type: string | null;
  subtype: string | null;
  label: Translation;
  description: Translation;
  default_value: Translation;
  placeholder: Translation;
  options: ChoiceDraft[];
  is_required: boolean;
  use_model_options: boolean;
  option_source: string | null;
}

const blankTranslation = (): Translation => ({ lt: '', en: '' });
/** Older fields may store a translation as null or a plain string; the switch needs both keys to bind to. */
const translation = (value: unknown): Translation =>
  typeof value === 'string'
    ? { lt: value, en: '' }
    : { ...blankTranslation(), ...((value as Partial<Translation> | null) ?? {}) };

const choices = (field: Record<string, unknown> | undefined) =>
  (field?.options as { value: string | number | null; label: Partial<Translation> }[] | null) ?? [];
const canRemoveChoice = (choice: ChoiceDraft) => !choice.locked;

function draftChoices(field: Record<string, unknown>): ChoiceDraft[] {
  const values = props.hasRegistrations ? choices(props.savedField).map(({ value }) => value) : [];
  return choices(field).map(({ value, label }) => {
    const savedIndex = values.findIndex((saved) => String(saved ?? '') === String(value ?? ''));
    if (savedIndex !== -1) values.splice(savedIndex, 1);

    return {
      value,
      label: translation(label),
      locked: savedIndex !== -1,
    };
  });
}

const toDraft = (field: Record<string, unknown>): FieldDraft => ({
  type: (field.type as string | null) ?? null,
  subtype: (field.subtype as string | null) ?? null,
  label: translation(field.label),
  description: translation(field.description),
  default_value: translation(field.default_value),
  placeholder: translation(field.placeholder),
  options: draftChoices(field),
  is_required: Boolean(field.is_required),
  use_model_options: Boolean(field.use_model_options),
  option_source: (field.option_source as string | null) ?? null,
});

const source = () => structuredClone(toRaw(props.formField)) as Record<string, unknown>;
// Widened on purpose: useForm's generic over a caller's form type exceeds tsc's instantiation depth.
const createForm = useForm as unknown as (data: FieldDraft) => InertiaForm<FieldDraft>;
const model = createForm(toDraft(source()));
const advancedOpen = ref(false);
const locale = ref<FormLocale>('lt');

// The sheet stays mounted between fields, so each open starts from the field it was opened for.
watch(
  () => [props.open, props.formField] as const,
  ([isOpen]) => {
    if (isOpen) {
      model.defaults(toDraft(source()));
      model.reset();
      locale.value = 'lt';
    }
  },
);

const missingLocaleCounts = computed(() =>
  missingTranslationCounts([
    model.label,
    model.description,
    model.default_value,
    model.placeholder,
    ...(['enum', 'select'].includes(model.type ?? '')
      ? model.options.map((option) => option.label)
      : []),
  ]),
);

const options = [
  { value: 'string', label: $t('Tekstas') },
  { value: 'boolean', label: $t('Taip / Ne') },
  { value: 'enum', label: $t('Pasirinkimas') },
  { value: 'number', label: $t('Skaičius') },
  { value: 'date', label: $t('Data') },
];

const subtypeOptions = computed(() => {
  if (model.type === 'string') {
    return [
      { value: 'name', label: $t('Vardas') },
      { value: 'email', label: $t('El. paštas') },
      { value: 'textarea', label: $t('Ilgo teksto laukas') },
    ];
  }
  return [];
});

function onCreate() {
  return {
    value: '',
    locked: false,
    label: { lt: '', en: '' },
  };
}

// The field's own keys (id, order, form_id…) travel back with the edited attributes.
const handleSubmit = () => {
  model.defaults();
  const { options, label, description, default_value, placeholder, ...attributes } = model.data();
  emit('submit', {
    ...source(),
    ...attributes,
    label: { ...label },
    description: { ...description },
    default_value: { ...default_value },
    placeholder: { ...placeholder },
    options: options.map((choice) => ({ value: choice.value, label: { ...choice.label } })),
  });
};
</script>
