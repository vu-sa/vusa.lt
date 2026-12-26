<template>
  <EmptyState
    v-if="sortedItems.length === 0"
    :icon="ListOrdered"
    :title="entityText('none', 'agendaItem')"
    :description="canAdd ? $t('meetings.agenda.empty_description') : $t('meetings.agenda.empty_readonly')"
    :plain="tabbed"
    :class="tabbed && [ATTACH_TO_RECORD_TABS_CLASS, 'border-x border-b border-border u-panel-ground']"
  >
    <template v-if="canAdd" #default>
      <!-- Outline: the record header already holds the one brand action. -->
      <Button variant="outline" voice="sentence" @click="$emit('add', 'paste')">
        <ClipboardPaste class="size-4" />
        {{ $t('meetings.agenda.paste_agenda') }}
      </Button>
      <Button variant="outline" voice="sentence" @click="$emit('add', 'lines')">
        <Plus class="size-4" />
        {{ $t('meetings.agenda.add_one_by_one') }}
      </Button>
    </template>
  </EmptyState>

  <OverviewSection
    v-else
    variant="home"
    :title="$t('Darbotvarkė')"
    :icon="ListOrdered"
    :count="sortedItems.length"
    data-slot="meeting-agenda-list"
  >
    <template v-if="canAdd || canReorder" #actions>
      <template v-if="ordering">
        <SectionHeaderAction tone="muted" :label="$t('common.cancel')" :disabled="saving" @click="cancelOrder" />
        <SectionHeaderAction :icon="Save" :label="$t('Išsaugoti tvarką')" :disabled="saving || !changed" @click="saveOrder" />
      </template>
      <template v-else>
        <SectionHeaderAction v-if="canReorder && sortedItems.length > 1" tone="muted" :icon="ArrowDownUp" :label="$t('Keisti tvarką')" @click="startOrder" />
        <SectionHeaderAction v-if="canAdd" :icon="Plus" :label="$t('meetings.agenda.add_items')" @click="$emit('add', 'lines')" />
      </template>
    </template>

    <component
      :is="ordering ? SortableRowList : CollectionRowList"
      v-bind="ordering ? { disabled: saving, itemLabel: (item: AgendaListItem) => item.title ?? '' } : {}"
      :items="ordering ? draft : sortedItems"
      frame="attached"
      :item-key="(item: AgendaListItem) => item.id"
      @update:items="draft = $event"
    >
      <template #default="{ item, index }">
        <CollectionRow :actions="ordering ? [] : rowActions(item)" :class="[ROW_PADDING_CLASS, changedIds?.has((item as AgendaListItem).id) && LIVE_WASH_CLASS]" data-slot="agenda-item-row" @select="$emit('edit', item)">
          <component
            :is="ordering ? 'div' : Link"
            :href="ordering ? undefined : route('agendaItems.show', item.id)"
            class="group/row flex min-w-0 items-center gap-3 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
          >
            <span
              data-live-part="badge"
              :class="[
                'flex size-7 shrink-0 items-center justify-center text-xs font-semibold tabular-nums',
                item.is_redacted ? 'bg-muted text-muted-foreground' : getNumberBadgeClass(item as AgendaStatusItem, requiresStudentPerspective),
              ]"
            >
              {{ index + 1 }}
            </span>

            <span class="min-w-0 flex-1">
              <span :class="['block font-semibold wrap-anywhere text-foreground', !ordering && 'group-hover/row:text-brand']"><span data-live-part="text:title" class="box-decoration-clone">{{ item.title }}</span></span>

              <!-- The dot trails its part, so a wrapped line starts flush with the title. -->
              <span
                class="mt-0.5 flex flex-wrap items-center gap-y-1 text-xs text-muted-foreground empty:hidden *:inline-flex *:items-center *:not-last:after:mx-1.5 *:not-last:after:content-['·']"
              >
                <span v-if="!item.is_redacted" data-slot="agenda-status" data-live-part="status"><StatusText :status="statusOf(item)" class="font-medium" /></span>
                <!-- A decided item can still lack e.g. the benefit to students, which its status does not show. -->
                <span v-if="missingLabel(item)" data-slot="agenda-missing" data-live-part="missing">
                  <span class="inline-flex items-center gap-1 font-medium text-status-attention"><CircleDashed class="size-3.5 shrink-0" aria-hidden="true" />{{ missingLabel(item) }}</span>
                </span>
                <span v-if="item.is_private">{{ $t('meetings.privacy.internal_only') }}</span>
                <span v-if="!item.is_redacted && item.brought_by_students">
                  <span class="inline-flex items-center gap-1"><Users class="size-3.5 shrink-0" aria-hidden="true" />{{ $t('Studentų klausimas') }}</span>
                </span>
                <span v-if="timeRange(item)" class="tabular-nums" data-live-part="time">{{ timeRange(item) }}</span>
                <span v-if="voteCount(item) > 1">{{ voteCount(item) }} {{ $t('balsavimai') }}</span>
                <span v-if="hasDescription(item)" :title="$t('Yra aprašymas')">
                  <FileText class="size-3.5" :aria-label="$t('Yra aprašymas')" />
                </span>
                <span v-if="hasStudentPosition(item)" :title="$t('Yra studentų pozicija')">
                  <MessageSquareQuote class="size-3.5" :aria-label="$t('Yra studentų pozicija')" />
                </span>
                <span v-if="commentsCount(item)" :title="$t('Komentarai')">
                  <span class="inline-flex items-center gap-1"><MessageSquare class="size-3.5 shrink-0" aria-hidden="true" /><span class="sr-only">{{ $t('Komentarai') }}:</span>{{ commentsCount(item) }}</span>
                </span>
                <span v-if="hasNotes(item)" :title="$t('Yra pastabų')">
                  <NotebookPen class="size-3.5" :aria-label="$t('Yra pastabų')" />
                </span>
              </span>
            </span>
          </component>
        </CollectionRow>
      </template>
    </component>
  </OverviewSection>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { ArrowDownUp, CircleDashed, ClipboardPaste, FileText, ListOrdered, MessageSquare, MessageSquareQuote, NotebookPen, Pencil, Plus, Save, Users } from '@lucide/vue';

