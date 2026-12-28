<template>
  <dl
    :class="[
      'grid gap-x-6 gap-y-4',
      compact ? 'grid-cols-2' : 'grid-cols-2 sm:grid-cols-3 lg:grid-cols-5',
    ]"
    data-slot="traffic-figures"
  >
    <div
      v-for="figure in figures"
      :key="figure.key"
      class="flex min-w-0 flex-col gap-1"
      :data-figure="figure.key"
    >
      <dt class="order-2 text-sm text-muted-foreground">
        {{ figure.label }}
      </dt>
      <dd
        :class="[
          'order-1 leading-none font-semibold text-foreground tabular-nums',
          compact ? 'text-2xl' : 'text-3xl',
        ]"
      >
        {{ figure.value }}
      </dd>
    </div>
  </dl>
</template>

<script setup lang="ts">
export interface TrafficFigure {
  key: string;
  label: string;
  value: string | number;
}

defineProps<{
  figures: TrafficFigure[];
  /** Two columns, smaller numerals: an edit page's aside. */
  compact?: boolean;
}>();
</script>
