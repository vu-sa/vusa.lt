<template>
  <Collapsible
    v-model:open="open"
    as="section"
    :class="PANEL_CLASS"
    aria-labelledby="learning-setup-title"
    data-slot="learning-setup"
  >
    <h2 id="learning-setup-title">
      <CollapsibleTrigger
        class="flex min-h-14 w-full items-center gap-3 px-4 py-3 text-left transition-colors hover:bg-foreground/[0.05] focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring"
      >
        <component
          :is="finished ? CheckCheck : MonitorSmartphone"
          class="size-5 shrink-0 text-muted-foreground"
          aria-hidden="true"
        />
        <span class="min-w-0 text-base font-semibold text-foreground">{{
          $t('learning.path.setup')
        }}</span>
        <span class="ml-auto text-sm text-muted-foreground tabular-nums"
          >{{ done }}/{{ steps.length }}</span
        >
        <ChevronDown
          :class="[
            'size-4 shrink-0 text-muted-foreground transition-transform',
            open && 'rotate-180',
          ]"
          aria-hidden="true"
        />
      </CollapsibleTrigger>
    </h2>
    <CollapsibleContent>
      <ul class="divide-y divide-border/60 border-t border-border/60">
        <LearningStepRow v-for="step in steps" :key="step.id" :step compact />
      </ul>
    </CollapsibleContent>
  </Collapsible>
</template>

<script setup lang="ts">
import { CheckCheck, ChevronDown, MonitorSmartphone } from '@lucide/vue';
import { computed, ref } from 'vue';

import { PANEL_CLASS } from '@/Components/Patterns/panel';
import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/Components/ui/collapsible';
import type { LearningStepData } from '@/Types/learning';

import LearningStepRow from './LearningStepRow.vue';

const props = defineProps<{ steps: LearningStepData[] }>();
const done = computed(
  () => props.steps.filter((step) => step.state === 'done' || step.state === 'skipped').length,
);
const finished = computed(() => done.value === props.steps.length);
// Read once: ticking the last step must not fold the list under the pointer.
const open = ref(!finished.value);
</script>
