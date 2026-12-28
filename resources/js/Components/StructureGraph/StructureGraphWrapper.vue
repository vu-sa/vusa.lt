<template>
  <div class="h-96 sm:h-[468px]">
    <StructureGraph :min-zoom="0.2" :nodes :edges show-fullscreen @show-dialog="handleModal" />
  </div>
  <p class="mt-2 mb-4 text-xs text-muted-foreground" data-slot="structure-graph-hint">
    {{ $t('Paspausk elementą – liks matomi tik su juo susiję.') }}
  </p>

  <dialog
    ref="dialogRef"
    class="m-0 h-dvh max-h-none w-dvw max-w-none bg-background p-4 text-foreground backdrop:bg-black/50"
    @close="showGraph = false"
  >
    <div class="h-full">
      <StructureGraph
        v-if="showGraph"
        :min-zoom="0.2"
        :nodes
        :edges
        :animated
        scroll-zoom
        show-close
        @close="dialogRef?.close()"
      />
    </div>
  </dialog>
</template>

<script setup lang="ts">
import type { Edge } from '@xyflow/vue';
import { ref, useTemplateRef } from 'vue';

import type { StructureNode } from './handles';
import StructureGraph from './StructureGraph.vue';

defineProps<{
  nodes: StructureNode[];
  edges: Edge[];
}>();

const dialogRef = useTemplateRef<HTMLDialogElement | null>('dialogRef');
const showGraph = ref(false);

function handleModal() {
  dialogRef.value?.showModal();
  showGraph.value = true;
}

const animated = ref(false);
</script>
