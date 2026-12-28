<template>
  <Popover>
    <PopoverTrigger as-child>
      <button
        type="button"
        class="relative inline-flex size-6 shrink-0 items-center justify-center rounded-md text-muted-foreground after:absolute after:-inset-2.5 hover:text-foreground focus-visible:outline-2 focus-visible:outline-ring data-[state=open]:text-foreground"
        :aria-label="$t('charts.about', { title })"
        data-slot="info-hint"
        data-export="hide"
      >
        <Info class="size-4" aria-hidden="true" />
      </button>
    </PopoverTrigger>
    <PopoverContent
      align="start"
      :collision-padding="12"
      class="w-80 max-w-[calc(100vw-2rem)] space-y-2 text-sm"
    >
      <slot>
        <p>{{ text }}</p>
      </slot>
    </PopoverContent>
  </Popover>
</template>

<script setup lang="ts">
import { Info } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';

import { Popover, PopoverContent, PopoverTrigger } from '@/Components/ui/popover';

/** Where a visual's explanation goes, so the visual itself carries no sentences. */
defineProps<{
  /** What it explains, for assistive tech. */
  title: string;
  text?: string;
}>();
</script>
