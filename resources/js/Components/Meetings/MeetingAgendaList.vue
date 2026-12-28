<template>
  <EmptyState
    v-if="sortedItems.length === 0"
    :title="entityText('none', 'agendaItem')"
    :description="
      canAdd ? $t('meetings.agenda.empty_description') : $t('meetings.agenda.empty_readonly')
    "
    :docs-href="canAdd ? docsHref : undefined"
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
    content-ruled
    :title="$t('Darbotvarkė')"
    :icon="ListOrdered"
    :count="sortedItems.length"
    data-slot="meeting-agenda-list"
  >
    <template v-if="canAdd || canReorder || expandableIds.length > 1" #actions>
      <template v-if="ordering">
        <SectionHeaderAction
          tone="muted"
          :label="$t('common.cancel')"
          :disabled="saving"
          @click="cancelOrder"
        />
        <SectionHeaderAction
          :icon="Save"
          :label="$t('Išsaugoti tvarką')"
          :disabled="saving || !changed"
          @click="saveOrder"
        />
      </template>
      <template v-else>
        <SectionHeaderAction
          v-if="expandableIds.length > 1"
          tone="muted"
          :icon="allOpen ? ChevronsDownUp : ChevronsUpDown"
          :label="$t(allOpen ? 'meetings.agenda.collapse_all' : 'meetings.agenda.expand_all')"
          class="max-sm:hidden"
          data-testid="agenda-toggle-all"
          @click="toggleAll"
        />
        <SectionHeaderAction
          v-if="canReorder && sortedItems.length > 1"
          tone="muted"
          :icon="ArrowDownUp"
          :label="$t('Keisti tvarką')"
          @click="startOrder"
        />
        <SectionHeaderAction
          v-if="canAdd"
          :icon="Plus"
          :label="$t('meetings.agenda.add_items')"
          @click="$emit('add', 'lines')"
        />
      </template>
    </template>

    <component
      :is="rowList"
      v-bind="
        ordering ? { disabled: saving, itemLabel: (item: AgendaListItem) => item.title ?? '' } : {}
      "
      :items="ordering ? draft : sortedItems"
      frame="panel"
      :item-key="(item: AgendaListItem) => item.id"
      @update:items="draft = $event"
    >
      <template #default="{ item, index }">
        <Collapsible :open="!ordering && openIds.has(item.id)" @update:open="toggle(item.id)">
          <div
            :class="[
              'flex items-center gap-1',
              ROW_PADDING_CLASS,
              changedIds?.has(item.id) && LIVE_WASH_CLASS,
            ]"
          >
            <CollectionRow
              :actions="ordering ? [] : rowActions(item)"
              class="flex-1"
              data-slot="agenda-item-row"
              @select="$emit('edit', item)"
            >
              <component
                :is="ordering ? 'div' : Link"
                :href="ordering ? undefined : route('agendaItems.show', item.id)"
                class="group/row flex min-w-0 items-center gap-3 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
              >
                <span
                  data-live-part="badge"
                  :class="[
                    'flex size-7 shrink-0 items-center justify-center text-xs font-semibold tabular-nums',
                    item.is_redacted
                      ? 'bg-muted text-muted-foreground'
                      : getNumberBadgeClass(item as AgendaStatusItem, requiresStudentPerspective),
                  ]"
                >
                  {{ index + 1 }}
                </span>

                <span class="min-w-0 flex-1">
                  <span
                    :class="[
                      'block font-semibold wrap-anywhere text-foreground',
                      !ordering && 'group-hover/row:text-brand',
                    ]"
                    ><span data-live-part="text:title" class="box-decoration-clone">{{
                      item.title
                    }}</span></span
                  >

                  <!-- The dot trails its part, so a wrapped line starts flush with the title. -->
                  <span
                    class="mt-0.5 flex flex-wrap items-center gap-y-1 text-xs text-muted-foreground *:inline-flex *:items-center *:not-last:after:mx-1.5 *:not-last:after:content-['·'] empty:hidden"
                  >
                    <span v-if="!item.is_redacted" data-slot="agenda-status" data-live-part="status"
                      ><StatusText :status="statusOf(item)" class="font-medium"
                    /></span>
                    <!-- A decided item can still lack e.g. template details, which its status does not show. -->
                    <span
                      v-if="missingLabel(item)"
                      data-slot="agenda-missing"
                      data-live-part="missing"
                    >
                      <span class="inline-flex items-center gap-1 font-medium text-status-attention"
                        ><CircleDashed class="size-3.5 shrink-0" aria-hidden="true" />{{
                          missingLabel(item)
                        }}</span
                      >
                    </span>
                    <span v-if="item.is_private">{{ $t('meetings.privacy.internal_only') }}</span>
                    <span v-if="!item.is_redacted && item.brought_by_students">
                      <span class="inline-flex items-center gap-1"
                        ><Users class="size-3.5 shrink-0" aria-hidden="true" />{{
                          $t('Studentų klausimas')
                        }}</span
                      >
                    </span>
                    <span v-if="timeRange(item)" class="tabular-nums" data-live-part="time">{{
                      timeRange(item)
                    }}</span>
                    <span v-if="voteCount(item) > 1"
                      >{{ voteCount(item) }} {{ $t('balsavimai') }}</span
                    >
                    <span v-if="hasDescription(item)" :title="$t('meetings.item.description')">
                      <FileText class="size-3.5" :aria-label="$t('meetings.item.description')" />
                    </span>
                    <span
                      v-if="hasStudentPosition(item)"
                      :title="$t('meetings.item.student_position')"
                    >
                      <MessageSquareQuote
                        class="size-3.5"
                        :aria-label="$t('meetings.item.student_position')"
                      />
                    </span>
                    <span v-if="commentsCount(item)" :title="$t('Komentarai')">
                      <span class="inline-flex items-center gap-1"
                        ><MessageSquare class="size-3.5 shrink-0" aria-hidden="true" /><span
                          class="sr-only"
                          >{{ $t('Komentarai') }}:</span
                        >{{ commentsCount(item) }}</span
                      >
                    </span>
                    <span v-if="hasNotes(item)" :title="$t('Yra pastabų')">
                      <NotebookPen class="size-3.5" :aria-label="$t('Yra pastabų')" />
                    </span>
                  </span>
                </span>
              </component>
            </CollectionRow>
            <CollapsibleTrigger v-if="!ordering && isExpandable(item)" as-child>
              <button
                type="button"
                :class="[inlineIconButtonClass, 'group/toggle shrink-0']"
                :aria-label="`${$t(openIds.has(item.id) ? 'meetings.agenda.hide_details' : 'meetings.agenda.show_details')}: ${item.title ?? ''}`"
                :data-testid="`agenda-row-toggle-${item.id}`"
              >
                <ChevronDown
                  class="size-4 transition-transform group-data-[state=open]/toggle:rotate-180"
                  aria-hidden="true"
                />
              </button>
            </CollapsibleTrigger>
          </div>
          <CollapsibleContent v-if="isExpandable(item)">
            <!-- Lines up under the title; a phone needs the whole width for the choices. -->
            <AgendaItemRowDetails
              :ref="(element) => setDetails(item.id, element)"
              class="px-3 pb-3 sm:pr-5 sm:pb-4 sm:pl-14"
              :item
              :editable="item.can.update && !item.confirmed"
              :requires-student-perspective
              :allowed-types="allowedTypes(item)"
              :queue
              :except
            />
          </CollapsibleContent>
        </Collapsible>
      </template>
    </component>

    <UnsavedLeaveDialog :open="blocked" @stay="stay" @leave="leave" />
  </OverviewSection>
