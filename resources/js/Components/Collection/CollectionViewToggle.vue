<template>
  <SegmentedToggle
    v-if="views.length > 1"
    voice="sentence"
    :model-value
    :options
    :size
    :label="$t('Rodinys')"
    icon-only
    data-slot="collection-view-toggle"
    @update:model-value="(view) => emit('update:modelValue', view)"
  />
</template>

<script setup lang="ts">
import { LayoutGrid, List, PanelRight, Table } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, type Component } from 'vue';

import SegmentedToggle from '@/Components/ui/control/SegmentedToggle.vue';
import type { CollectionViewMode } from '@/Composables/useCollectionView';

const props = defineProps<{
  modelValue: CollectionViewMode;
  /** Views this viewport can show; a single one hides the control. */
  views: CollectionViewMode[];
  size?: 'default' | 'md';
}>();

const emit = defineEmits<{
  'update:modelValue': [view: CollectionViewMode];
}>();

const ALL: { value: CollectionViewMode; label: string; icon: Component }[] = [
  { value: 'cards', label: 'Kortelės', icon: LayoutGrid },
  { value: 'rows', label: 'Eilutės', icon: List },
  { value: 'table', label: 'Lentelė', icon: Table },
  { value: 'preview', label: 'Peržiūra', icon: PanelRight },
];

const options = computed(() =>
  ALL.filter((option) => props.views.includes(option.value)).map((option) => ({
    ...option,
    label: $t(option.label),
  })),
);
</script>
