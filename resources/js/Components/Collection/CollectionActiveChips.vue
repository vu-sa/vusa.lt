<template>
  <div
    class="flex min-h-9 min-w-0 flex-wrap items-center gap-2"
    data-slot="collection-active-chips"
  >
    <ActiveFilterChips
      :chips="labelled"
      voice="sentence"
      class="min-w-0"
      @remove="(id) => emit('remove', id)"
      @clear="emit('clear')"
    >
      <template #icon="{ chip }">
        <EntityTypeMark
          v-if="entityTypes.get(chip.id)"
          :type="entityTypes.get(chip.id)!"
          plain
          icon-only
        />
      </template>
      <template #remove-icon>
        <X aria-hidden="true" />
      </template>
    </ActiveFilterChips>
  </div>
</template>

<script setup lang="ts">
import { X } from '@lucide/vue';
import { computed } from 'vue';

import EntityTypeMark from '@/Components/Patterns/EntityTypeMark.vue';
import ActiveFilterChips from '@/Components/Shared/ActiveFilterChips.vue';
import type { CollectionChip } from '@/Composables/useCollectionSource';
import { ModelEnum } from '@/Types/enums';
import { capitalize } from '@/Utils/String';

const props = defineProps<{
  chips: CollectionChip[];
}>();

const emit = defineEmits<{
  remove: [id: string];
  clear: [];
}>();

const facetTypes: Readonly<Partial<Record<string, ModelEnum>>> = {
  tenant: ModelEnum.TENANT,
  'tenant.id': ModelEnum.TENANT,
  tenant_id: ModelEnum.TENANT,
  tenant_name: ModelEnum.TENANT,
  tenant_shortname: ModelEnum.TENANT,
  tenant_shortnames: ModelEnum.TENANT,
  institution_ids: ModelEnum.INSTITUTION,
  institution_type_title: ModelEnum.INSTITUTION_TYPE,
  duty_type_id: ModelEnum.DUTY_TYPE,
  current_duty_names: ModelEnum.DUTY,
  event_type_id: ModelEnum.EVENT_TYPE,
};

const entityTypes = computed(
  () =>
    new Map(
      props.chips.flatMap(({ id, facet }) => {
        const type = facet && (facet.entityType ?? facetTypes[facet.field]);
        return type ? [[id, type] as const] : [];
      }),
    ),
);

const labelled = computed(() =>
  props.chips.map(({ id, label, facet }) => ({
    id,
    label: capitalize(label),
    ...(facet && entityTypes.value.has(id)
      ? { facetLabel: capitalize(facet.label), value: facet.value }
      : {}),
  })),
);
</script>
