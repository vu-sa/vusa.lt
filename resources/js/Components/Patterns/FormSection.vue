<template>
  <section :aria-labelledby="headingId" class="space-y-4" data-slot="form-section">
    <header>
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 :id="headingId" :class="icon ? 'flex items-center gap-2 text-[15px] leading-5 font-medium text-brand' : 'text-base font-semibold text-foreground'">
          <component :is="icon" v-if="icon" class="size-4 shrink-0" aria-hidden="true" />
          {{ title }}
        </h2>
        <div class="flex items-center gap-2">
          <span
            v-if="missingCount && missingCount > 0"
            class="text-xs text-status-attention"
          >
            {{ $t('Trūksta :count laukų', { count: String(missingCount) }) }}
          </span>
          <span
            v-if="badge"
            class="inline-flex items-center gap-1 rounded-md border border-border bg-card px-2 py-0.5 text-xs font-medium text-muted-foreground"
          >
            {{ badge }}
          </span>
        </div>
      </div>
      <p v-if="description" class="mt-1 text-sm text-muted-foreground">
        {{ description }}
      </p>
    </header>

    <div class="space-y-4">
      <slot />
    </div>
  </section>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { useId, type Component } from 'vue';

withDefaults(defineProps<{
  title: string;
  /** Gives the heading `FormPanel`'s look, for a section beside panels that needs no box. */
  icon?: Component;
  description?: string;
  badge?: string;
  missingCount?: number;
}>(), {
  icon: undefined,
  description: undefined,
  badge: undefined,
  missingCount: undefined,
});

const headingId = `form-section-${useId()}`;
</script>
