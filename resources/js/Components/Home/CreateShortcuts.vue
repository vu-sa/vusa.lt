<template>
  <OverviewSection
    v-if="shortcuts.length > 0"
    :title="$t('home.create_title')"
    variant="editorial"
    content-ruled
    data-slot="create-shortcuts"
    data-tour="quick-actions"
  >
    <HomeTileGrid :items="shortcuts" shortcuts />
  </OverviewSection>
</template>

<script setup lang="ts">
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { CalendarOff, CalendarPlus, LifeBuoy, Plus, ShoppingBasket } from '@lucide/vue';
import { computed, type Component } from 'vue';

import { flowForScreen } from '@/Components/CommandPalette/useCommandActions';
import OverviewSection from '@/Components/Patterns/OverviewSection.vue';
import { formatReservationPeriod } from '@/Components/Reservations/reservationPeriod';
import type { ReservationCartSummary } from '@/Components/Reservations/types';
import { useActionWindow } from '@/Composables/useActionWindow';
import { useAdminNavigation, type AdminWorkspace } from '@/Composables/useAdminNavigation';
import { getEntityTypeDefinition } from '@/Constants/entityTypes';

import HomeTileGrid, { type HomeTile } from './HomeTileGrid.vue';

const props = withDefaults(defineProps<{
  limit?: number;
  /** A started reservation: it replaces "Nauja rezervacija" and leads the list. */
  reservationDraft?: ReservationCartSummary | null;
}>(), {
  limit: 4,
  reservationDraft: null,
});

type WorkspaceCreateAction = AdminWorkspace['createActions'][number];

interface CatalogShortcut {
  id: string;
  workspaceKey: string;
  action: WorkspaceCreateAction;
}

const RECORD_MEETING = 'create-new_meeting';
const NO_MEETING = 'create-no_meeting';
const NEW_RESERVATION = 'create-new_reservation';
const NEW_SUPPORT_REQUEST = 'create-new_support_request';

/** Home-only wording overrides; Command Palette and ActionWindow keep the catalog labels. */
const HOME_LABEL_KEYS: Record<string, string> = {
  [RECORD_MEETING]: 'home.shortcuts.new_meeting',
  [NO_MEETING]: 'home.shortcuts.no_meeting',
  'create-new_problem': 'home.shortcuts.new_problem',
  [NEW_RESERVATION]: 'home.shortcuts.new_reservation',
  [NEW_SUPPORT_REQUEST]: 'home.shortcuts.new_support_request',
};

const HOME_ICONS: Record<string, Component> = {
  [RECORD_MEETING]: CalendarPlus,
  [NO_MEETING]: CalendarOff,
  [NEW_SUPPORT_REQUEST]: LifeBuoy,
};

const { workspaces } = useAdminNavigation();
const actionWindow = useActionWindow();

/** What we want people to do most often comes first; the two meeting answers share one row. */
const PRIORITY = [RECORD_MEETING, NO_MEETING, 'create-new_problem', NEW_RESERVATION, NEW_SUPPORT_REQUEST];

const toShortcut = (entry: CatalogShortcut, leading = false): HomeTile => {
  const { id, action } = entry;
  const labelKey = HOME_LABEL_KEYS[id];
  const entityIcon = action.entityType ? getEntityTypeDefinition(action.entityType)?.icon : undefined;
  const target = action.target as WorkspaceCreateAction['target'] & { routeParams?: Record<string, string> };

  return {
    id,
    label: labelKey ? $t(labelKey) : $t(action.label),
    icon: HOME_ICONS[id] ?? entityIcon ?? Plus,
    href: target.kind === 'route' ? route(target.routeName, target.routeParams) : undefined,
    action: target.kind === 'screen' ? () => actionWindow.open({ flow: flowForScreen[target.screen] }) : undefined,
    leading,
  };
};

const finishReservation = computed<HomeTile | null>(() => {
  const draft = props.reservationDraft;

  if (!draft) {
    return null;
  }

  const items = draft.count > 0 ? $tChoice('reservations.cart.items', draft.count, { count: String(draft.count) }) : null;
  const period = draft.start_time && draft.end_time ? formatReservationPeriod(draft.start_time, draft.end_time) : null;

  return {
    id: 'finish-reservation',
    label: $t('reservations.cart.finish'),
    icon: ShoppingBasket,
    href: route('reservations.create'),
    detail: [draft.name, items, period].filter(Boolean).join(' · '),
    leading: true,
  };
});

const shortcuts = computed<HomeTile[]>(() => {
  // Read workspace shortcuts rather than commandActions: the palette marks every create action with `+`
  // and moves non-record actions (`no_meeting`, `duty_update`) out of `create`, while Home keeps all
  // workspace shortcuts with their entity icons and excludes palette-only entries.
  const permitted: CatalogShortcut[] = workspaces.value
    .flatMap(workspace => workspace.createActions.map(action => ({
      id: `create-${action.key}`,
      workspaceKey: workspace.key,
      action,
    })))
    .filter(entry => !(finishReservation.value && entry.id === NEW_RESERVATION));

  const recordMeeting = permitted.find(entry => entry.id === RECORD_MEETING);
  const noMeeting = permitted.find(entry => entry.id === NO_MEETING);
  const pairMeetings = Boolean(recordMeeting && noMeeting);

  const prioritized = PRIORITY.flatMap(id => permitted.filter(entry => entry.id === id));
  const rest = permitted.filter(entry => !PRIORITY.includes(entry.id));
  const coveredWorkspaces = new Set(prioritized.map(entry => entry.workspaceKey));
  const firstPerWorkspace = rest.filter((entry, index) =>
    !coveredWorkspaces.has(entry.workspaceKey)
    && rest.findIndex(candidate => candidate.workspaceKey === entry.workspaceKey) === index);
  const selectedIds = new Set([...prioritized, ...firstPerWorkspace].map(entry => entry.id));

  const orderedEntries = [
    ...prioritized,
    ...firstPerWorkspace,
    ...rest.filter(entry => !selectedIds.has(entry.id)),
  ];

  // The two meeting choices count as one slot so both remain available alongside support.
  const draft = finishReservation.value;
  const slots = props.limit - (draft ? 1 : 0);
  const limit = slots > 0 && pairMeetings ? props.limit + 1 : props.limit;
  const actions = orderedEntries.map(entry => toShortcut(entry, !draft && entry.id === RECORD_MEETING));

  return (draft ? [draft, ...actions] : actions).slice(0, limit);
});
</script>
