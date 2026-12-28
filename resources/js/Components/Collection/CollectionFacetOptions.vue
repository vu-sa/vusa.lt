<template>
  <div
    v-if="facet.type === 'year-pills'"
    class="flex flex-wrap gap-2 p-1"
    data-slot="collection-facet-options"
  >
    <button
      v-for="value in facet.values"
      :key="value.value"
      type="button"
      :aria-pressed="value.isSelected"
      :class="[
        controlVariants({ size: 'sm', active: value.isSelected, voice: 'sentence' }),
        'tabular-nums',
      ]"
      @click="emit('toggle', facet.field, value.value)"
    >
      {{ capitalize(value.label) }}
      <span
        v-if="value.count !== undefined"
        class="text-xs text-muted-foreground"
        data-slot="collection-facet-count"
        >{{ value.count }}</span
      >
    </button>
  </div>

  <FacetOptionList
    v-else
    :options="facet.values"
    :selected
    :label="capitalize(facet.label)"
    :field="facet.remote ? facet.field : undefined"
    :unbounded
    capitalize
    data-slot="collection-facet-options"
    @toggle="(value) => emit('toggle', facet.field, value)"
  />
</template>

<script setup lang="ts">
import { computed } from 'vue';

import FacetOptionList from '@/Components/Shared/FacetOptionList.vue';
import { controlVariants } from '@/Components/ui/control';
import type { CollectionFacet } from '@/Composables/useCollectionSource';
import { capitalize } from '@/Utils/String';

const props = defineProps<{
  facet: CollectionFacet;
  /** In the filter sheet, which scrolls itself. */
  unbounded?: boolean;
}>();

const emit = defineEmits<{
  toggle: [field: string, value: string];
}>();

const selected = computed(() =>
  props.facet.values.filter((value) => value.isSelected).map((value) => value.value),
);
</script>
