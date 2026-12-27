<template>
  <div
    data-slot="empty-state"
    :class="cn(
      'flex flex-col items-center justify-center px-4 text-center',
      compact ? 'py-6' : 'py-12 sm:py-16',
      !plain && 'u-panel',
      props.class,
    )"
  >
    <!-- Icon or mascot -->
    <div v-if="!compact" class="mb-5 flex w-full items-center justify-center">
      <div
        v-if="$slots.icon || shownIcon"
        class="flex size-12 items-center justify-center u-panel text-muted-foreground"
        data-slot="empty-state-icon"
      >
        <slot name="icon">
          <component :is="shownIcon" class="size-6" aria-hidden="true" />
        </slot>
      </div>

      <!-- Default mascot for empty state -->
      <!-- The lamp hangs from the top edge, so the scene takes the box's top padding with it. -->
      <TurtleTerrarium v-else class="-mt-12 pt-12 sm:-mt-16 sm:pt-16" />
    </div>

    <!-- Title -->
    <component
      :is="compact ? 'p' : headingTag ?? defaultHeadingTag"
      :class="compact ? 'text-sm text-muted-foreground' : 'text-lg font-semibold tracking-tight text-foreground sm:text-xl'"
    >
      <slot name="title">
        {{ displayTitle }}
      </slot>
    </component>

    <!-- Description / guidance -->
    <p
      v-if="displayDescription || $slots.description"
      class="mt-2 max-w-md text-sm text-muted-foreground"
    >
      <slot name="description">
        {{ displayDescription }}
      </slot>
    </p>

    <!-- Actions & Teaching aids -->
    <div
      v-if="hasActionRow || $slots.default"
      :class="compact ? 'mt-3' : 'mt-6'"
      class="flex flex-wrap items-center justify-center gap-3"
    >
      <!-- Mode: No-results clear button -->
      <template v-if="mode === 'no-results'">
        <slot name="clear">
          <Button
            type="button"
            variant="outline"
            voice="sentence"
            size="sm"
            @click="emit('clear')"
          >
            {{ clearLabel || $t('common.clear_filters') }}
          </Button>
        </slot>
      </template>

      <!-- Mode: Empty primary action -->
      <template v-else>
        <slot name="action">
          <Button
            v-if="actionHref && actionLabel"
            as-child
            :variant="quiet ? 'outline' : 'brand'"
            :voice="quiet ? 'sentence' : undefined"
            size="sm"
          >
            <Link :href="actionHref">
              <component :is="shownActionIcon" v-if="shownActionIcon" class="size-4" aria-hidden="true" />
              {{ actionLabel }}
            </Link>
          </Button>
          <Button
            v-else-if="actionLabel"
            type="button"
            :variant="quiet ? 'outline' : 'brand'"
            :voice="quiet ? 'sentence' : undefined"
            size="sm"
            @click="emit('action')"
          >
            <component :is="shownActionIcon" v-if="shownActionIcon" class="size-4" aria-hidden="true" />
            {{ actionLabel }}
          </Button>
        </slot>

        <!-- Documentation link -->
        <slot name="docs">
          <a
            v-if="docsHref"
            :href="docsHref"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex items-center gap-1.5 text-sm text-muted-foreground transition-colors hover:text-foreground underline underline-offset-4"
          >
            <span>{{ docsLabel || $t('Plačiau dokumentacijoje') }}</span>
            <ExternalLink class="size-3.5" />
          </a>
        </slot>
      </template>

      <!-- Arbitrary child elements from existing callers -->
      <slot />
    </div>
  </div>
</template>

<script setup lang="ts">
import type { Component, HTMLAttributes } from 'vue';
import { computed, inject, ref, useSlots } from 'vue';
import { Link } from '@inertiajs/vue3';
import { ExternalLink, Plus, SearchX } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';

import TurtleTerrarium from '@/Components/Patterns/TurtleTerrarium.vue';
import { Button } from '@/Components/ui/button';
import { cn } from '@/Utils/Shadcn/utils';

import { EMPTY_STATE_HEADING_KEY, QUIET_EMPTY_STATE_KEY } from './emptyState';

interface Props {
  /**
   * 'empty' = first-use teaching state (what this is, first action, docs link).
   * 'no-results' = active filters returned no matches (guidance + clear action).
   */
  mode?: 'empty' | 'no-results';
  title?: string;
  description?: string;
  icon?: Component;
  actionLabel?: string;
  actionIcon?: Component | null;
  actionHref?: string;
  docsLabel?: string;
  docsHref?: string;
  clearLabel?: string;
  /** `h2` where the empty state is the page's whole content, right under its h1. */
  headingTag?: 'h2' | 'h3';
  /** One quiet line for a section: no icon, no heading. */
  compact?: boolean;
  /** Without its own frame, inside a card, sheet, dialog or pane that already draws one. */
  plain?: boolean;
  class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
  mode: 'empty',
  title: undefined,
  description: undefined,
  icon: undefined,
  actionLabel: undefined,
  actionIcon: undefined,
  actionHref: undefined,
  docsLabel: undefined,
  docsHref: undefined,
  clearLabel: undefined,
  headingTag: undefined,
  class: undefined,
});

const defaultHeadingTag = inject(EMPTY_STATE_HEADING_KEY, 'h3');

const emit = defineEmits<{
  (e: 'action'): void;
  (e: 'clear'): void;
}>();

const slots = useSlots();
const quiet = inject(QUIET_EMPTY_STATE_KEY, ref(false));

const shownActionIcon = computed(() => props.actionIcon === undefined ? Plus : props.actionIcon);
const shownIcon = computed(() => props.icon ?? (props.mode === 'no-results' ? SearchX : undefined));

const displayTitle = computed(() => {
  if (props.title) return props.title;
  return props.mode === 'no-results'
    ? $t('common.nothing_found')
    : '';
});

const displayDescription = computed(() => {
  if (props.description) return props.description;
  return props.mode === 'no-results'
    ? $t('Pagal pasirinktus paieškos ar filtravimo kriterijus nieko nerasta.')
    : '';
});

const hasActionRow = computed(() => {
  if (props.mode === 'no-results') {
    return true;
  }
  return Boolean(
    props.actionLabel
    || props.actionHref
    || props.docsHref
    || slots.action
    || slots.docs
    || slots.clear,
  );
});
</script>
