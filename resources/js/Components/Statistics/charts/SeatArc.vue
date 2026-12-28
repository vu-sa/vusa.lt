<template>
  <div class="mx-auto w-full max-w-md">
    <svg viewBox="0 0 400 216" class="block w-full" role="img" :aria-label="label">
      <g
        v-for="(seat, index) in placed"
        :key="index"
        v-on="mark(seat.person ?? $t('charts.free_seat'), seat.label)"
      >
        <StateMark
          v-if="!seat.person || placed.length > 45"
          :x="seat.x"
          :y="seat.y"
          :size="seat.size"
          :state="seat.state"
        />
        <foreignObject
          v-else
          :x="seat.x - seat.size / 2"
          :y="seat.y - seat.size / 2"
          :width="seat.size"
          :height="seat.size"
        >
          <span
            class="flex size-full items-center justify-center rounded-full text-2xs leading-none font-semibold"
            style="background: var(--plot-good); color: var(--plot-good-ink)"
            >{{ initials(seat.person) }}</span
          >
        </foreignObject>
      </g>
      <text x="200" y="176" text-anchor="middle" class="fill-foreground text-[40px] font-semibold">
        {{ filled }}
      </text>
      <text x="200" y="200" text-anchor="middle" class="fill-muted-foreground text-[13px]">
        {{ $t('charts.seats_filled_of', { total: String(seats.length) }) }}
      </text>
    </svg>
    <StatisticsTooltip v-bind="tooltip" />
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import StatisticsTooltip from '../StatisticsTooltip.vue';
import StateMark from './StateMark.vue';
import { useMarkTooltip } from './useMarkTooltip';

/** Seats as in a chamber: filled ones first, empty ones hollow at the right. */
const props = defineProps<{
  seats: Array<{ label: string; state: 'good' | 'open'; person?: string }>;
  label: string;
}>();

const { tooltip, mark } = useMarkTooltip();
const initials = (name: string) =>
  name
    .split(' ')
    .map((part) => part[0])
    .join('');
const filled = computed(() => props.seats.filter((seat) => seat.state === 'good').length);

const placed = computed(() => {
  const rows = props.seats.length > 90 ? 6 : props.seats.length > 45 ? 4 : 2;
  const radii = Array.from({ length: rows }, (_, row) => 184 - row * (rows === 2 ? 40 : 96 / rows));
  const around = radii.reduce((total, radius) => total + radius, 0);
  const perRow = radii.map((radius) => Math.floor((props.seats.length * radius) / around));
  perRow[0]! += props.seats.length - perRow.reduce((total, count) => total + count, 0);
  const spots = radii.flatMap((radius, row) =>
    Array.from({ length: perRow[row]! }, (_, index) => ({
      radius,
      angle: Math.PI * (1 - (perRow[row]! > 1 ? index / (perRow[row]! - 1) : 0.5)),
    })),
  );
  const size = Math.min(26, (96 / rows) * 0.78, ((Math.PI * 186) / perRow[0]!) * 0.82);
  const ordered = [...props.seats].sort(
    (a, b) => Number(a.state === 'open') - Number(b.state === 'open'),
  );

  return spots
    .sort((a, b) => b.angle - a.angle || a.radius - b.radius)
    .map((spot, index) => ({
      ...ordered[index]!,
      size,
      x: 200 + spot.radius * Math.cos(spot.angle),
      y: 202 - spot.radius * Math.sin(spot.angle),
    }));
});
</script>
