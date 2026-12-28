<template>
  <!-- A glance on hover: who hung it and what they wrote. Clicking the ornament opens it in full. -->
  <div
    :aria-label="name"
    data-slot="ornament-card"
    :style="{ left: `${x}px`, top: `${y}px` }"
    :class="[
      'pointer-events-none absolute z-10 w-64 -translate-x-1/2',
      below ? 'pt-3' : '-translate-y-full pb-3',
    ]"
  >
    <div
      :class="[
        'relative border border-(--card-frame) bg-popover text-popover-foreground',
        border === 'gilded' ? 'border-3 border-double' : undefined,
        openable ? 'pointer-events-auto' : undefined,
      ]"
      :style="{ '--card-frame': CARD_FRAME[border] }"
      :data-border="border"
    >
      <CardBand :border class="block w-full" />
      <div class="relative border-t border-(--card-frame)/50 px-3.5 pt-2.5 pb-3">
        <span
          class="absolute top-2 right-2.5 inline-flex items-center gap-1 text-xs text-muted-foreground"
          data-slot="ornament-hearts"
        >
          <Heart
            :class="['size-3.5', hearted ? 'fill-brand text-brand' : undefined]"
            aria-hidden="true"
          />
          <span class="tabular-nums">{{ hearts }}</span>
        </span>
        <p class="pr-12 text-sm font-semibold">
          {{ name }}
        </p>
        <p class="text-xs text-muted-foreground">
          <template v-if="tenant"> {{ tenant }} · </template
          >{{ formatNearDate(hungAt, { granularity: 'day' }) }}
        </p>
        <p v-if="greeting" class="mt-2 text-sm leading-snug">„{{ greeting }}“</p>
        <p v-if="hiddenNote" class="mt-2 text-xs text-muted-foreground">
          {{ hiddenNote }}
        </p>
      </div>
      <!-- Touch screens pin the card on a tap; the full dialog is one more, deliberate tap away. -->
      <button
        v-if="openable"
        type="button"
        :class="[
          'flex h-11 w-full items-center justify-center gap-1.5 border-t border-(--card-frame)/50 text-sm font-bold text-foreground',
          'focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring',
        ]"
        data-slot="ornament-card-open"
        @click.stop="emit('open')"
      >
        {{ $t('common.open') }}
        <ArrowUpRight class="size-4" aria-hidden="true" />
      </button>

      <!-- Little knots tie the frame's corners. -->
      <span
        v-for="corner in corners"
        :key="corner"
        aria-hidden="true"
        :class="['absolute size-1.5 rotate-45 bg-(--card-frame)', corner]"
      />
    </div>
    <!-- A diamond pointing toward the ornament (below by default, above when flipped). -->
    <span
      aria-hidden="true"
      :class="[
        'absolute left-1/2 size-3 -translate-x-1/2 rotate-45 bg-popover',
        below
          ? 'top-1.5 border-t border-l border-(--card-frame)'
          : 'bottom-1.5 border-r border-b border-(--card-frame)',
      ]"
      :style="{ '--card-frame': CARD_FRAME[border], marginLeft: `${arrowOffset}px` }"
    />
  </div>
</template>

<script setup lang="ts">
import { ArrowUpRight, Heart } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';

import { useDateFormatter } from '@/Composables/useDateFormatter';

import CardBand from './CardBand.vue';
import { CARD_FRAME, type CardBorder } from './premium';

const { formatNearDate } = useDateFormatter();

withDefaults(
  defineProps<{
    name: string;
    tenant: string;
    hungAt: string;
    greeting?: string;
    /** Position of the ornament within the positioned parent, in pixels; the card sits above or below it. */
    x: number;
    y: number;
    /** Flip below the ornament when it hangs near the top edge of the stage. */
    below?: boolean;
    /** Horizontal shift of the pointer diamond when the card is clamped inside stage bounds. */
    arrowOffset?: number;
    hearts?: number;
    hearted?: boolean;
    hiddenNote?: string;
    border?: CardBorder;
    /** Pinned by a tap on a touch screen: the card takes taps and offers the full dialog. */
    openable?: boolean;
  }>(),
  {
    greeting: undefined,
    below: false,
    arrowOffset: 0,
    hearts: 0,
    hearted: false,
    hiddenNote: undefined,
    border: 'straw',
    openable: false,
  },
);

const emit = defineEmits<{ open: [] }>();

const corners = [
  '-left-[3.5px] -top-[3.5px]',
  '-right-[3.5px] -top-[3.5px]',
  '-bottom-[3.5px] -left-[3.5px]',
  '-bottom-[3.5px] -right-[3.5px]',
];
</script>
