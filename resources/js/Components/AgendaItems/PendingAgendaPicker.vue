<template>
  <section v-if="available.length" data-slot="pending-agenda-picker">
    <header class="mb-2 flex items-center justify-between gap-3">
      <h3 class="text-sm font-semibold text-foreground">
        {{ $t('pending_agenda.title') }} · {{ available.length }}
      </h3>
      <SectionHeaderAction
        v-if="available.length > 1"
        :label="$t('pending_agenda.add_all')"
        data-testid="pending-agenda-add-all"
        @click="add(available)"
      />
    </header>
    <ul :class="rowListClass('box')">
      <li v-for="item in available" :key="item.id">
        <button
          type="button"
          :class="[ROW_LINK_CLASS, 'hover:bg-foreground/[0.05]']"
          data-testid="pending-agenda-add"
          @click="add([item])"
        >
          <Plus class="size-4 shrink-0 self-center text-brand" aria-hidden="true" />
          <span class="min-w-0 flex-1">
            <span class="sr-only">{{ $t('common.add') }}: </span>
            <span class="block text-sm font-medium text-foreground">{{ item.title }}</span>
            <span :class="[ROW_SUB_CLASS, 'mt-0.5 block']"
              >{{ item.origin.name }} · {{ formatNearDate(item.confirmed_at) }}</span
            >
          </span>
        </button>
      </li>
    </ul>
  </section>
</template>

<script setup lang="ts">
import { Plus } from '@lucide/vue';
import { computed } from 'vue';

import { ROW_LINK_CLASS, ROW_SUB_CLASS, rowListClass } from '@/Components/Collection/rowList';
import { SectionHeaderAction } from '@/Components/Patterns';
import { useDateFormatter } from '@/Composables/useDateFormatter';
import type { PendingAgendaItem, PendingAgendaItems } from '@/Types/PendingAgendaItem';

import { agendaRowFromPending, type TemplatedAgendaRow } from './templatedAgendaRows';

/** Items another body passed on: a tap turns one into a filled row, and removing the row brings it back here. */
const props = defineProps<{
  pending: PendingAgendaItems;
}>();

const rows = defineModel<TemplatedAgendaRow[]>({ required: true });

const { formatNearDate } = useDateFormatter();

const available = computed(() => {
  const taken = new Set(
    rows.value.map((row) => (row.kind === 'template' ? row.originItemId : undefined)),
  );
  return props.pending.items.filter((item) => !taken.has(item.id));
});

const add = (items: PendingAgendaItem[]) => {
  rows.value = [
    ...rows.value,
    ...items.flatMap((item) => {
      const schema = props.pending.schemas.find((candidate) => candidate.key === item.template);
      return schema ? [agendaRowFromPending(schema, item)] : [];
    }),
  ];
};
</script>
