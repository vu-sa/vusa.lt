<template>
  <Popover>
    <PopoverTrigger as-child>
      <Button
        voice="brand"
        variant="ghost"
        size="icon"
        :class="
          cn('border border-transparent', showActiveCue && 'border-brand text-brand', props.class)
        "
        :aria-label="$t('accessibility.menu_open')"
        :title="$t('accessibility.menu_title')"
        data-slot="accessibility-menu-trigger"
      >
        <IFluentAccessibility24Regular class="size-4" />
        <span v-if="showActiveCue" class="sr-only">{{
          $t('accessibility.preferences_active')
        }}</span>
      </Button>
    </PopoverTrigger>

    <PopoverContent align="end" class="z-[70] w-80 p-0" data-slot="accessibility-menu">
      <AccessibilitySettings />
    </PopoverContent>
  </Popover>
</template>

<script setup lang="ts">
import { useMounted } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, defineAsyncComponent, type HTMLAttributes } from 'vue';
import IFluentAccessibility24Regular from '~icons/fluent/accessibility-24-regular';

import { Button } from '@/Components/ui/button';
import { Popover, PopoverContent, PopoverTrigger } from '@/Components/ui/popover';
import { useAccessibilityPreferences } from '@/Composables/useAccessibilityPreferences';
import { cn } from '@/Utils/Shadcn/utils';

const AccessibilitySettings = defineAsyncComponent(
  () => import('../../Shared/AccessibilitySettings.vue'),
);

const props = withDefaults(
  defineProps<{
    class?: HTMLAttributes['class'];
  }>(),
  {
    class: undefined,
  },
);

const { isDefault } = useAccessibilityPreferences();
// Stored preferences exist only in the browser; show the cue after hydration so it matches SSR.
const mounted = useMounted();
const showActiveCue = computed(() => mounted.value && !isDefault.value);
</script>
