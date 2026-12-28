<template>
  <div class="space-y-3">
    <Label v-if="!titled" class="text-sm font-medium text-muted-foreground">
      {{ $t('Fokuso taškas') }}
    </Label>

    <div
      ref="containerRef"
      role="slider"
      tabindex="0"
      :aria-label="$t('Fokuso taškas')"
      :aria-valuenow="Math.round(currentX)"
      :aria-valuetext="displayValue"
      class="relative cursor-crosshair touch-none overflow-hidden rounded-md border border-border bg-muted outline-none focus-visible:ring-2 focus-visible:ring-brand/40"
      @pointerdown="startDrag"
      @pointermove="drag"
      @pointerup="isDragging = false"
      @pointercancel="isDragging = false"
      @keydown="nudge"
    >
      <img :src="imageUrl" alt="" class="block h-auto w-full select-none" draggable="false" />

      <!-- Simple circle indicator -->
      <div
        class="pointer-events-none absolute size-5 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-white/90 bg-brand-fill/90 shadow-lg ring-2 ring-black/20"
        :style="{
          left: `${currentX}%`,
          top: `${currentY}%`,
        }"
      />
    </div>

    <div class="flex items-center justify-between gap-4">
      <p class="text-xs text-muted-foreground">
        {{ $t('Spustelėk arba vilk paveikslėlį, kad nustatytum fokuso tašką.') }}
        <span class="whitespace-nowrap text-foreground tabular-nums">{{ displayValue }}</span>
      </p>
      <Button
        type="button"
        variant="outline"
        size="sm"
        voice="sentence"
        class="shrink-0"
        @click="resetToDefault"
      >
        {{ $t('Atstatyti') }}
      </Button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue';

import { Button } from '@/Components/ui/button';
import { Label } from '@/Components/ui/label';

const props = defineProps<{
  imageUrl: string;
  modelValue?: string | null;
  /** The surrounding dialog already names it. */
  titled?: boolean;
}>();

const emit = defineEmits<(e: 'update:modelValue', value: string) => void>();

const DEFAULT_VALUE = '50% 30%';

const containerRef = ref<HTMLDivElement | null>(null);
const isDragging = ref(false);

function parseValue(value?: string | null): { x: number; y: number } {
  if (!value) {
    return { x: 50, y: 30 };
  }

  const parts = value.trim().split(/\s+/);
  if (parts.length !== 2) {
    return { x: 50, y: 30 };
  }

  const x = parseFloat(parts[0].replace('%', ''));
  const y = parseFloat(parts[1].replace('%', ''));

  return {
    x: Number.isFinite(x) ? Math.max(0, Math.min(100, x)) : 50,
    y: Number.isFinite(y) ? Math.max(0, Math.min(100, y)) : 30,
  };
}

const currentX = computed(() => parseValue(props.modelValue).x);
const currentY = computed(() => parseValue(props.modelValue).y);

const displayValue = computed(() => {
  const { x, y } = parseValue(props.modelValue);
  return `${Math.round(x)}% ${Math.round(y)}%`;
});

function updatePositionFromEvent(event: PointerEvent) {
  const container = containerRef.value;
  if (!container) return;

  const rect = container.getBoundingClientRect();
  const x = ((event.clientX - rect.left) / rect.width) * 100;
  const y = ((event.clientY - rect.top) / rect.height) * 100;

  const clampedX = Math.max(0, Math.min(100, x));
  const clampedY = Math.max(0, Math.min(100, y));

  emit('update:modelValue', `${Math.round(clampedX)}% ${Math.round(clampedY)}%`);
}

function startDrag(event: PointerEvent) {
  isDragging.value = true;
  // Keeps the drag going when the pointer leaves the image.
  containerRef.value?.setPointerCapture?.(event.pointerId);
  updatePositionFromEvent(event);
}

function drag(event: PointerEvent) {
  if (!isDragging.value) return;
  updatePositionFromEvent(event);
}

const STEPS: Record<string, [number, number]> = {
  ArrowLeft: [-1, 0],
  ArrowRight: [1, 0],
  ArrowUp: [0, -1],
  ArrowDown: [0, 1],
};

function nudge(event: KeyboardEvent) {
  const step = STEPS[event.key];
  if (!step) return;

  event.preventDefault();
  const size = event.shiftKey ? 10 : 2;
  const move = (value: number, by: number) =>
    Math.round(Math.max(0, Math.min(100, value + by * size)));
  emit('update:modelValue', `${move(currentX.value, step[0])}% ${move(currentY.value, step[1])}%`);
}

function resetToDefault() {
  emit('update:modelValue', DEFAULT_VALUE);
}
</script>