</template>

<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import {
  ArrowDownUp,
  ChevronDown,
  ChevronsDownUp,
  ChevronsUpDown,
  CircleDashed,
  ClipboardPaste,
  FileText,
  ListOrdered,
  MessageSquare,
  MessageSquareQuote,
  NotebookPen,
  Pencil,
  Plus,
  Save,
  Users,
} from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import AgendaItemRowDetails from '@/Components/AgendaItems/AgendaItemRowDetails.vue';
import type { AgendaTemplateSchema } from '@/Components/AgendaItems/agendaTemplates';
import UnsavedLeaveDialog from '@/Components/AgendaItems/UnsavedLeaveDialog.vue';
import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import { ROW_PADDING_CLASS } from '@/Components/Collection/rowList';
import SortableRowList from '@/Components/Collection/SortableRowList.vue';
import {
  missingFieldsLabel,
  type MeetingMissingAction,
} from '@/Components/Meetings/meetingCompletion';
import {
  EmptyState,
  LIVE_WASH_CLASS,
  OverviewSection,
  SectionHeaderAction,
  StatusText,
} from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/Components/ui/collapsible';
import { inlineIconButtonClass } from '@/Components/ui/control';
import { createSaveQueue } from '@/Composables/useAgendaItemAutosave';
import {
  type AgendaItem as AgendaStatusItem,
  getAgendaItemStatus,
  getNumberBadgeClass,
} from '@/Composables/useAgendaItemStyling';
import { useDocsHref } from '@/Composables/useDocsHref';
import { useLiveRowMotion } from '@/Composables/useLiveRowMotion';
import { useSaveBeforeLeaving } from '@/Composables/useSaveBeforeLeaving';
import { agendaItemStatuses } from '@/Constants/statusIcons';
import type { AdminRecordAction } from '@/Types/AdminRecordAction';
import type { AgendaListItem, FullAgendaItem } from '@/Types/MeetingPage';
import { entityText } from '@/Utils/entityText';