import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import SortableRowList from '@/Components/Collection/SortableRowList.vue';
import { ROW_PADDING_CLASS } from '@/Components/Collection/rowList';
import { missingFieldsLabel, type MeetingMissingAction } from '@/Components/Meetings/meetingCompletion';
import { EmptyState, LIVE_WASH_CLASS, OverviewSection, SectionHeaderAction, StatusText } from '@/Components/Patterns';
import { ATTACH_TO_RECORD_TABS_CLASS } from '@/Components/Patterns/sectionSpacing';
import { Button } from '@/Components/ui/button';
import { agendaItemStatuses } from '@/Constants/statusIcons';
import {
  type AgendaItem as AgendaStatusItem,
  getAgendaItemStatus,
  getNumberBadgeClass,
} from '@/Composables/useAgendaItemStyling';
import { useLiveRowMotion } from '@/Composables/useLiveRowMotion';
import type { AdminRecordAction } from '@/Types/AdminRecordAction';
import { entityText } from '@/Utils/entityText';

interface RedactedAgendaListItem {
  id: string;
  order: number;
  title: string;
  is_private: true;
  is_redacted: true;
  can: { update: boolean; delete: boolean };
}

interface FullAgendaListItem {
  id: string;
  order: number;
  title: string | null;
  is_private: boolean;
  is_redacted?: never;
  type: string | null;
  brought_by_students: boolean;
  start_time: string | null;
  end_time: string | null;
  votes: AgendaStatusItem['votes'];
  comments_count: number;
  has_notes: boolean;
  has_description?: boolean;
  has_student_position?: boolean;
  can: { update: boolean; delete: boolean };
}

