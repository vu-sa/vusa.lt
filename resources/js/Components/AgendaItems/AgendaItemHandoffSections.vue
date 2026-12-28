<template>
  <div v-if="part === 'from' ? handoff.from : handoff.to.length" data-slot="agenda-item-handoff">
    <OverviewSection v-if="part === 'from' && handoff.from" id="agenda-item-handoff-from" variant="home" content-ruled :title="$t('pending_agenda.previous')" :icon="CornerDownRight" data-testid="agenda-item-handoff-from">
      <CollectionRowList :items="[handoff.from]" frame="panel" :row-hover="() => Boolean(handoff.from?.url)">
        <template #default="{ item }">
          <div :class="['flex flex-wrap items-center justify-between gap-x-4 gap-y-1.5', ROW_PADDING_CLASS]">
            <CollectionPrimaryCell :title="item.institution" title-lines="wrap" :href="item.url ?? undefined" :sub="formatNearDate(item.meeting_date)" class="flex-1 basis-48" />
            <dl class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs">
              <div v-if="decisionStatus(item.decision)" class="flex items-center gap-1.5">
                <dt class="text-muted-foreground">
                  {{ $t('pending_agenda.decision') }}
                </dt>
                <dd><StatusText :status="decisionStatus(item.decision)!" /></dd>
              </div>
              <div v-if="voteStatus(item.student_vote)" class="flex items-center gap-1.5">
                <dt class="text-muted-foreground">
                  {{ $t('pending_agenda.student_vote') }}
                </dt>
                <dd><StatusText :status="voteStatus(item.student_vote)!" /></dd>
              </div>
            </dl>
          </div>
        </template>
      </CollectionRowList>
      <AgendaItemHandoffThread v-if="handoff.from.thread" :thread="handoff.from.thread" :institution="handoff.from.institution" class="mt-5" />
    </OverviewSection>

    <OverviewSection v-else id="agenda-item-handoff-to" variant="home" content-ruled :title="$t('pending_agenda.next')" :icon="CornerUpRight" data-testid="agenda-item-handoff-to">
      <CollectionRowList :items="handoff.to" frame="panel" :item-key="item => item.institution" :row-hover="item => Boolean(item.url)">
        <template #default="{ item }">
          <div :class="['flex flex-wrap items-center justify-between gap-x-4 gap-y-1.5', ROW_PADDING_CLASS]">
            <CollectionPrimaryCell :title="item.institution" title-lines="wrap" :href="item.url ?? undefined" :sub="nextState(item)" class="flex-1 basis-48" />
            <StatusText v-if="decisionStatus(item.decision)" :status="decisionStatus(item.decision)!" class="text-xs" />
          </div>
        </template>
      </CollectionRowList>
      <template v-for="item in handoff.to" :key="item.institution">
        <AgendaItemHandoffThread v-if="item.thread" :thread="item.thread" :institution="item.institution" class="mt-5" />
      </template>
    </OverviewSection>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { CornerDownRight, CornerUpRight } from '@lucide/vue';

import CollectionPrimaryCell from '@/Components/Collection/CollectionPrimaryCell.vue';
import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import { ROW_PADDING_CLASS } from '@/Components/Collection/rowList';
import { OverviewSection, StatusText } from '@/Components/Patterns';
import { useDateFormatter } from '@/Composables/useDateFormatter';
import { agendaItemStatuses, voteStatuses, type StatusPresentation } from '@/Constants/statusIcons';
import type { AgendaItemHandoff } from '@/Types/PendingAgendaItem';

import AgendaItemHandoffThread from './AgendaItemHandoffThread.vue';

/** Where the same question was considered before (`from`), or where it goes next (`to`). */
defineProps<{ handoff: AgendaItemHandoff; part: 'from' | 'to' }>();

const { formatNearDate, formatDate } = useDateFormatter();

const DECISIONS: Record<string, StatusPresentation> = {
  positive: agendaItemStatuses.decision_positive,
  negative: agendaItemStatuses.decision_negative,
  neutral: agendaItemStatuses.neutral_decided,
};
const decisionStatus = (value: string | null): StatusPresentation | undefined => (value ? DECISIONS[value] : undefined);
const voteStatus = (value: string | null): StatusPresentation | undefined => (value ? voteStatuses[value as keyof typeof voteStatuses] : undefined);

const nextState = (item: AgendaItemHandoff['to'][number]) => (item.status === 'listed'
  ? $t('pending_agenda.next_listed', { date: formatDate(item.meeting_date, { format: 'short' }) })
  : [$t(`pending_agenda.next_${item.status}`), item.notified_at && $t('pending_agenda.next_notified', { date: formatNearDate(item.notified_at) })].filter(Boolean).join(' · '));
</script>
