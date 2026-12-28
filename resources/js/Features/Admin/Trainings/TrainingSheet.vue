<template>
  <SheetForm
    v-model:open="open"
    v-model:locale="locale"
    :title="training ? entityText('edit', 'training') : $t('shell.actions.new_training.title')"
    :description="training ? undefined : $t('trainings.files_after_save')"
    :dirty="form.isDirty"
    :processing="form.processing"
    :available-locales="['lt', 'en']"
    :missing-locale-counts="{ en: form.title.en.trim() ? 0 : 1 }"
    initial-focus="training-title"
    @submit="submit"
  >
    <FormFieldWrapper
      id="training-title"
      :label="$t('learning_library.fields.title')"
      :required="locale === 'lt'"
      :error="form.errors[`title.${locale}`]"
    >
      <Input
        id="training-title"
        v-model="form.title[locale]"
        :placeholder="FIELD_EXAMPLES.training[locale]"
        data-testid="training-title"
      />
    </FormFieldWrapper>
    <FormFieldWrapper
      id="training-date"
      :label="$t('forms.fields.date')"
      required
      :error="form.errors.date"
    >
      <DatePicker
        :model-value="form.date"
        data-testid="training-date"
        @update:model-value="
          (value?: Date) => (form.date = value ? toNaiveDateTimeString(value).slice(0, 10) : null)
        "
      />
    </FormFieldWrapper>
    <TenantSelectField
      v-if="!scope.canTargetEverywhere"
      id="training-tenant"
      v-model="form.tenant_id"
      :tenants="scope.tenants"
      :error="form.errors.tenant_id"
    />
    <FormFieldWrapper
      id="training-description"
      :label="$t('trainings.description')"
      :error="form.errors[`description.${locale}`]"
    >
      <TiptapEditor
        :key="locale"
        v-model="form.description[locale]"
        :lang="locale"
        tools="description"
        html
        :extensions="[createWikiLinkExtension()]"
        data-testid="training-description"
      />
    </FormFieldWrapper>

    <fieldset class="space-y-2" data-slot="training-links">
      <legend class="text-sm font-medium text-foreground">
        {{ $t('trainings.links') }}
      </legend>
      <div v-for="(link, index) in form.links" :key="index" class="space-y-1">
        <div class="flex items-start gap-2">
          <div class="grid min-w-0 flex-1 gap-2 sm:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]">
            <Input
              v-model="link.label"
              :aria-label="$t('trainings.link_label')"
              :placeholder="$t('trainings.link_label_example')"
              data-testid="training-link-label"
            />
            <Input
              v-model="link.url"
              type="url"
              inputmode="url"
              :aria-label="$t('trainings.link_url')"
              placeholder="https://…"
              data-testid="training-link-url"
            />
          </div>
          <Button
            type="button"
            variant="ghost"
            size="icon"
            :aria-label="`${$t('common.remove')}: ${link.label || link.url || index + 1}`"
            @click="form.links.splice(index, 1)"
          >
            <X class="size-4" aria-hidden="true" />
          </Button>
        </div>
        <p v-if="linkError(index)" role="alert" class="text-xs text-destructive">
          {{ linkError(index) }}
        </p>
      </div>
      <Button
        type="button"
        variant="outline"
        voice="sentence"
        size="sm"
        data-testid="add-training-link"
        @click="form.links.push({ label: '', url: '' })"
      >
        <Plus class="size-4" aria-hidden="true" />{{ $t('trainings.add_link') }}
      </Button>
    </fieldset>
  </SheetForm>
</template>

<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Plus, X } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { ref, watch } from 'vue';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import TenantSelectField from '@/Components/AdminForms/TenantSelectField.vue';
import { SheetForm } from '@/Components/Patterns';
import TiptapEditor from '@/Components/TipTap/TiptapEditor.vue';
import { Button } from '@/Components/ui/button';
import { DatePicker } from '@/Components/ui/date-picker';
import { Input } from '@/Components/ui/input';
import { FIELD_EXAMPLES } from '@/Constants/I18n/Placeholders';
import { createWikiLinkExtension } from '@/Features/Admin/Knowledge/wikiLinkExtension';
import type { TrainingEditData, TrainingScope } from '@/Types/learning';
import { toNaiveDateTimeString } from '@/Utils/dateTime';
import { entityText } from '@/Utils/entityText';

const props = defineProps<{
  training?: TrainingEditData;
  scope: TrainingScope;
}>();
const open = defineModel<boolean>('open', { required: true });

const locale = ref<'lt' | 'en'>('lt');
const values = () => ({
  title: { lt: props.training?.title.lt ?? '', en: props.training?.title.en ?? '' },
  description: {
    lt: props.training?.description.lt ?? '',
    en: props.training?.description.en ?? '',
  },
  date: props.training?.date ?? (null as string | null),
  links: (props.training?.links ?? []).map((link) => ({ ...link })),
  tenant_id: props.training
    ? props.training.tenant_id
    : props.scope.canTargetEverywhere
      ? null
      : (props.scope.tenants[0]?.id ?? null),
});
const form = useForm(values());

watch(open, (visible) => {
  if (!visible) return;
  Object.assign(form, values());
  form.defaults();
  form.clearErrors();
  locale.value = 'lt';
});

const linkError = (index: number): string | undefined => {
  const errors = form.errors as Record<string, string | undefined>;
  return errors[`links.${index}.label`] ?? errors[`links.${index}.url`];
};

function submit(): void {
  const options = {
    preserveScroll: true,
    onSuccess: () => {
      form.defaults();
      open.value = false;
    },
  };
  form.transform((data) => ({
    ...data,
    links: data.links.filter((link) => link.label.trim() || link.url.trim()),
  }));
  if (props.training) form.put(route('trainings.update', props.training.id), options);
  else form.post(route('trainings.store'), options);
}
</script>
