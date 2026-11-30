<template>
  <div class="flex flex-wrap items-center gap-3" data-slot="form-locale-switch">
    <div :class="segmentGroupClass" role="group" :aria-label="$t('Kalba')">
      <button
        v-for="loc in locales"
        :key="loc"
        type="button"
        :class="segmentVariants({ active: locale === loc })"
        :aria-pressed="locale === loc"
        :data-testid="`form-locale-${loc}`"
        @click="emit('update:locale', loc)"
      >
        <LocaleFlag :locale="loc" />
        <span>{{ loc.toUpperCase() }}</span>
        <span
          v-if="missingCounts[loc]"
          class="inline-block size-1.5 bg-destructive"
          :title="$t('Trūksta vertimų')"
        >
          <span class="sr-only">{{ $t('Trūksta vertimų') }}</span>
        </span>
      </button>
    </div>

    <!-- Beside the switch, and holding its place while hidden, so switching language never
         moves the form. -->
    <div
      :class="[
        'flex h-11 shrink-0 items-center gap-2 border px-3 text-xs font-medium pointer-coarse:h-12',
        'border-status-attention-border bg-status-attention-surface text-status-attention',
        !missing && 'invisible',
      ]"
      :aria-hidden="!missing"
      data-testid="form-page-missing-locale"
    >
      <Languages class="size-3.5 shrink-0" />
      <span>{{ $t('Šia kalba trūksta laukų (:count)', { count: String(missing) }) }}</span>
    </div>
  </div>
</template>

<script setup lang="ts" generic="TLocale extends string">
import { trans as $t } from 'laravel-vue-i18n';
import { Languages } from '@lucide/vue';
import { computed } from 'vue';

import LocaleFlag from '@/Components/Shared/LocaleFlag.vue';
import { segmentGroupClass, segmentVariants } from '@/Components/ui/control';

const props = withDefaults(defineProps<{
  locale: TLocale;
  locales: TLocale[];
  /** Fields left empty per language. */
  missingCounts?: Record<string, number>;
}>(), {
  missingCounts: () => ({}),
});

const emit = defineEmits<{
  'update:locale': [locale: TLocale];
}>();

const missing = computed(() => props.missingCounts[props.locale] ?? 0);
</script>
