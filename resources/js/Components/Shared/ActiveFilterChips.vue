<template>
  <div class="flex flex-wrap items-center gap-2" data-slot="active-filter-chips">
    <template v-if="chips.length > 0">
      <span
        v-if="label"
        :class="[
          'mr-1 shrink-0 text-xs text-muted-foreground',
          voice === 'brand' ? 'font-bold tracking-wider uppercase' : 'font-semibold',
        ]"
        >{{ label }}:</span
      >
      <span
        v-for="chip in chips"
        :key="chip.id"
        class="inline-flex h-8 shrink-0 items-center gap-1 rounded-md border u-control-ground pl-2.5 text-xs font-medium text-foreground [--button-outline-fill:var(--control-fill)] pointer-coarse:min-h-11"
      >
        <template v-if="chip.value !== undefined">
          <slot name="icon" :chip />
          <span class="sr-only">{{ chip.facetLabel }}: </span>{{ chip.value }}
        </template>
        <template v-else>{{ chip.label }}</template>
        <button
          type="button"
          class="flex size-8 items-center justify-center text-muted-foreground hover:text-brand pointer-coarse:size-11 [&_svg]:size-3.5"
          :aria-label="$t('Šalinti filtrą :name', { name: chip.label })"
          @click="emit('remove', chip.id)"
        >
          <slot name="remove-icon" />
        </button>
      </span>
      <button
        type="button"
        :class="[
          'inline-flex h-8 shrink-0 items-center gap-1.5 px-1 text-xs pointer-coarse:min-h-11 [&_svg]:size-3.5',
          voice === 'brand'
            ? 'font-bold tracking-wider text-muted-foreground uppercase hover:text-brand'
            : 'font-semibold text-brand hover:text-foreground',
        ]"
        data-slot="active-filter-chips-clear"
        @click="emit('clear')"
      >
        <slot name="remove-icon" />
        {{ $t('Išvalyti visus') }}
      </button>
    </template>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';

/** What a list is narrowed by, one removable chip each. */
withDefaults(
  defineProps<{
    chips: { id: string; label: string; facetLabel?: string; value?: string }[];
    /** Said before the chips, e.g. „Aktyvūs filtrai“. */
    label?: string;
    voice?: 'brand' | 'sentence';
  }>(),
  {
    label: undefined,
    voice: 'brand',
  },
);

const emit = defineEmits<{
  remove: [id: string];
  clear: [];
}>();
</script>