const docsHref = useDocsHref('/darbu-eigos/posedzio-fiksavimas');

const props = withDefaults(
  defineProps<{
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
    /** Rows a colleague just changed. */
    changedIds?: ReadonlySet<string>;
    /** The meeting was held, so what is left to record starts open. */
    held?: boolean;
    templateSchemas?: AgendaTemplateSchema[];
    /** Deferred props of the page that saving an item cannot change. */
    except?: string[];
  }>(),
  {
    canAdd: false,
    canReorder: false,
    requiresStudentPerspective: true,
    missingActions: () => [],
    loadingItemId: null,
    changedIds: undefined,
    held: false,
    templateSchemas: () => [],
    except: () => [],
  },
);

useLiveRowMotion(() => props.changedIds);

defineEmits<{
  add: [mode: 'lines' | 'paste'];
  edit: [item: AgendaListItem];
}>();

const sortedItems = computed(() => [...props.agendaItems].sort((a, b) => a.order - b.order));

/** An item without a type already says so in its status. */
const LABELLED_ACTIONS: Array<MeetingMissingAction['type']> = [
  'agenda_item_vote_missing',
  'agenda_item_details_missing',
  'agenda_item_confirmation_missing',
];
const missingLabel = (item: AgendaListItem): string | null => {
  const action = props.missingActions.find(
    (candidate) =>
      LABELLED_ACTIONS.includes(candidate.type) &&
      'agenda_item_id' in candidate &&
      candidate.agenda_item_id === item.id,
  );

  return action ? missingFieldsLabel(action) : null;
};

const statusOf = (item: FullAgendaItem) =>
  agendaItemStatuses[
    getAgendaItemStatus(
      { id: item.id, type: item.type, votes: item.votes },
      props.requiresStudentPerspective,
    )
  ];
const voteCount = (item: AgendaListItem) => (item.is_redacted ? 0 : (item.votes?.length ?? 0));
const commentsCount = (item: AgendaListItem) => (item.is_redacted ? 0 : item.comments_count);
const hasNotes = (item: AgendaListItem) => !item.is_redacted && item.has_notes;
const hasDescription = (item: AgendaListItem) => !item.is_redacted && Boolean(item.description);
const hasStudentPosition = (item: AgendaListItem) =>
  !item.is_redacted && Boolean(item.student_position || item.position_progress?.written);

