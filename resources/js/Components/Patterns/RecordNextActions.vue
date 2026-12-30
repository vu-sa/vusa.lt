<template>
  <!-- Strip: every step and addition named, in a row of its own. Solid: a step; dashed: an optional addition. -->
  <ul
    v-if="layout === 'strip' && (steps.length || additions.length || $slots.default)"
    class="flex flex-wrap items-center gap-2"
    data-slot="record-next-action-list"
  >
    <li v-for="action in steps" :key="action.key">
      <Button
        variant="outline"
        size="sm"
        voice="sentence"
        :class="[
          'pointer-coarse:h-11',
          action.attention &&
            'border-brand bg-brand/5 text-brand hover:border-brand hover:bg-brand/10 hover:text-brand motion-safe:animate-attention-wash [.a11y-contrast_&]:bg-background',
        ]"
        :data-attention="action.attention || undefined"
        :data-testid="`record-next-action-${action.key}`"
        @click="action.run()"
      >
        <component :is="action.icon" v-if="action.icon" class="size-4" aria-hidden="true" />
        {{ action.label }}
      </Button>
    </li>
    <li v-if="$slots.default">
      <slot />
    </li>
    <li
      v-if="(steps.length || $slots.default) && additions.length"
      aria-hidden="true"
      class="mx-1 h-6 w-px bg-border"
      data-slot="record-next-action-separator"
    />
    <li v-for="addition in additions" :key="addition.key">
      <FillActionButton
        :label="addition.label"
        :icon="addition.icon"
        :data-testid="`record-fill-action-${addition.key}`"
        @click="addition.run()"
      />
    </li>
  </ul>

  <template v-else-if="layout === 'inline'">
    <Button
      v-for="action in steps"
      :key="action.key"
      variant="outline"
      voice="sentence"
      class="text-[13px]"
      :data-testid="`record-next-action-${action.key}`"
      @click="action.run()"
    >
      <component :is="action.icon" v-if="action.icon" class="size-4" aria-hidden="true" />
      {{ action.label }}
    </Button>

    <!-- Dashed: an optional addition, never a required step. One names itself; several share a menu. -->
    <FillActionButton
      v-if="additions.length === 1"
      :label="additions[0]!.label"
      :icon="additions[0]!.icon"
      class="h-10 px-4 text-[13px] pointer-coarse:px-3"
      :data-testid="`record-fill-action-${additions[0]!.key}`"
      @click="additions[0]!.run()"
    />
    <DropdownMenu v-else-if="additions.length">
      <DropdownMenuTrigger as-child>
        <FillActionButton
          :label="$t('common.add')"
          class="h-10 px-4 text-[13px] pointer-coarse:px-3"
          data-testid="record-add-menu"
        />
      </DropdownMenuTrigger>
      <DropdownMenuContent align="start">
        <DropdownMenuItem
          v-for="addition in additions"
          :key="addition.key"
          :data-testid="`record-fill-action-${addition.key}`"
          @select="addition.run()"
        >
          <component :is="addition.icon ?? Plus" class="size-4" aria-hidden="true" />
          {{ addition.label }}
        </DropdownMenuItem>
      </DropdownMenuContent>
    </DropdownMenu>
  </template>
</template>

<script setup lang="ts">
import { Plus } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, inject, type Component } from 'vue';

import { Button } from '@/Components/ui/button';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from '@/Components/ui/dropdown-menu';

import FillActionButton from './FillActionButton.vue';
import { OVERVIEW_STATUS_KEY } from './overviewStatus';

export interface RecordNextAction {
  key: string;
  label: string;
  icon?: Component;
  /** The record is blocked on this step: the strip outlines it in brand and washes over it. */
  attention?: boolean;
  run: () => void;
}

const props = withDefaults(
  defineProps<{
    /** Steps the record needs. */
    actions?: RecordNextAction[];
    /** Optional additions, beside those that empty sections register. */
    fill?: RecordNextAction[];
    /** `inline` sits in the title's action bar; `strip` is a row of its own. */
    layout?: 'inline' | 'strip';
    /** Splits the row where a page names its steps and its additions in different places. */
    only?: 'steps' | 'additions';
  }>(),
  {
    actions: () => [],
    fill: () => [],
    layout: 'inline',
    only: undefined,
  },
);

defineSlots<{
  /** A further step in the strip that needs its own control. */
  default?: () => unknown;
}>();

// Empty `OverviewSection`s register here; one without an action (a viewer who cannot fill it) is left out.
const registry = inject(OVERVIEW_STATUS_KEY, null);

const steps = computed(() => (props.only === 'additions' ? [] : props.actions));
const additions = computed<RecordNextAction[]>(() =>
  props.only === 'steps'
    ? []
    : [
        ...props.fill,
        ...[...(registry?.entries ?? [])].flatMap(([key, { action }]) =>
          action ? [{ key, ...action }] : [],
        ),
      ],
);
</script>
