<template>
  <div class="shrink-0" data-slot="action-window-header">
    <!-- Equal side columns keep the title centred whether or not there is a way back. -->
    <header class="grid grid-cols-[1fr_minmax(0,auto)_1fr] items-center gap-2 px-3 py-2">
      <button
        v-if="canGoBack"
        type="button"
        :class="[BUTTON_CLASS, 'justify-self-start']"
        :aria-label="$t('action_window.common.back')"
        @click="emit('back')"
      >
        <ChevronLeft class="size-4" />
      </button>
      <span v-else aria-hidden="true" />

      <div class="flex min-w-0 items-center justify-center gap-3">
        <EntityTypeMark
          v-if="identity"
          :type="identity.entity"
          :label="$t(identity.label)"
          class="min-w-0 text-xs font-(--label-weight) uppercase tracking-wider text-foreground [&>span:last-child]:truncate"
        />
        <h2 v-else class="min-w-0 truncate text-sm font-semibold text-foreground">
          {{ $t('action_window.personas.title') }}
        </h2>
        <p v-if="progress" class="shrink-0 text-xs tabular-nums text-muted-foreground">
          <span class="sr-only">{{ $t('action_window.common.step') }}</span> {{ progress.step }} / {{ progress.total }}
        </p>
        <p v-else-if="review" class="shrink-0 text-xs text-muted-foreground">
          {{ $t('action_window.common.review') }}
        </p>
      </div>

      <button
        type="button"
        :class="[BUTTON_CLASS, 'justify-self-end']"
        :aria-label="$t('action_window.common.close')"
        @click="emit('close')"
      >
        <X class="size-4" />
      </button>
    </header>

    <div
      v-if="progress"
      data-slot="action-window-progress"
      class="flex gap-1 px-4 sm:px-5"
      aria-hidden="true"
    >
      <span v-for="step in progress.total" :key="step" class="flex h-0.5 flex-1 gap-0.5">
        <span
          v-for="part in step === progress.step ? progress.parts ?? 1 : 1"
          :key="part"
          :class="['flex-1 transition-colors', partClass(step, part)]"
        />
      </span>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ChevronLeft, X } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';

import EntityTypeMark from '@/Components/Patterns/EntityTypeMark.vue';

import type { FlowIdentity, FlowProgress } from './screenRegistry';

const props = defineProps<{
  /** The job this screen belongs to; without one the window's own title is shown. */
  identity?: FlowIdentity | null;
  progress?: FlowProgress | null;
  /** Marks a review reached outside the counted steps. */
  review?: boolean;
  canGoBack?: boolean;
}>();

const emit = defineEmits<{ back: []; close: [] }>();

const partClass = (step: number, part: number): string => {
  const { step: current = 0, parts = 1 } = props.progress ?? {};

  if (step > current) {
    return 'bg-border';
  }

  return step === current && part === parts ? 'bg-brand-fill' : 'bg-foreground/40';
};

const BUTTON_CLASS = [
  'u-touch flex size-9 items-center justify-center rounded-md text-muted-foreground transition-colors',
  'hover:bg-foreground/[0.07] hover:text-foreground focus-visible:outline-2 focus-visible:outline-ring',
].join(' ');
</script>