const timeRange = (item: AgendaListItem) => {
  if (item.is_redacted) return '';
  const start = item.start_time ? String(item.start_time).slice(0, 5) : null;
  const end = item.end_time ? String(item.end_time).slice(0, 5) : null;

  return start && end ? `${start}–${end}` : (start ?? '');
};

// The title opens the record, so editing in place is the row's one action. A confirmed item is edited on its page,
// which asks before the confirmation is taken back.
const rowActions = (item: AgendaListItem): AdminRecordAction[] =>
  item.can?.update
    ? [
        {
          key: 'edit',
          label: $t('common.edit'),
          icon: Pencil,
          role: 'edit',
          primary: true,
          loading: props.loadingItemId === item.id,
          href:
            !item.is_redacted && item.confirmed
              ? route('agendaItems.show', { agendaItem: item.id, action: 'edit' })
              : undefined,
        },
      ]
    : [];

const isExpandable = (item: AgendaListItem): item is FullAgendaItem =>
  !item.is_redacted &&
  (item.type !== 'break' || Boolean(item.description || item.student_position));
const expandableIds = computed(() => sortedItems.value.filter(isExpandable).map(({ id }) => id));
const allowedTypes = (item: FullAgendaItem) =>
  props.templateSchemas.find(({ key }) => key === item.template)?.types;

/** What can be recorded in the row itself. */
const ROW_ACTIONS: Array<MeetingMissingAction['type']> = [
  'agenda_item_type_missing',
  'agenda_item_vote_missing',
];
const firstToRecord = () => {
  const wanted = new Set(
    props.missingActions.flatMap((action) =>
      'agenda_item_id' in action && ROW_ACTIONS.includes(action.type) ? action.agenda_item_id : [],
    ),
  );

  return sortedItems.value.find(
    (item) => isExpandable(item) && item.can.update && wanted.has(item.id),
  )?.id;
};
const openIds = ref(new Set(props.held ? [firstToRecord()].filter((id) => id !== undefined) : []));
const allOpen = computed(() => expandableIds.value.every((id) => openIds.value.has(id)));

type RowDetails = InstanceType<typeof AgendaItemRowDetails>;
const details = new Map<string, RowDetails>();
const setDetails = (id: string, element: unknown) => {
  if (element) details.set(id, element as RowDetails);
  else details.delete(id);
};
const queue = createSaveQueue();
const { blocked, leave, stay } = useSaveBeforeLeaving(() => [...details.values()]);

/** A pending tap is saved before its row goes away; a refused one keeps the row open. */
const close = (id: string, then = () => {}) => {
  const finish = () => {
    openIds.value.delete(id);
    then();
  };
  const row = details.get(id);
  if (row) row.saveThen(finish);
  else finish();
};
const toggle = (id: string) => {
  if (openIds.value.has(id)) close(id);
  else openIds.value.add(id);
};
const toggleAll = () => {
  if (allOpen.value) [...openIds.value].forEach((id) => close(id));
  else openIds.value = new Set(expandableIds.value);
};

const ordering = ref(false);
// Both lists are generic; without the cast the slot's item is unknown.
const rowList = computed(
  () =>
    (ordering.value
      ? SortableRowList
      : CollectionRowList) as typeof CollectionRowList<AgendaListItem>,
);
const saving = ref(false);
const draft = ref<AgendaListItem[]>([]);

const changed = computed(() =>
  draft.value.some((item, index) => item.id !== sortedItems.value[index]?.id),
);

const startOrder = () => {
  const open = [...openIds.value];
  if (open.length) {
    close(open[0]!, startOrder);
    return;
  }
  draft.value = [...sortedItems.value];
  ordering.value = true;
};

const cancelOrder = () => {
  ordering.value = false;
  draft.value = [];
};

const saveOrder = () => {
  saving.value = true;

  router.post(
    route('agendaItems.reorder'),
    {
      meeting_id: props.meetingId,
      agenda_items: draft.value.map((item, index) => ({ id: item.id, order: index + 1 })),
    },
    {
      preserveState: true,
      preserveScroll: true,
      onSuccess: cancelOrder,
      onFinish: () => {
        saving.value = false;
      },
    },
  );
};
</script>
