<template>
  <div
    v-if="selectable"
    :class="[
      'relative flex min-h-11 w-full items-center transition-colors',
      checked ? 'bg-foreground/[0.07]' : 'hover:bg-foreground/[0.05]',
      selected && '@3xl/split:bg-foreground/[0.07]',
    ]"
  >
    <button
      type="button"
      :data-hit-id="hit.id"
      :role="multiple ? 'checkbox' : 'radio'"
      :aria-checked="checked ?? false"
      :aria-label="hit.title"
      :aria-disabled="disabled || undefined"
      :class="[
        'flex min-w-0 flex-1 items-center gap-3 self-stretch py-2.5 pr-14 pl-3 text-left @3xl/split:pr-3 focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-inset',
        disabled && 'text-muted-foreground',
      ]"
      @click="onRowClick"
      @keydown.enter.stop
    >
      <span
        aria-hidden="true"
        :class="[
          'flex size-4.5 shrink-0 items-center justify-center border transition-colors',
          checked ? 'border-brand-fill' : 'border-input bg-field',
          checked && multiple && 'bg-brand-fill text-brand-foreground',
        ]"
      >
        <Check v-if="checked && multiple" class="size-3.5" />
        <span v-else-if="checked" class="size-2.5 bg-brand-fill" />
      </span>
      <SearchHitRow :hit :selected trailing="none" />
    </button>
    <Button
      type="button"
      variant="ghost"
      size="icon-touch"
      class="absolute inset-y-0 right-0 my-auto @3xl/split:hidden"
      :data-preview-hit="hit.id"
      :aria-label="$t('files.ui.preview_name', { name: hit.title })"
      @click="$emit('preview')"
    >
      <ChevronRight aria-hidden="true" />
    </Button>
  </div>

  <!-- Navigation mode -->
  <button
    v-else
    :data-hit-id="hit.id"
    type="button"
    :class="[
      'group flex min-h-11 w-full items-center gap-3 px-3 py-2.5 text-left transition-colors focus-visible:ring-2 focus-visible:ring-ring',
      selected ? 'bg-foreground/[0.07]' : 'hover:bg-foreground/[0.05]',
    ]"
    @click="$emit('select')"
  >
    <SearchHitRow :hit :selected />
  </button>
</template>

<script setup lang="ts">
import { Check, ChevronRight } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';

import type { NormalizedSearchHit } from '@/Components/Search/adminSearchCollections';
import { Button } from '@/Components/ui/button';

import SearchHitRow from './SearchHitRow.vue';

const props = defineProps<{
  hit: NormalizedSearchHit;
  selected?: boolean;
  /** Enables the checkbox/radio selection affordance. */
  selectable?: boolean;
  /** Multi-select marks with a check; single-select with a filled square. */
  multiple?: boolean;
  /** Whether this hit is currently part of the selection. */
  checked?: boolean;
  /** Greys out and blocks toggling (e.g. a resource with no availability). */
  disabled?: boolean;
}>();

const emit = defineEmits<{
  select: [];
  toggle: [];
  preview: [];
}>();

function onRowClick(event: MouseEvent): void {
  (event.currentTarget as HTMLButtonElement).focus({ preventScroll: true });
  emit('select');
  if (!props.disabled) {
    emit('toggle');
  }
}
</script>
