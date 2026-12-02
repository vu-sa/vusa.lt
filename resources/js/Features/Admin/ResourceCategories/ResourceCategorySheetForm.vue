<template>
  <SheetForm
    v-model:open="open"
    required-note
    :created-at="category?.created_at"
    :updated-at="category?.updated_at"
    :title="category ? $t('Redaguoti kategoriją') : $t('Nauja kategorija')"
    :description="$t('Kategorija sugrupuoja panašius išteklius, kad juos būtų lengviau rasti.')"
    :processing="form.processing"
    :dirty="form.isDirty"
    v-model:locale="locale"
    :available-locales="['lt', 'en']"
    :missing-locale-counts
    @cancel="reset"
    @submit="submit"
  >
    <FormFieldWrapper
      id="category-name"
      :label="$t('forms.fields.title')"
      required
      :error="form.errors[`name.${locale}`] ?? form.errors.name"
    >
      <Input id="category-name" v-model="form.name[locale]" :placeholder="RESOURCE_CATEGORY_PLACEHOLDERS.name[locale]" :class="fieldSurfaceClass" />
    </FormFieldWrapper>

    <FormFieldWrapper
      id="category-description"
      :label="$t('forms.fields.description')"
      :error="form.errors[`description.${locale}`] ?? form.errors.description"
    >
      <Textarea id="category-description" v-model="form.description[locale]" rows="3" :placeholder="RESOURCE_CATEGORY_PLACEHOLDERS.description[locale]" :class="fieldSurfaceClass" />
    </FormFieldWrapper>

    <FormFieldWrapper
      id="category-icon"
      :label="$t('Ikona')"
      :error="form.errors.icon"
    >
      <Suspense>
        <FluentIconSelect :icon="form.icon" @update:icon="value => form.icon = value" />
      </Suspense>
    </FormFieldWrapper>
  </SheetForm>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';

import FluentIconSelect from '@/Components/AdminForms/FluentIconSelect.vue';
import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import SheetForm from '@/Components/Patterns/SheetForm.vue';
import { fieldSurfaceClass } from '@/Components/ui/control';
import { Input } from '@/Components/ui/input';
import { Textarea } from '@/Components/ui/textarea';
import { useSheetCrudForm } from '@/Composables/useSheetCrudForm';
import { RESOURCE_CATEGORY_PLACEHOLDERS } from '@/Constants/I18n/Placeholders';

interface CategoryInput {
  created_at?: string | null;
  updated_at?: string | null;
  id?: string | number;
  name: { lt: string; en: string };
  description: { lt: string; en: string } | null;
  icon: string | null;
}

interface CategoryFormData {
  id?: string | number;
  name: { lt: string; en: string };
  description: { lt: string; en: string };
  icon: string | null;
}

const props = defineProps<{ open: boolean; category?: CategoryInput | null }>();
const emit = defineEmits<{ 'update:open': [value: boolean]; 'saved': [] }>();

const { open, form, reset, submit, locale, missingLocaleCounts } = useSheetCrudForm<CategoryFormData, CategoryInput>({
  open: () => props.open,
  onUpdateOpen: value => emit('update:open', value),
  onSaved: () => emit('saved'),
  record: () => props.category,
  blank: () => ({ name: { lt: '', en: '' }, description: { lt: '', en: '' }, icon: null }),
  fromRecord: raw => ({
    id: raw.id,
    name: raw.name,
    description: raw.description ?? { lt: '', en: '' },
    icon: raw.icon,
  }),
  translatableFields: ['name', 'description'],
  storeUrl: () => route('resourceCategories.store'),
  updateUrl: id => route('resourceCategories.update', id),
});
</script>
