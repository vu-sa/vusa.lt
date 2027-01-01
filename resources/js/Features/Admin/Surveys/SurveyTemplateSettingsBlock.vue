<template>
  <section class="space-y-4 border-y border-border py-5" data-testid="template-settings-block">
    <h3 class="text-xs u-caps text-muted-foreground">
      {{ $t('settings.title') }}
    </h3>

    <FormFieldWrapper
      id="template-settings-description"
      :label="$t('forms.fields.description')"
      :error="errors[`description.${locale}`] ?? errors.description"
    >
      <Textarea
        id="template-settings-description"
        :model-value="settings.description[locale]"
        @update:model-value="settings.description[locale] = String($event)"
        rows="3"
        :disabled
        data-testid="template-settings-description"
      />
      <OtherLocaleText :value="settings.description" :locale />
    </FormFieldWrapper>

    <FormFieldWrapper
      id="template-settings-welcome"
      :label="$t('surveys.fields.welcome_text')"
      :hint="$t('surveys.helpers.welcome_text')"
      :error="errors[`welcome_text.${locale}`] ?? errors.welcome_text"
    >
      <Textarea
        id="template-settings-welcome"
        :model-value="settings.welcome_text[locale]"
        @update:model-value="settings.welcome_text[locale] = String($event)"
        rows="3"
        :disabled
        data-testid="template-settings-welcome"
      />
      <OtherLocaleText :value="settings.welcome_text" :locale />
    </FormFieldWrapper>

    <FormCheckboxRow
      v-model="settings.is_anonymous"
      :label="$t('surveys.fields.is_anonymous')"
      :hint="$t('surveys.helpers.anonymous')"
      :disabled
      class="border-t border-border px-0 pt-3"
      data-testid="template-settings-anonymous"
    />
  </section>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import { FormCheckboxRow } from '@/Components/Patterns';
import { Textarea } from '@/Components/ui/textarea';

import OtherLocaleText from './OtherLocaleText.vue';
import type { SurveyLocale, SurveyTreeSettings } from './types';

const settings = defineModel<SurveyTreeSettings>({ required: true });

withDefaults(
  defineProps<{
    locale: SurveyLocale;
    errors?: Record<string, string>;
    disabled?: boolean;
  }>(),
  {
    errors: () => ({}),
  },
);
</script>
