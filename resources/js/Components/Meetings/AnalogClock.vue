<template>
  <svg
    viewBox="0 0 24 24"
    class="size-6 shrink-0"
    fill="none"
    stroke-linecap="round"
    aria-hidden="true"
  >
    <circle
      v-if="span?.fullCircle"
      cx="12"
      cy="12"
      r="10.5"
      :class="span.fillClass"
      :data-span="span.mode"
    />
    <path v-else-if="span" :d="span.path" :class="span.fillClass" :data-span="span.mode" />
    <circle cx="12" cy="12" r="11" class="stroke-muted-foreground/60" />
    <path
      v-for="angle in [0, 90, 180, 270]"
      :key="angle"
      d="M12 2.5v1.5"
      :transform="`rotate(${angle} 12 12)`"
      class="stroke-muted-foreground"
    />
    <path
      d="M12 12V7"
      stroke-width="2"
      :transform="`rotate(${hands.hour} 12 12)`"
      class="stroke-foreground"
      data-hand="hour"
    />
    <path
      d="M12 12V4.5"
      stroke-width="1.25"
      :transform="`rotate(${hands.minute} 12 12)`"
      class="stroke-brand"
      data-hand="minute"
    />
  </svg>
</template>

<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
  /** "HH:MM" in Vilnius time. */
  time: string;
  /** Optional "HH:MM" end time; draws a shaded sweep (< 1h on minutes, ≥ 1h on hours). */
  endTime?: string | null;
}>();

const RADIUS = 10.5;

const parseTime = (value: string): { hour: number; minute: number } | null => {
  const parts = value.split(/\D/).filter(Boolean).map(Number);
  const [hour, minute = 0] = parts;
  if (hour === undefined || Number.isNaN(hour) || Number.isNaN(minute)) {
    return null;
  }

  return { hour, minute };
};

const toPoint = (degrees: number) => {
  const radians = ((degrees - 90) * Math.PI) / 180;

  return {
    x: Number((12 + RADIUS * Math.cos(radians)).toFixed(2)),
    y: Number((12 + RADIUS * Math.sin(radians)).toFixed(2)),
  };
};

const sectorPath = (startDeg: number, sweepDeg: number): string => {
  const start = toPoint(startDeg);
  const end = toPoint(startDeg + sweepDeg);
  const largeArc = sweepDeg > 180 ? 1 : 0;

  return `M 12 12 L ${start.x} ${start.y} A ${RADIUS} ${RADIUS} 0 ${largeArc} 1 ${end.x} ${end.y} Z`;
};

const startParsed = computed(() => parseTime(props.time) ?? { hour: 0, minute: 0 });

const hands = computed(() => ({
  hour: (startParsed.value.hour % 12) * 30 + startParsed.value.minute / 2,
  minute: startParsed.value.minute * 6,
}));

const span = computed(() => {
  if (!props.endTime) {
    return null;
  }

  const end = parseTime(props.endTime);
  if (!end) {
    return null;
  }

  const diffMinutes =
    end.hour * 60 + end.minute - (startParsed.value.hour * 60 + startParsed.value.minute);
  if (diffMinutes <= 0) {
    return null;
  }

  // Below an hour the minute hand carries the motion; an hour or longer moves the hour hand.
  const isMinutes = diffMinutes < 60;
  const startDeg = isMinutes ? hands.value.minute : hands.value.hour;
  const sweepDeg = isMinutes ? diffMinutes * 6 : Math.min(diffMinutes * 0.5, 360);
  const fillClass = isMinutes ? 'fill-brand/20' : 'fill-foreground/15';

  return {
    mode: isMinutes ? 'minutes' : 'hours',
    fillClass,
    fullCircle: sweepDeg >= 360,
    path: sweepDeg >= 360 ? '' : sectorPath(startDeg, sweepDeg),
  };
});
</script>
