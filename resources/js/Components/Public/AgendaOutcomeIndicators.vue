<template>
  <div v-if="agendaItems && agendaItems.length > 0" class="flex items-center gap-1.5">
    <TooltipProvider>
      <Tooltip v-for="item in agendaItems" :key="item.id">
        <!-- A span: these stand inside a card that is itself a link. -->
        <TooltipTrigger as="span">
          <span
            class="block size-2.5"
            :class="getStatusMeta(item).dotClass"
            aria-hidden="true"
          />
          <span class="sr-only">{{ item.order }}. {{ item.title }}: {{ getStatusMeta(item).label }}</span>
        </TooltipTrigger>
        <TooltipContent class="max-w-xs">
          <p class="font-medium text-xs mb-1">
            {{ item.order }}. {{ item.title }}
          </p>
          <p class="text-xs text-muted-foreground">
            {{ getStatusMeta(item).label }}
          </p>
        </TooltipContent>
      </Tooltip>
    </TooltipProvider>
  </div>
</template>

<script setup lang="ts">
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/Components/ui/tooltip';
import { getAgendaItemStatusMeta } from '@/Composables/useAgendaItemStyling';

const props = withDefaults(defineProps<{
  agendaItems?: App.Entities.AgendaItem[];
  /** False for VU SA's own bodies — a recorded decision alone means decided. */
  requiresStudentPerspective?: boolean;
}>(), {
  requiresStudentPerspective: true,
});

const getStatusMeta = (item: App.Entities.AgendaItem) => {
  return getAgendaItemStatusMeta(item, props.requiresStudentPerspective);
};
</script>
