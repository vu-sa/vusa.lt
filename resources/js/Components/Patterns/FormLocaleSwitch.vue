<template>
  <div class="flex flex-wrap items-center gap-3" data-slot="form-locale-switch">
    <div :class="[segmentGroupClass, compact && 'h-9! pointer-coarse:h-11!']" role="group" :aria-label="$t('Kalba')">
      <button
        v-for="loc in availableLocales"
        :key="loc"
        type="button"
        :class="segmentVariants({ active: locale === loc })"
        :aria-pressed="locale === loc"
        :data-testid="`form-locale-${loc}`"
        @click="locale = loc"
      >
        <LocaleFlag :locale="loc" />
        <span>{{ loc.toUpperCase() }}</span>
        <span
          v-if="missingLocaleCounts[loc]"
          class="inline-block size-1.5 bg-destructive"
          :title="$t('Trūksta vertimų')"
        >
          <span class="sr-only">{{ $t('Trūksta vertimų') }}</span>
        </span>
      </button>
    </div>

    <!-- Beside the switch, and holding its place while hidden, so switching language never moves the form. -->
    <div
      v-if="!compact"
      :class="[
        'flex h-11 shrink-0 items-center gap-2 rounded-md border px-3 text-xs font-medium pointer-coarse:h-12',
        'border-status-attention-border bg-status-attention-surface/75 text-status-attention backdrop-blur-sm [.a11y-contrast_&]:bg-status-attention-surface [.a11y-contrast_&]:backdrop-blur-none',
        !notice && 'invisible',
      ]"
      :aria-hidden="!notice"
      data-testid="form-locale-missing"
    >
      <Languages class="size-3.5 shrink-0" />
      <span>{{ notice }}</span>
    </div>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { Languages } from '@lucide/vue';
import { computed } from 'vue';

import LocaleFlag from '@/Components/Shared/LocaleFlag.vue';
import { segmentGroupClass, segmentVariants } from '@/Components/ui/control';

const props = withDefaults(defineProps<{
  availableLocales?: Array<'lt' | 'en'>;
  /** Empty fields per locale: a dot on the locale's segment, a count beside the switch for the active one. */
  missingLocaleCounts?: Record<string, number>;
  /** For one translatable field: sized for its label row, the dot alone marks a gap. */
  compact?: boolean;
}>(), {
  availableLocales: () => ['lt', 'en'],
  missingLocaleCounts: () => ({}),
});

const locale = defineModel<'lt' | 'en'>('locale', { default: 'lt' });

const notice = computed(() => {
  const missing = props.missingLocaleCounts[locale.value] ?? 0;

  return missing > 0 ? $t('Šia kalba trūksta laukų (:count)', { count: String(missing) }) : '';
});
</script>
