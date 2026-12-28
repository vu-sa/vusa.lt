<template>
  <OverviewSection
    v-if="pending.items.length || pending.dismissed?.length"
    content-ruled
    :variant
    :title="$t('pending_agenda.title')"
    :icon="Inbox"
    :count="total ?? pending.items.length"
    data-testid="pending-agenda-section"
  >
    <div>
      <CollectionRowList
        v-if="pending.items.length"
        :items="pending.items"
        :item-key="(item) => item.id"
        frame="panel"
      >
        <template #default="{ item }">
          <CollectionRow
            :actions="actionsFor(item)"
            :class="ROW_PADDING_CLASS"
            @select="(key) => select(key, item)"
          >
            <CollectionPrimaryCell
              :title="item.title"
              title-lines="wrap"
              :href="hrefOf(item)"
              :sub="subLine(item)"
              :sub-lines="3"
            />
          </CollectionRow>
        </template>
      </CollectionRowList>

      <Collapsible v-if="pending.dismissed?.length" v-model:open="showDismissed" class="mt-3">
        <CollapsibleTrigger
          class="flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground pointer-coarse:min-h-11"
          data-testid="pending-agenda-dismissed"
        >
          <ChevronDown
            :class="['size-4 transition-transform', !showDismissed && '-rotate-90']"
            aria-hidden="true"
          />
          {{ $t('pending_agenda.dismissed') }} · {{ pending.dismissed.length }}
        </CollapsibleTrigger>
        <CollapsibleContent class="pt-2">
          <CollectionRowList
            :items="pending.dismissed"
            :item-key="(item) => item.id"
            frame="box"
            :row-muted="() => true"
          >
            <template #default="{ item }">
              <CollectionRow
                :actions="restoreActions"
                :class="ROW_PADDING_CLASS"
                @select="(key) => select(key, item)"
              >
                <CollectionPrimaryCell
                  :title="item.title"
                  title-lines="wrap"
                  :href="hrefOf(item)"
                  :sub="subLine(item)"
                  :sub-lines="3"
                />
              </CollectionRow>
            </template>
          </CollectionRowList>
        </CollapsibleContent>
      </Collapsible>
    </div>
  </OverviewSection>
</template>

<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { CalendarPlus, ChevronDown, ExternalLink, Inbox, ListPlus, Undo2, X } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import CollectionPrimaryCell from '@/Components/Collection/CollectionPrimaryCell.vue';
import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import { ROW_PADDING_CLASS } from '@/Components/Collection/rowList';
import { OverviewSection } from '@/Components/Patterns';
import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/Components/ui/collapsible';
import { useDateFormatter } from '@/Composables/useDateFormatter';
import type { AdminRecordAction } from '@/Types/AdminRecordAction';
import type { PendingAgendaItem } from '@/Types/PendingAgendaItem';

/** Items other bodies accepted, waiting for this body's meeting. */
const props = withDefaults(
  defineProps<{
    pending: { items: PendingAgendaItem[]; dismissed?: PendingAgendaItem[]; can_handle?: boolean };
    variant?: 'default' | 'home';
    /** The body's next meeting, offered as the place to add an item. */
    upcomingMeeting?: { id: string; start_time: string } | null;
    /** Name the receiving body on each row, where the list covers several. */
    showReceiver?: boolean;
    /** All waiting items, where the server sent only the first few. */
    total?: number;
  }>(),
  {
    variant: 'home',
    upcomingMeeting: null,
    total: undefined,
  },
);

const emit = defineEmits<{
  /** Record a new meeting that starts with this item. */
  record: [item: PendingAgendaItem];
}>();

const showDismissed = ref(false);
const { formatNearDate, formatDate } = useDateFormatter();

/** Its page here for those who record this body's meetings, else the original item. */
const hrefOf = (item: PendingAgendaItem) =>
  item.can_handle
    ? route('institutions.pendingAgendaItems.show', {
        institution: item.receiver.id,
        agendaItem: item.id,
      })
    : (item.url ?? undefined);

const subLine = (item: PendingAgendaItem) =>
  [
    item.origin.name,
    formatNearDate(item.confirmed_at),
    ...(props.showReceiver ? [`→ ${item.receiver.name}`] : []),
    ...(item.thread?.comments_count
      ? [`${$t('pending_agenda.thread')} ${item.thread.comments_count}`]
      : []),
  ].join(' · ');

const restoreActions = computed<AdminRecordAction[]>(() => [
  { key: 'restore', label: $t('pending_agenda.restore'), icon: Undo2, primary: true },
]);

const actionsFor = (item: PendingAgendaItem): AdminRecordAction[] => [
  ...(props.pending.can_handle
    ? [
        ...(props.upcomingMeeting
          ? [
              {
                key: 'add',
                label: $t('pending_agenda.add_to_meeting', {
                  date: formatDate(props.upcomingMeeting.start_time, { format: 'short' }),
                }),
                icon: ListPlus,
                primary: true,
                href: route('meetings.show', {
                  meeting: props.upcomingMeeting.id,
                  action: 'add',
                  pending: item.id,
                }),
              },
            ]
          : []),
        {
          key: 'record',
          label: $t('pending_agenda.record'),
          icon: CalendarPlus,
          primary: !props.upcomingMeeting,
        },
      ]
    : []),
  ...(item.url
    ? [
        {
          key: 'origin',
          group: 'view' as const,
          label: $t('pending_agenda.open_origin'),
          icon: ExternalLink,
          href: item.url,
        },
      ]
    : []),
  ...(props.pending.can_handle
    ? [{ key: 'dismiss', group: 'change' as const, label: $t('pending_agenda.dismiss'), icon: X }]
    : []),
];

const select = (key: string, item: PendingAgendaItem) => {
  const parameters = { institution: item.receiver.id, agendaItem: item.id };
  const options = { preserveScroll: true, only: ['pendingAgendaItems', 'flash'] };

  if (key === 'record') emit('record', item);
  if (key === 'dismiss')
    router.post(route('institutions.pendingAgendaItems.dismiss', parameters), {}, options);
  if (key === 'restore')
    router.delete(route('institutions.pendingAgendaItems.restore', parameters), options);
};
</script>
