<template>
  <div
    :class="[
      'flex shrink-0 flex-col gap-1.5 text-center',
      hasNavigation || clockStart ? 'w-20 pointer-coarse:w-[5.875rem] sm:w-28 sm:pointer-coarse:w-28' : 'w-16',
    ]"
    data-slot="agenda-item-plate"
  >
    <div :class="['relative grid h-16 overflow-hidden rounded-lg border border-border bg-card', clockStart && 'grid-cols-2']">
      <Popover v-if="hasNavigation" v-model:open="popoverOpen">
        <PopoverTrigger as-child>
          <button
            type="button"
            :class="[
              'flex h-full w-full items-center justify-center gap-0.5 tabular-nums transition-colors',
              'hover:bg-foreground/[0.07] focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring',
            ]"
            :aria-label="`${$t('Punktas')} ${position} / ${total}`"
            data-testid="agenda-item-position"
          >
            <span class="text-xl font-semibold leading-none text-foreground sm:text-2xl">{{ position }}</span>
            <span class="text-xs font-medium text-muted-foreground">/ {{ total }}</span>
          </button>
        </PopoverTrigger>
        <PopoverContent align="start" class="w-80 p-0">
          <ol class="max-h-80 divide-y divide-border overflow-y-auto">
            <li v-for="(item, index) in siblings" :key="item.id">
              <button
                type="button"
                :class="[
                  'flex w-full items-start gap-3 px-3 py-2.5 text-left text-sm transition-colors hover:bg-accent pointer-coarse:min-h-11',
                  item.id === currentId ? 'bg-accent font-semibold' : undefined,
                ]"
                @click="goTo(item.id)"
              >
                <span class="w-5 shrink-0 text-right tabular-nums text-muted-foreground">{{ index + 1 }}</span>
                <span class="min-w-0 flex-1 truncate">{{ item.title }}</span>
                <CircleDashed v-if="item.missing" class="size-4 shrink-0 text-status-attention" :aria-label="missingFieldsLabel(item.missing)" />
              </button>
            </li>
          </ol>
        </PopoverContent>
      </Popover>
      <span
        v-else
        class="flex items-center justify-center text-2xl font-semibold leading-none text-foreground tabular-nums"
        :aria-label="`${$t('Punktas')} ${position}`"
        data-testid="agenda-item-position"
      >
        {{ position }}
      </span>

      <span v-if="clockStart" class="absolute top-1/2 left-1/2 h-7 w-px -translate-1/2 bg-border" aria-hidden="true" />

      <span
        v-if="clockStart"
        class="flex flex-col items-center justify-center"
        :title="timeRange ?? undefined"
        data-slot="agenda-item-plate-time"
      >
        <AnalogClock :time="clockStart" :end-time="clockEnd" />
        <span class="mt-1 text-xs leading-4 font-semibold text-foreground tabular-nums">
          {{ clockLabel }}<span v-if="start && end" class="sr-only">–{{ end }}</span>
        </span>
      </span>
    </div>

    <!-- Both places stay, so ‹ and › never swap at either end of the agenda. -->
    <TooltipProvider v-if="hasNavigation" :delay-duration="150">
      <div role="group" class="grid grid-cols-2 gap-1.5" :aria-label="$t('meetings.item.other_items')">
        <template v-for="step in steps" :key="step.key">
          <Tooltip v-if="step.href">
            <TooltipTrigger as-child>
              <Link :href="step.href" :class="STEP_CLASS" :data-step="step.key">
                <component :is="step.icon" class="size-4 shrink-0" aria-hidden="true" />
                <span class="sr-only">{{ step.description }}</span>
              </Link>
            </TooltipTrigger>
            <TooltipContent side="bottom">
              {{ step.description }}
            </TooltipContent>
          </Tooltip>
          <span v-else aria-hidden="true" />
        </template>
      </div>
    </TooltipProvider>
  </div>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { ChevronLeft, ChevronRight, CircleDashed } from '@lucide/vue';

import AnalogClock from '@/Components/Meetings/AnalogClock.vue';
import { missingFieldsLabel, type AgendaItemMissingAction } from '@/Components/Meetings/meetingCompletion';
import { Popover, PopoverContent, PopoverTrigger } from '@/Components/ui/popover';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/Components/ui/tooltip';

export interface AgendaItemPlateSibling {
  id: string;
  title: string;
  order: number;
  missing?: AgendaItemMissingAction | null;
}

const props = defineProps<{
  position: number;
  siblings: AgendaItemPlateSibling[];
  currentId: string;
  startTime?: string | null;
  endTime?: string | null;
}>();

const STEP_CLASS = [
  'flex h-8 items-center justify-center rounded-md border border-border text-muted-foreground transition-colors pointer-coarse:h-11',
  'hover:bg-foreground/[0.07] hover:text-foreground',
  'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring',
];

const popoverOpen = ref(false);

const total = computed(() => props.siblings.length);
const hasNavigation = computed(() => total.value > 1);
const currentIndex = computed(() => props.siblings.findIndex(item => item.id === props.currentId));

const normalizeTime = (value?: string | null): string | null => (value ? String(value).slice(0, 5) : null);

const start = computed(() => normalizeTime(props.startTime));
const end = computed(() => normalizeTime(props.endTime));
const clockStart = computed(() => start.value ?? end.value);
const clockEnd = computed(() => (start.value && end.value ? end.value : null));
const clockLabel = computed(() => start.value ?? (end.value ? `–${end.value}` : null));
const timeRange = computed(() => (start.value && end.value ? `${start.value}–${end.value}` : clockLabel.value));

const itemHref = (id: string) => route('agendaItems.show', { agendaItem: id });

const goTo = (id: string) => {
  popoverOpen.value = false;
  router.visit(itemHref(id));
};

const describe = (name: string, item: AgendaItemPlateSibling | undefined, index: number) => (item
  ? `${name}: ${index + 1}. ${item.title}`
  : name);

const steps = computed(() => {
  const index = currentIndex.value;
  const previous = index > 0 ? props.siblings[index - 1] : undefined;
  const next = index >= 0 && index < total.value - 1 ? props.siblings[index + 1] : undefined;

  return [
    {
      key: 'previous',
      icon: ChevronLeft,
      href: previous ? itemHref(previous.id) : null,
      description: describe($t('meetings.item.previous_item'), previous, index - 1),
    },
    {
      key: 'next',
      icon: ChevronRight,
      href: next ? itemHref(next.id) : null,
      description: describe($t('meetings.item.next_item'), next, index + 1),
    },
  ];
});
</script>
