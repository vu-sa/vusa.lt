<template>
  <DialogPortal>
    <DialogOverlay />
    <DialogContent
      data-slot="dialog-content"
      v-bind="{ ...$attrs, ...forwarded }"
      :class="
        cn(
          'fixed z-50 grid gap-4 bg-popover text-popover-foreground duration-200 data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:animate-in data-[state=open]:fade-in-0',
          fullscreen
            ? 'inset-0 size-full'
            : 'top-[50%] left-[50%] w-full max-w-[calc(100%-2rem)] translate-x-[-50%] translate-y-[-50%] rounded-md border border-border p-6 data-[state=closed]:zoom-out-95 data-[state=open]:zoom-in-95 sm:max-w-lg',
          props.class,
        )
      "
    >
      <slot />

      <DialogClose
        v-if="showCloseButton"
        data-slot="dialog-close"
        :class="[
          'ring-offset-background focus:ring-ring data-[state=open]:bg-accent data-[state=open]:text-muted-foreground absolute flex size-7 items-center justify-center rounded-sm opacity-70 transition-opacity hover:opacity-100 focus:ring-2 focus:ring-offset-2 focus:outline-hidden disabled:pointer-events-none pointer-coarse:size-11 [&_svg]:pointer-events-none [&_svg]:shrink-0 [&_svg:not([class*=\'size-\'])]:size-4',
          closeAt === 'title'
            ? 'top-[1.1875rem] right-[1.125rem] pointer-coarse:top-[0.6875rem] pointer-coarse:right-2.5'
            : 'top-3 right-3 pointer-coarse:top-1 pointer-coarse:right-1',
        ]"
      >
        <X />
        <span class="sr-only">{{ $t('common.close') }}</span>
      </DialogClose>
    </DialogContent>
  </DialogPortal>
</template>

<script setup lang="ts">
import { X } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import {
  DialogClose,
  DialogContent,
  type DialogContentEmits,
  type DialogContentProps,
  DialogPortal,
  useForwardPropsEmits,
} from 'reka-ui';
import { computed, type HTMLAttributes } from 'vue';

import { cn } from '@/Utils/Shadcn/utils';

import DialogOverlay from './DialogOverlay.vue';

// The root is a portal, so attributes like data-slot have to be placed on the content by hand.
defineOptions({
  inheritAttrs: false,
});

const props = withDefaults(
  defineProps<
    DialogContentProps & {
      class?: HTMLAttributes['class'];
      showCloseButton?: boolean;
      fullscreen?: boolean;
      /** `title`: level with a DialogTitle inside the default padding. `corner`: centred in a 3.25rem band (`min-h-13`), for dialogs with `p-0`. */
      closeAt?: 'title' | 'corner';
    }
  >(),
  {
    showCloseButton: true,
    closeAt: 'title',
  },
);
const emits = defineEmits<DialogContentEmits>();

const delegatedProps = computed(() => {
  const { class: _, showCloseButton: __, closeAt: ___, fullscreen: ____, ...delegated } = props;

  return delegated;
});

const forwarded = useForwardPropsEmits(delegatedProps, emits);
</script>
