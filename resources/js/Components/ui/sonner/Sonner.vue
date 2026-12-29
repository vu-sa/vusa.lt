<template>
  <!-- An open dialog or sheet switches off clicks behind it and closes on an outside press; toasts stay usable. -->
  <DismissableLayerBranch class="pointer-events-auto">
    <Sonner
      class="toaster group"
      v-bind="{ ...$attrs, ...props }"
      :offset="
        props.offset ?? {
          bottom:
            'max(1.5rem, calc(max(var(--bottom-chrome-height,0px),var(--start-fm-clearance,0px)) + 1rem))',
        }
      "
      :mobile-offset="
        props.mobileOffset ?? { bottom: 'calc(var(--bottom-chrome-height,0px) + 1rem)' }
      "
      :style="{
        '--normal-bg': 'var(--popover)',
        '--normal-text': 'var(--popover-foreground)',
        '--normal-border': 'var(--border)',
      }"
    />
  </DismissableLayerBranch>
</template>

<script lang="ts" setup>
import { DismissableLayerBranch } from 'reka-ui';
import { Toaster as Sonner, type ToasterProps } from 'vue-sonner';

defineOptions({ inheritAttrs: false });

const props = defineProps<ToasterProps>();
</script>
