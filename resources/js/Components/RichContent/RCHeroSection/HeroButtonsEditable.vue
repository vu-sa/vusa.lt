<template>
  <div class="relative">
    <p
      v-if="variant === 'banner'"
      class="absolute bottom-full left-0 mb-2 text-xs text-muted-foreground"
    >
      {{ $t('rich-content.hero_banner_buttons_hint') }}
    </p>
    <div
      :class="[
        'relative flex flex-col gap-3 @xl/rc-block:flex-row @xl/rc-block:flex-wrap @xl/rc-block:items-center 2xl:@4xl/rc-block:gap-4',
        center ? 'items-center @xl/rc-block:justify-center' : 'items-start',
        buttons?.length ? props.class : undefined,
      ]"
    >
      <HeroButtonHotspot
        v-for="(button, index) in buttons ?? []"
        :key="index"
        :button
        :index
        :block-key
        :on-dark="resolvedOnDark"
        @update:button="updateButton(index, $event)"
        @remove="removeButton(index)"
      />
      <RCAddPlaceholder
        v-if="(buttons?.length ?? 0) < MAX_BUTTONS"
        :label="$t('rich-content.add_button')"
        :class="buttons?.length ? 'top-1/2 right-0 -translate-y-1/2' : 'top-0 left-0'"
        @click="addButton"
      />
    </div>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
/**
 * Editable-mode replacement for `HeroButtons.vue`: every button is a `HeroButtonHotspot`
 * (not just the first, even on `banner` — see the hint text below), plus an overlaid
 * add affordance that never changes the published row's alignment or height.
 */
import { computed, nextTick } from 'vue';

import type { Hero } from '@/Types/contentParts';

import RCAddPlaceholder from '../Editor/Fullscreen/RCAddPlaceholder.vue';
import { injectActiveHotspot } from '../Editor/Fullscreen/useActiveHotspot';
import HeroButtonHotspot from './HeroButtonHotspot.vue';

type HeroButton = NonNullable<Hero['json_content']['buttons']>[number];

// Matches `HeroForm.vue`'s `DynamicListInput` `:max="2"` — the regular form and the
// hotspot editor must agree on the same cap, or one surface would let an author create a
// row the other can't add.
const MAX_BUTTONS = 2;

const props = defineProps<{
  buttons?: HeroButton[];
  blockKey: string;
  variant?: Hero['options']['variant'];
  onDark?: boolean;
  /** Center the row (and each button, once wrapped) instead of the default left alignment. */
  center?: boolean;
  class?: string;
}>();

const resolvedOnDark = computed(() => Boolean(props.onDark || props.class?.includes('dark')));

const emit = defineEmits<(e: 'update:buttons', value: HeroButton[]) => void>();

const hotspots = injectActiveHotspot();

function updateButton(index: number, value: HeroButton): void {
  const next = [...(props.buttons ?? [])];
  next[index] = value;
  emit('update:buttons', next);
}

function removeButton(index: number): void {
  emit(
    'update:buttons',
    (props.buttons ?? []).filter((_, buttonIndex) => buttonIndex !== index),
  );
}

async function addButton(): Promise<void> {
  if ((props.buttons?.length ?? 0) >= MAX_BUTTONS) return;

  const next = [...(props.buttons ?? []), { text: '', link: '', variant: 'default' as const }];
  emit('update:buttons', next);
  await nextTick();
  // reka-ui's Popover moves focus into its content on open (we don't prevent
  // `open-auto-focus`), so this also satisfies "focuses its text input" for free.
  hotspots.openPopover(`${props.blockKey}:buttons:${next.length - 1}`);
}
</script>
