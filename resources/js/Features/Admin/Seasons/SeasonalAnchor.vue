<template>
  <!-- The wrapper takes the host's placement classes, so a piece never fights them with its own. -->
  <div v-if="piece" data-seasonal-anchor :data-anchor="name">
    <component :is="piece" />
  </div>
</template>

<script setup lang="ts">
import { computed, type Component } from 'vue';

import { ADVENT_ANCHORS } from './advent';
import type { SeasonalAnchorName } from './anchors';
import { useSeason } from './useSeason';

const props = defineProps<{ name: SeasonalAnchorName }>();

const PACKS: Record<string, Partial<Record<SeasonalAnchorName, Component>>> = {
  advent: ADVENT_ANCHORS,
};

const { season, decorationsOn, weatherOn } = useSeason();

/** The winter sky follows its own switch; every other piece follows the decorations. */
const shown = computed(() => (props.name === 'winter-sky' ? decorationsOn.value || weatherOn.value : decorationsOn.value));
const piece = computed(() => (shown.value && season.value ? PACKS[season.value.key]?.[props.name] ?? null : null));
</script>
