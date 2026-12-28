<template>
  <SheetForm
    v-model:open="open"
    :title="$t('Keisti renginių tipų tvarką')"
    :description="
      $t('Vilk arba stumk rodyklėmis. Ši tvarka rodoma renginių formoje ir kalendoriaus filtruose.')
    "
    :dirty="orderChanged"
    :processing="saving"
    :disabled="saving || !orderChanged"
    :save-label="$t('Išsaugoti tvarką')"
    save-voice="sentence"
    @submit="submit"
  >
    <p
      v-if="error"
      role="alert"
      class="mb-3 text-sm text-destructive"
      data-slot="event-types-reorder-error"
    >
      {{ error }}
    </p>
    <SortableRowList
      v-model:items="draft"
      frame="box"
      :item-key="(item) => String(item.id)"
      :item-label="titleOf"
      :disabled="saving"
      data-slot="event-types-reorder"
    >
      <template #default="{ item, index }">
        <p
          class="flex min-w-0 items-baseline gap-2 py-2.5"
          :class="{ 'opacity-60': !item.is_active }"
        >
          <span class="w-5 shrink-0 text-right text-xs text-muted-foreground tabular-nums">{{
            index + 1
          }}</span>
          <span class="truncate font-semibold">{{ titleOf(item) }}</span>
        </p>
      </template>
    </SortableRowList>
  </SheetForm>
</template>

<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, watch } from 'vue';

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
const error = ref<string | null>(null);

const titleOf = (item: ReorderableEventType): string =>
  getTranslatedValue(item.name, undefined, '—');

const orderChanged = computed(() =>
  draft.value.some((item, index) => String(item.id) !== String(props.eventTypes[index]?.id)),
);

watch(
  open,
  (isOpen) => {
    if (isOpen) {
      draft.value = [...props.eventTypes];
      error.value = null;
    }
  },
  { immediate: true },
);

function submit(): void {
  if (!orderChanged.value || saving.value) return;

  saving.value = true;
  error.value = null;
  router.post(
    route('eventTypes.reorder'),
    { ids: draft.value.map((item) => Number(item.id)) },
    {
      preserveScroll: true,
      onSuccess: (page) => {
        // A refused save redirects back with an error flash, which Inertia still counts as success.
        if (page.props.flash?.error) return;
        open.value = false;
        emit('saved');
      },
      onError: (errors) => {
        error.value = errors.ids ?? Object.values(errors)[0] ?? null;
      },
      onFinish: () => {
        saving.value = false;
      },
    },
  );
}
</script>
