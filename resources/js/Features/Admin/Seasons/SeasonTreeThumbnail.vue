<template>
  <!-- The shared tree as it stands, small and still: a picture, not a place to hang anything. -->
  <SeasonTree :label fill :snow>
    <template #default="{ project }">
      <g
        v-for="(ornament, i) in ornaments"
        :key="i"
        :opacity="visibility(project(toTree(ornament)).depth)"
      >
        <TreeOrnament
          :anchor="project(toTree(ornament))"
          :kind="ornament.kind"
          :color="ornament.color ?? undefined"
          :second-color="ornament.second_color ?? undefined"
          :thread="ornament.string_length"
          :spin="i * 0.83"
        />
      </g>
    </template>
  </SeasonTree>
</template>

<script setup lang="ts">
import TreeOrnament from './tree/ornament/TreeOrnament.vue';
import type { OrnamentKind } from './tree/ornament/types';
import SeasonTree from './tree/SeasonTree.vue';
import { TREE_VIEWBOX, type Point } from './tree/treeShape';

export interface ThumbnailOrnament {
  kind: OrnamentKind;
  color: string | null;
  second_color?: string | null;
  string_length: number;
  /** 0–1 across and down the tree, as stored. */
  x: number;
  y: number;
}

withDefaults(
  defineProps<{
    label: string;
    ornaments?: ThumbnailOrnament[];
    snow?: number;
  }>(),
  {
    ornaments: () => [],
    snow: 0,
  },
);

const toTree = (rest: { x: number; y: number }): Point => ({
  x: rest.x * TREE_VIEWBOX.width,
  y: rest.y * TREE_VIEWBOX.height,
});
/** Ornaments round the back of the cone fade out, as on the tree page. */
const visibility = (depth: number) => Math.max(0, Math.min(1, depth * 3));
</script>
