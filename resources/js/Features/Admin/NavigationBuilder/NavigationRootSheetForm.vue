<template>
  <SheetForm
    v-model:open="open"
    :created-at="root?.created_at"
    :updated-at="root?.updated_at"
    :title="root ? $t('navigation.builder.edit_root') : $t('navigation.builder.add_root')"
    :processing="form.processing"
    :dirty="form.isDirty"
    initial-focus="navigation-root-name"
    @cancel="reset"
    @submit="submit"
  >
    <FormFieldWrapper
      id="navigation-root-name"
      :label="$t('navigation.form.name')"
      required
      :error="form.errors.name"
    >
      <Input
        id="navigation-root-name"
        v-model="form.name"
        :placeholder="$t('navigation.placeholders.name_root')"
      />
    </FormFieldWrapper>

    <div class="overflow-hidden u-panel">
      <FormCheckboxRow v-model="form.is_active" :label="$t('navigation.form.is_active')" />
    </div>
  </SheetForm>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import FormCheckboxRow from '@/Components/Patterns/FormCheckboxRow.vue';
import SheetForm from '@/Components/Patterns/SheetForm.vue';
import { Input } from '@/Components/ui/input';
import { useSheetCrudForm } from '@/Composables/useSheetCrudForm';

import type { AdminNavigationLink } from './types';

export interface NavigationRootRecord extends Pick<
  AdminNavigationLink,
  'id' | 'name' | 'url' | 'lang' | 'is_active' | 'extra_attributes'
> {
  created_at?: string | null;
  updated_at?: string | null;
}

interface NavigationRootFormData {
  name: string;
  url: string;
  parent_id: number;
  lang: string;
  is_active: boolean;
  extra_attributes: Record<string, never>;
}

/** A top-level menu only opens its links, so a name and its visibility are all it has. */
const props = defineProps<{
  open: boolean;
  lang: 'lt' | 'en';
  root?: NavigationRootRecord | null;
}>();

const emit = defineEmits<{
  'update:open': [value: boolean];
  saved: [];
}>();

const { open, form, reset, submit } = useSheetCrudForm<
  NavigationRootFormData,
  NavigationRootRecord
>({
  open: () => props.open,
  onUpdateOpen: (value) => emit('update:open', value),
  onSaved: () => emit('saved'),
  record: () => props.root,
  blank: () => ({
    name: '',
    url: '#',
    parent_id: 0,
    lang: props.lang,
    is_active: true,
    extra_attributes: {},
  }),
  fromRecord: (raw) => ({
    name: raw.name ?? '',
    url: raw.url || '#',
    parent_id: 0,
    lang: raw.lang,
    is_active: raw.is_active,
    extra_attributes: (raw.extra_attributes ?? {}) as Record<string, never>,
  }),
  storeUrl: () => route('navigation.store'),
  updateUrl: (id) => route('navigation.update', id),
});
</script>
