<template>
  <section :aria-labelledby="headingId" :class="cn('u-panel', props.class)" data-slot="form-panel">
    <Collapsible
      v-if="collapsible"
      v-slot="{ open: isOpen }"
      v-model:open="open"
      :unmount-on-hide="false"
    >
      <div class="relative">
        <h2 :class="cn('text-[15px] leading-5 font-medium tracking-normal text-brand', titleClass)">
          <CollapsibleTrigger
            :class="[
              isOpen ? 'rounded-t-lg' : 'rounded-lg',
              'flex min-h-11 w-full items-center gap-2 px-4 py-3 text-left transition-colors hover:bg-secondary/50 focus-visible:ring-2 focus-visible:ring-brand/40 focus-visible:outline-none',
            ]"
            data-slot="form-panel-trigger"
          >
            <component
              :is="icon"
              v-if="icon"
              class="size-4 shrink-0 text-brand"
              aria-hidden="true"
            />
            <span :id="headingId" class="shrink-0">{{ title }}</span>
            <span
              v-if="count !== undefined && count !== null"
              class="shrink-0 text-xs font-normal text-muted-foreground"
            >
              ({{ count }})
            </span>
            <span
              v-if="summary && !isOpen"
              class="min-w-0 truncate text-xs font-normal text-muted-foreground"
              data-slot="form-panel-summary"
            >
              {{ summary }}
            </span>
            <ChevronDown
              :class="[
                'ml-auto size-4 shrink-0 text-muted-foreground transition-transform motion-reduce:transition-none',
                isOpen && 'rotate-180',
              ]"
              aria-hidden="true"
            />
          </CollapsibleTrigger>
        </h2>
        <!-- Beside the trigger, not inside it: a button cannot hold another control. -->
        <div v-if="isOpen && $slots.action" class="absolute inset-y-0 right-11 flex items-center">
          <slot name="action" />
        </div>
      </div>

      <!-- Mounted while closed, so the error summary can still find its fields. -->
      <CollapsibleContent>
        <div class="border-t border-border">
          <div :class="bodyClass">
            <p v-if="description" :class="descriptionClass">
              {{ description }}
            </p>
            <slot />
          </div>
        </div>
      </CollapsibleContent>
    </Collapsible>

    <template v-else>
      <header class="flex items-center gap-2 border-b border-border px-4 py-3">
        <component :is="icon" v-if="icon" class="size-4 shrink-0 text-brand" aria-hidden="true" />
        <h2
          :id="headingId"
          :class="cn('text-[15px] leading-5 font-medium tracking-normal text-brand', titleClass)"
        >
          {{ title }}
        </h2>
        <span
          v-if="count !== undefined && count !== null"
          class="shrink-0 text-xs font-normal text-muted-foreground"
        >
          ({{ count }})
        </span>
        <div v-if="$slots.action" class="ml-auto flex items-center">
          <slot name="action" />
        </div>
      </header>

      <div :class="bodyClass">
        <p v-if="description" :class="descriptionClass">
          {{ description }}
        </p>
        <slot />
      </div>
    </template>
  </section>
</template>

<script setup lang="ts">
import { ChevronDown } from '@lucide/vue';
import { computed, useId, watch, type Component, type HTMLAttributes } from 'vue';

import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/Components/ui/collapsible';
import { cn } from '@/Utils/Shadcn/utils';

/** A titled group of controls in a form's side column or main canvas; not a SectionCard, which is for records. */
const props = withDefaults(
  defineProps<{
    title: string;
    description?: string;
    count?: number | string | null;
    icon?: Component;
    /** No body padding: for rows that draw their own hairlines (toggle rows, a `dl`). */
    flush?: boolean;
    /** Rarely changed settings: closed behind a chevron. `#action` shows only while open. */
    collapsible?: boolean;
    /** What the settings currently are, shown while closed. */
    summary?: string;
    /** A field inside has an error: opens the panel. */
    invalid?: boolean;
    class?: HTMLAttributes['class'];
    titleClass?: string;
  }>(),
  {
    description: undefined,
    count: undefined,
    icon: undefined,
    summary: undefined,
    class: undefined,
    titleClass: undefined,
  },
);

const open = defineModel<boolean>('open', { default: false });

const headingId = `form-panel-${useId()}`;

const bodyClass = computed(() => (props.flush ? 'flex flex-col' : 'flex flex-col gap-5 p-4'));
const descriptionClass = computed(() => [
  'text-sm leading-relaxed text-muted-foreground',
  props.flush && 'border-b border-border px-4 py-3',
]);

watch(
  () => props.invalid,
  (invalid) => {
    if (invalid) {
      open.value = true;
    }
  },
  { immediate: true },
);
</script>