type AgendaListItem = RedactedAgendaListItem | FullAgendaListItem;

const props = withDefaults(defineProps<{
  agendaItems: AgendaListItem[];
  meetingId: string;
  canAdd?: boolean;
  canReorder?: boolean;
  /** False for VU SA's own bodies — a recorded decision alone means discussed. */
  requiresStudentPerspective?: boolean;
  /** What items still need, for those the viewer may fill in. */
  missingActions?: MeetingMissingAction[];
  /** The item whose edit sheet is loading. */
  loadingItemId?: string | null;
  /** An empty agenda hangs from the record's tabs; without tabs it is a box of its own. */
  tabbed?: boolean;
  /** Rows a colleague just changed. */
  changedIds?: ReadonlySet<string>;
}>(), {
  canAdd: false,
  canReorder: false,
  requiresStudentPerspective: true,
  missingActions: () => [],
  loadingItemId: null,
  tabbed: false,
  changedIds: undefined,
});

useLiveRowMotion(() => props.changedIds);

defineEmits<{
  add: [mode: 'lines' | 'paste'];
  edit: [item: AgendaListItem];
}>();

const sortedItems = computed(() => [...props.agendaItems].sort((a, b) => a.order - b.order));

/** An item without a type already says so in its status. */
const LABELLED_ACTIONS: Array<MeetingMissingAction['type']> = ['agenda_item_vote_missing', 'agenda_item_details_missing', 'agenda_item_confirmation_missing'];
const missingLabel = (item: AgendaListItem): string | null => {
  const action = props.missingActions.find(candidate => LABELLED_ACTIONS.includes(candidate.type) && 'agenda_item_id' in candidate && candidate.agenda_item_id === item.id);

  return action ? missingFieldsLabel(action) : null;
};

const statusOf = (item: FullAgendaListItem) =>
  agendaItemStatuses[getAgendaItemStatus({ id: item.id, type: item.type, votes: item.votes }, props.requiresStudentPerspective)];
const voteCount = (item: AgendaListItem) => item.is_redacted ? 0 : (item.votes?.length ?? 0);
const commentsCount = (item: AgendaListItem) => item.is_redacted ? 0 : item.comments_count;
const hasNotes = (item: AgendaListItem) => !item.is_redacted && item.has_notes;
const hasDescription = (item: AgendaListItem) => !item.is_redacted && Boolean(item.has_description);
const hasStudentPosition = (item: AgendaListItem) => !item.is_redacted && Boolean(item.has_student_position);

const timeRange = (item: AgendaListItem) => {
  if (item.is_redacted) return '';
  const start = item.start_time ? String(item.start_time).slice(0, 5) : null;
  const end = item.end_time ? String(item.end_time).slice(0, 5) : null;

  return start && end ? `${start}–${end}` : (start ?? '');
};

// The title opens the record, so editing in place is the row's one action.
const rowActions = (item: AgendaListItem): AdminRecordAction[] => item.can?.update
  ? [{ key: 'edit', label: $t('common.edit'), icon: Pencil, role: 'edit', primary: true, loading: props.loadingItemId === item.id }]
  : [];

const ordering = ref(false);
const saving = ref(false);
const draft = ref<AgendaListItem[]>([]);

const changed = computed(() => draft.value.some((item, index) => item.id !== sortedItems.value[index]?.id));

const startOrder = () => {
  draft.value = [...sortedItems.value];
  ordering.value = true;
};

const cancelOrder = () => {
  ordering.value = false;
  draft.value = [];
};

const saveOrder = () => {
  saving.value = true;

  router.post(route('agendaItems.reorder'), {
    meeting_id: props.meetingId,
    agenda_items: draft.value.map((item, index) => ({ id: item.id, order: index + 1 })),
  }, {
    preserveState: true,
    preserveScroll: true,
    onSuccess: cancelOrder,
    onFinish: () => {
      saving.value = false;
    },
  });
};
</script>
