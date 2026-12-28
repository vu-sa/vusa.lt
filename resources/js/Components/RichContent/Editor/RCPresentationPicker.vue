<template>
  <div class="flex flex-col gap-3">
    <Field v-if="showPresentation">
      <FieldLabel>{{ $t('rich-content.section_presentation') }}</FieldLabel>
      <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
        <button
          v-for="option in presentationOptions"
          :key="option.value"
          type="button"
          :disabled="isDisabled"
          class="rounded-lg border-2 p-2.5 text-left transition-colors disabled:cursor-not-allowed disabled:opacity-50"
          :class="
            (modelValue ?? 'auto') === option.value
              ? 'border-brand bg-brand/5'
              : 'border-border hover:border-foreground/30'
          "
          @click="$emit('update:modelValue', option.value)"
        >
          <span class="block text-sm font-medium">{{ option.label }}</span>
          <span class="mt-0.5 block text-xs text-muted-foreground">{{ option.help }}</span>
        </button>
      </div>
    </Field>

    <Field v-if="!showPresentation || modelValue === 'plain'">
      <FieldLabel>{{ $t('rich-content.plain_padding') }}</FieldLabel>
      <div class="grid grid-cols-3 gap-2">
        <button
          v-for="option in paddingOptions"
          :key="option.value"
          type="button"
          :disabled="isDisabled"
          class="rounded-lg border px-2 py-1.5 text-center text-xs transition-colors disabled:cursor-not-allowed disabled:opacity-50"
          :class="
            (plainPadding ?? defaultPlainPadding ?? 'default') === option.value
              ? 'border-brand bg-brand/5 font-medium'
              : 'border-border hover:border-foreground/30'
          "
          @click="$emit('update:plainPadding', option.value)"
        >
          {{ option.label }}
        </button>
      </div>
    </Field>

    <p v-if="isDisabled" class="text-xs leading-5 text-muted-foreground">
      {{ $t('rich-content.section_padding_inherited') }}
    </p>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
/**
 * The one author-facing chrome control left after the band/flow presentation model
 * (see bandLayout.ts): `auto` alternates this block's ground with its neighbours,
 * `plain` opts out of the ground and reveals its own padding control. Reused by every
 * band-capable editor (RCSectionOptionsFields, HeroForm, SpotifyEmbedEditor). Card options
 * hide the ground choices and reuse only the same vertical-spacing scale.
 */
import { computed, inject } from 'vue';

import { Field, FieldLabel } from '@/Components/ui/field';

import type { BlockPresentation } from '../bandLayout';
import type { PlainPadding } from '../sectionClasses';
import { SECTION_PRESENTATION_DISABLED } from './sectionPresentation';

const props = withDefaults(
  defineProps<{
    modelValue?: BlockPresentation;
    plainPadding?: PlainPadding;
    defaultPlainPadding?: PlainPadding;
    disabled?: boolean;
    presentation?: boolean;
  }>(),
  {
    modelValue: undefined,
    plainPadding: undefined,
    presentation: true,
  },
);

defineEmits<{
  (e: 'update:modelValue', value: BlockPresentation): void;
  (e: 'update:plainPadding', value: PlainPadding): void;
}>();

const inheritedDisabled = inject(SECTION_PRESENTATION_DISABLED, undefined);
const isDisabled = computed(() => props.disabled || inheritedDisabled?.value || false);
const showPresentation = computed(() => props.presentation ?? true);

const presentationOptions: { value: BlockPresentation; label: string; help: string }[] = [
  {
    value: 'auto',
    label: $t('rich-content.presentation_auto'),
    help: $t('rich-content.presentation_auto_help'),
  },
  {
    value: 'plain',
    label: $t('rich-content.presentation_plain'),
    help: $t('rich-content.presentation_plain_help'),
  },
];

const paddingOptions: { value: PlainPadding; label: string }[] = [
  { value: 'none', label: $t('rich-content.plain_padding_none') },
  { value: 'compact', label: $t('rich-content.plain_padding_compact') },
  { value: 'default', label: $t('rich-content.plain_padding_default') },
];
</script>
