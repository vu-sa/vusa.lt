<template>
  <Popover>
    <PopoverTrigger as-child>
      <!-- The invisible ::after gives the small icon a 44px touch area without moving the text around it. -->
      <button
        type="button"
        :aria-label="$t('Plačiau')"
        :class="[
          'relative inline-flex shrink-0 items-center justify-center rounded-md align-middle after:absolute',
          'text-muted-foreground transition-colors hover:text-foreground data-[state=open]:text-foreground',
          'focus-visible:outline-2 focus-visible:outline-ring',
          compact ? 'size-4 after:-inset-3.5' : 'size-6 after:-inset-2.5',
        ]"
        data-slot="info-popover"
      >
        <IFluentInfo24Regular :class="compact ? 'size-3.5' : 'size-4'" aria-hidden="true" />
      </button>
    </PopoverTrigger>
    <PopoverContent
      align="start"
      :collision-padding="12"
      class="w-80 max-w-[calc(100vw-1.5rem)] text-sm"
    >
      <slot />
    </PopoverContent>
  </Popover>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';

import { Popover, PopoverContent, PopoverTrigger } from '@/Components/ui/popover';

defineProps<{
  /** Shrink the icon so it sits inline next to small body text. */
  compact?: boolean;
}>();
</script>
