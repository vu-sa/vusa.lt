<template>
  <section v-if="name" :aria-label="name" data-testid="form-block">
    <component
      :is="titleTag"
      v-if="element.options?.showTitle"
      class="mb-6 text-xl leading-normal font-bold tracking-tight text-foreground"
    >
      {{ name }}
    </component>

    <p v-if="closed" class="border border-border bg-secondary/40 p-4 text-sm text-muted-foreground">
      {{ closed.closed_message || $t('rich-content.form_closed') }}
    </p>

    <div
      v-else-if="sent"
      ref="sentMessage"
      tabindex="-1"
      role="status"
      class="flex flex-wrap items-center gap-3 border border-status-success-border bg-status-success-surface p-4 text-sm text-status-success outline-none"
    >
      <Check class="size-4 shrink-0" aria-hidden="true" />
      <span>{{ $t('rich-content.form_sent') }}</span>
    </div>

    <template v-else-if="form">
      <!-- v-html: sanitized on write (Form::sanitizedHtmlTranslations) -->
      <div v-if="form.description" class="typography mb-6" v-html="form.description" />
      <!-- In the editor the form shows what will be published, and cannot be sent. -->
      <div :inert="editable || undefined">
        <RegistrationForm :key="form.id" :form :submit-url embedded @sent="onSent" />
      </div>
    </template>
  </section>
  <div
    v-else-if="editable"
    class="border border-dashed border-border p-6 text-center text-sm text-muted-foreground sm:p-8"
    data-testid="form-block-empty"
  >
    {{
      element.options?.formId && resolved?.status === 'unavailable'
        ? $t('rich-content.form_unavailable')
        : $t('rich-content.form_not_chosen')
    }}
  </div>
  <div v-else hidden />
</template>

<script setup lang="ts">
/** An existing `Form` embedded in content; a missing or unpublished one shows nothing to readers. */
import { usePage } from '@inertiajs/vue3';
import { Check } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, nextTick, ref } from 'vue';

import RegistrationForm from '@/Components/Public/Registrations/RegistrationForm.vue';
import { useBlockTitleTag } from '@/Composables/usePageHeading';
import type { FormBlock, FormBlockResolved } from '@/Types/contentParts';

const props = defineProps<{
  element: Omit<FormBlock, 'options'> & { id?: number; options?: FormBlock['options'] | null };
  resolved?: FormBlockResolved | null;
  html?: boolean;
  anchorId?: number | null;
  editable?: boolean;
  blockKey?: string;
  activeInlineField?: string | null;
}>();

const page = usePage();
const titleTag = useBlockTitleTag();

const form = computed(() => (props.resolved?.status === 'open' ? props.resolved.form : null));
const closed = computed(() => (props.resolved?.status === 'closed' ? props.resolved.form : null));
const name = computed(() => (form.value ?? closed.value)?.name);
// Relative, so a form on a faculty subdomain posts to its own origin.
const submitUrl = computed(() =>
  route('registrations.store', { form: form.value?.id ?? '', lang: page.props.app.locale }, false),
);

const sent = ref(false);
const sentMessage = ref<HTMLElement | null>(null);

async function onSent() {
  sent.value = true;
  await nextTick();
  sentMessage.value?.focus();
}
</script>
