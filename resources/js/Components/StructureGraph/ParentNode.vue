<template>
  <button
    type="button"
    class="relative h-full w-full focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand"
    :class="[data.nodeClass, data.highlighted && 'outline-2 outline-offset-4 outline-brand']"
    :aria-expanded="hasDetails ? showDetails : undefined"
    @focus="details.onFocus"
    @blur="details.onBlur"
    @mouseenter="details.enter"
    @mouseleave="details.leave"
  >
    <span
      v-if="typeof data.label === 'string'"
      :class="[data.textClass]"
      class="absolute inset-x-0 top-1.5 px-2 text-left text-2xs leading-tight"
      >{{ data.label }}</span
    >
    <component :is="data.label" v-else />
    <span
      v-if="data.article"
      aria-hidden="true"
      class="absolute top-1 right-1 size-1.5 bg-current opacity-70"
      data-testid="structure-node-linked"
    />
  </button>
  <template v-if="data.handles">
    <Handle
      v-for="handle in handlesFor(data.handles)"
      :id="handle.id"
      :key="handle.id"
      :position="handle.position"
      :style="handle.style"
    />
  </template>
  <template v-else>
    <Handle type="source" :position="sourcePosition ?? Position.Bottom" />
    <Handle type="target" :position="targetPosition ?? Position.Top" />
  </template>
  <NodeDetails
    v-if="hasDetails"
    :is-visible="showDetails"
    :data
    @mouseenter="details.enter"
    @mouseleave="details.leave"
  />
</template>

<script setup lang="ts">
import { Handle, Position } from '@xyflow/vue';
import { computed } from 'vue';

import { handlesFor, type StructureNodeData } from './handles';
import NodeDetails from './NodeDetails.vue';
import { useNodeDetails } from './useNodeDetails';

const props = defineProps<{
  // eslint-disable-next-line vue/no-unused-properties -- Vue Flow passes it; undeclared, it would become the element's id.
  id: string;
  data: StructureNodeData;
  sourcePosition?: Position;
  targetPosition?: Position;
}>();

const details = useNodeDetails();
const hasDetails = computed(() =>
  Boolean(props.data.description || props.data.url || props.data.article),
);
const showDetails = details.open;
</script>
