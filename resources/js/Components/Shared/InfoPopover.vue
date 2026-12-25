<template>
  <TooltipProvider>
    <Tooltip :delay-duration="500">
      <TooltipTrigger as-child>
        <Button v-if="!compact" variant="ghost" size="icon-xs" :aria-label="$t('Plačiau')">
          <IFluentInfo24Regular />
        </Button>
        <button
          v-else
          type="button"
          :aria-label="$t('Plačiau')"
          :class="[
            'inline-flex size-4 shrink-0 items-center justify-center rounded-full',
            'text-muted-foreground transition-colors hover:text-foreground',
            'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
          ]"
        >
          <IFluentInfo24Regular class="size-3" />
        </button>
      </TooltipTrigger>
      <TooltipContent class="max-w-[600px]">
        <slot />
      </TooltipContent>
    </Tooltip>
  </TooltipProvider>
</template>

<script setup lang="tsx">
import { trans as $t } from 'laravel-vue-i18n';

import { Button } from '@/Components/ui/button';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/Components/ui/tooltip';

defineProps<{
  color?: string;
  /** Shrink the trigger so it sits inline next to small body text. */
  compact?: boolean;
}>();
</script>
