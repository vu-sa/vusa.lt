<template>
  <div class="flex flex-wrap items-center gap-3" data-slot="form-locale-switch">
    <SegmentedToggle
      v-model="locale"
      :options
      :label="$t('Kalba')"
      :size="compact ? 'md' : 'default'"
    >
      <template #option="{ option, active }">
        <LocaleFlag :locale="option.value" />
        <span>{{ option.label }}</span>
        <span
          v-if="missingLocaleCounts[option.value]"
          :class="['inline-block size-1.5', active ? 'bg-current' : 'bg-destructive']"
          :title="$t('Trūksta vertimų')"
        >
          <span class="sr-only">{{ $t('Trūksta vertimų') }}</span>
        </span>
      </template>
    </SegmentedToggle>

    <!-- Beside the switch, and holding its place while hidden, so switching language never moves the form. -->
    <div
      v-if="!compact"
      :class="[
        'flex h-10 shrink-0 items-center gap-2 rounded-md border px-3 text-xs font-medium pointer-coarse:h-11',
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
import { Languages } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import LocaleFlag from '@/Components/Shared/LocaleFlag.vue';
import SegmentedToggle from '@/Components/ui/control/SegmentedToggle.vue';

const props = withDefaults(
  defineProps<{
    availableLocales?: Array<'lt' | 'en'>;
    /** Empty fields per locale: a dot on the locale's segment, a count beside the switch for the active one. */
    missingLocaleCounts?: Record<string, number>;
    /** For one translatable field: sized for its label row, the dot alone marks a gap. */
    compact?: boolean;
  }>(),
  {
    availableLocales: () => ['lt', 'en'],
    missingLocaleCounts: () => ({}),
  },
);

const locale = defineModel<'lt' | 'en'>('locale', { default: 'lt' });

const options = computed(() =>
  props.availableLocales.map((value) => ({
    value,
    label: value.toUpperCase(),
    testId: `form-locale-${value}`,
  })),
);

const notice = computed(() => {
  const missing = props.missingLocaleCounts[locale.value] ?? 0;

  return missing > 0 ? $t('Šia kalba trūksta laukų (:count)', { count: String(missing) }) : '';
});
</script>
