<template>
  <div
    v-if="buttons && buttons.length > 0"
    :class="[
      'flex flex-col gap-3 @xl/rc-block:flex-row @xl/rc-block:items-center 2xl:@4xl/rc-block:gap-4',
      center ? 'items-center @xl/rc-block:justify-center' : 'items-start',
      props.class,
    ]"
  >
    <template v-for="(button, index) in buttons" :key="index">
      <SmartLink :href="safeHref(button.link)" class="w-fit">
        <!-- No `mr-2` on the icon: Button's base already applies `gap-2`, and adding a margin
             on top is what made the icon-to-label spacing differ between controls. -->
        <Button
          :variant="
            button.variant === 'outline'
              ? resolvedOnDark
                ? 'brand-outline-on-dark'
                : 'outline'
              : 'brand'
          "
          voice="brand"
          size="lg"
          class="w-full @xl/rc-block:w-auto"
        >
          <RCIcon v-if="button.icon" :name="button.icon" class="size-4" />
          {{ button.text }}
        </Button>
      </SmartLink>
    </template>
  </div>
</template>

<script setup lang="ts">
/**
 * A hero's call-to-action row.
 *
 * A call to action is the brand fill — VU SA red on the light canvas, amber on near-black — and
 * that is not an authorable choice. `variant` carries the only distinction that means something
 * to a reader: is this the thing to do, or the alternative beside it. Both looks live in
 * `buttonVariants` (`brand` / `outline`) so every public control shares them. On fixed-dark
 * grounds (like the full-width hero), `onDark` chooses `brand-outline-on-dark`.
 */
import { computed } from 'vue';

import SmartLink from '@/Components/Public/SmartLink.vue';
import { Button } from '@/Components/ui/button';
import type { Hero } from '@/Types/contentParts';
import { safeHref } from '@/Utils/safeHref';

import RCIcon from '../RCIcon.vue';

const props = defineProps<{
  buttons?: Hero['json_content']['buttons'];
  onDark?: boolean;
  /** Center the row (and each button, once wrapped) instead of the default left alignment. */
  center?: boolean;
  class?: string;
}>();

const resolvedOnDark = computed(() => Boolean(props.onDark || props.class?.includes('dark')));
</script>
