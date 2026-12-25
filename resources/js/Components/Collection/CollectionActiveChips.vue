<template>
  <div class="flex min-h-9 min-w-0 items-center gap-2 overflow-x-auto lg:flex-wrap lg:overflow-visible" data-slot="collection-active-chips">
    <ActiveFilterChips :chips="labelled" voice="sentence" class="min-w-0" @remove="id => emit('remove', id)" @clear="emit('clear')">
      <template #remove-icon>
        <X aria-hidden="true" />
      </template>
    </ActiveFilterChips>
  </div>
</template>

<script setup lang="ts">
import { X } from '@lucide/vue';
import { computed } from 'vue';

import ActiveFilterChips from '@/Components/Shared/ActiveFilterChips.vue';
import type { CollectionChip } from '@/Composables/useCollectionSource';
import { capitalize } from '@/Utils/String';

const props = defineProps<{
  chips: CollectionChip[];
}>();

const emit = defineEmits<{
  remove: [id: string];
  clear: [];
}>();

const labelled = computed(() => props.chips.map(chip => ({ id: chip.id, label: capitalize(chip.label) })));
</script>
