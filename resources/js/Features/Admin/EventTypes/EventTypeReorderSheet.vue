<template>
  <SheetForm
    v-model:open="open"
    :title="$t('Keisti renginių tipų tvarką')"
    :description="$t('Vilk arba stumk rodyklėmis. Ši tvarka rodoma renginių formoje ir kalendoriaus filtruose.')"
    :dirty="orderChanged"
    :processing="saving"
    :disabled="saving || !orderChanged"
    :save-label="$t('Išsaugoti tvarką')"
    @submit="submit"
  >
    <SortableRowList
      v-model:items="draft"
      frame="box"
      :item-key="item => String(item.id)"
      :item-label="titleOf"
      :disabled="saving"
      data-slot="event-types-reorder"
    >
      <template #default="{ item, index }">
        <p class="flex min-w-0 items-baseline gap-2 py-2.5" :class="{ 'opacity-60': !item.is_active }">
          <span class="w-5 shrink-0 text-right text-xs tabular-nums text-muted-foreground">{{ index + 1 }}</span>
          <span class="truncate font-semibold">{{ titleOf(item) }}</span>
        </p>
      </template>
    </SortableRowList>
  </SheetForm>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';

import SortableRowList from '@/Components/Collection/SortableRowList.vue';
import { SheetForm } from '@/Components/Patterns';
import { getTranslatedValue } from '@/Composables/useTranslatedTitle';

export interface ReorderableEventType {
  id: number | string;
  name: { lt?: string; en?: string } | string;
  is_active: boolean | number;
  sort_order: number;
}

const props = defineProps<{
  eventTypes: ReorderableEventType[];
}>();

const open = defineModel<boolean>('open', { required: true });

const emit = defineEmits<{
  saved: [];
}>();

const draft = ref<ReorderableEventType[]>([]);
const saving = ref(false);

const titleOf = (item: ReorderableEventType): string => getTranslatedValue(item.name, undefined, '—');

const orderChanged = computed(
  () => draft.value.some((item, index) => String(item.id) !== String(props.eventTypes[index]?.id)),
);

watch(open, (isOpen) => {
  if (isOpen) {
    draft.value = [...props.eventTypes];
  }
}, { immediate: true });

function submit(): void {
  if (!orderChanged.value || saving.value) return;

  saving.value = true;
  router.post(
    route('eventTypes.reorder'),
    { event_types: draft.value.map((item, sort_order) => ({ id: Number(item.id), sort_order })) },
    {
      preserveScroll: true,
      onSuccess: () => {
        open.value = false;
        emit('saved');
      },
      onFinish: () => {
        saving.value = false;
      },
    },
  );
}
</script>
