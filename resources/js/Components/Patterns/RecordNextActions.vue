<template>
  <Button
    v-for="action in actions"
    :key="action.key"
    variant="outline"
    voice="sentence"
    class="h-11 text-[13px]"
    :data-testid="`record-next-action-${action.key}`"
    @click="action.run()"
  >
    <component :is="action.icon" v-if="action.icon" class="size-4" aria-hidden="true" />
    {{ action.label }}
  </Button>

  <!-- One optional addition names itself; several share a menu, so the bar stays short. -->
  <Button
    v-if="additions.length === 1"
    variant="outline"
    voice="sentence"
    class="h-11 text-[13px]"
    :data-testid="`record-fill-action-${additions[0]!.key}`"
    @click="additions[0]!.run()"
  >
    <component :is="additions[0]!.icon ?? Plus" class="size-4" aria-hidden="true" />
    {{ additions[0]!.label }}
  </Button>
  <DropdownMenu v-else-if="additions.length">
    <DropdownMenuTrigger as-child>
      <Button variant="outline" voice="sentence" class="h-11 text-[13px]" data-testid="record-add-menu">
        <Plus class="size-4" aria-hidden="true" />
        {{ $t('Pridėti') }}
        <ChevronDown class="size-4" aria-hidden="true" />
      </Button>
    </DropdownMenuTrigger>
    <DropdownMenuContent align="start">
      <DropdownMenuItem
        v-for="addition in additions"
        :key="addition.key"
        class="pointer-coarse:min-h-11"
        :data-testid="`record-fill-action-${addition.key}`"
        @select="addition.run()"
      >
        <component :is="addition.icon ?? Plus" class="size-4" aria-hidden="true" />
        {{ addition.label }}
      </DropdownMenuItem>
    </DropdownMenuContent>
  </DropdownMenu>
</template>

<script setup lang="ts">
import { computed, inject, type Component } from 'vue';
import { trans as $t } from 'laravel-vue-i18n';
import { ChevronDown, Plus } from '@lucide/vue';

import { Button } from '@/Components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/Components/ui/dropdown-menu';

import { OVERVIEW_STATUS_KEY } from './overviewStatus';

export interface RecordNextAction {
  key: string;
  label: string;
  icon?: Component;
  run: () => void;
}

const props = withDefaults(defineProps<{
  /** Steps the record needs. */
  actions?: RecordNextAction[];
  /** Optional additions, beside those that empty sections register. */
  fill?: RecordNextAction[];
}>(), {
  actions: () => [],
  fill: () => [],
});

// Empty `OverviewSection`s register here; one without an action (a viewer who cannot fill it) is left out.
const registry = inject(OVERVIEW_STATUS_KEY, null);

const additions = computed<RecordNextAction[]>(() => [
  ...props.fill,
  ...[...(registry?.entries ?? [])].flatMap(([key, { action }]) => (action ? [{ key, ...action }] : [])),
]);
</script>
