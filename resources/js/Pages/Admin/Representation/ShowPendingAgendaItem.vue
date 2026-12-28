<template>
  <RecordPage
    :title="item.title"
    title-voice="sentence"
    :entity-type="ModelEnum.AGENDA_ITEM"
    :primary-action
    :overflow-actions
    @action="handleAction"
  >
    <template #subtitle>
      <Link :href="route('institutions.show', institution.id)" class="relative text-foreground underline decoration-foreground/40 underline-offset-4 before:absolute before:-inset-y-3 before:inset-x-0 hover:decoration-foreground">
        {{ institution.name }}
      </Link>
    </template>

    <template v-if="item.status === 'revising'" #alert>
      <RecordAlert :title="$t('pending_agenda.revising_title')" data-testid="pending-item-revising">
        {{ $t('pending_agenda.revising_body') }}
      </RecordAlert>
    </template>

    <div class="max-w-4xl space-y-10">
      <AgendaItemJourney :here :handoff="{ from: { ...item.from, student_position: [] }, to: [] }" :open-thread />

      <OverviewSection v-if="item.from.student_position.length" variant="home" :title="$t('meetings.item.student_position')" :icon="MessageSquareQuote" data-testid="pending-item-position">
        <AgendaItemSharedPosition :position="item.from.student_position" />
      </OverviewSection>

      <OverviewSection v-if="facts.length" variant="home" :title="item.template_schema!.label" :icon="ClipboardList" data-testid="pending-item-facts">
        <dl class="divide-y divide-border text-sm">
          <div v-for="fact in facts" :key="fact.key" class="grid grid-cols-[8rem_1fr] gap-x-4 py-3 sm:grid-cols-[10rem_1fr]">
            <dt class="text-muted-foreground">
              {{ fact.label }}
            </dt>
            <dd class="min-w-0 font-medium text-foreground wrap-anywhere">
              {{ fact.value }}
            </dd>
          </div>
        </dl>
      </OverviewSection>
    </div>
  </RecordPage>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { CalendarPlus, ClipboardList, ListPlus, MessageSquareQuote, Undo2, X } from '@lucide/vue';

import AgendaItemJourney from '@/Components/AgendaItems/AgendaItemJourney.vue';
import AgendaItemSharedPosition from '@/Components/AgendaItems/AgendaItemSharedPosition.vue';
import { optionLabel } from '@/Components/AgendaItems/agendaTemplates';
import { useJourneyDate } from '@/Components/AgendaItems/journey';
import RecordPage, { type RecordAction } from '@/Components/Layouts/RecordPage.vue';
import { OverviewSection, RecordAlert } from '@/Components/Patterns';
import { useActionWindow } from '@/Composables/useActionWindow';
import { useDateFormatter } from '@/Composables/useDateFormatter';
import { agendaHandoffStatuses } from '@/Constants/statusIcons';
import type { AgendaTemplateData, AgendaTemplateSchema } from '@/Types/AgendaTemplate';
import { InstitutionScope, ModelEnum } from '@/Types/enums';
import type { HandoffSource } from '@/Types/PendingAgendaItem';

/** An item another institution passed on, until a meeting here considers it. */
const props = defineProps<{
  item: {
    id: string;
    status: 'waiting' | 'dismissed' | 'revising';
    title: string;
    template_schema: AgendaTemplateSchema | null;
    template_data: AgendaTemplateData;
    notified_at: string | null;
    from: HandoffSource;
  };
  institution: { id: string; name: string; governance_scope: InstitutionScope };
  upcomingMeeting: { id: string; start_time: string } | null;
}>();

const actionWindow = useActionWindow();
const { formatDate } = useDateFormatter();
const journeyDate = useJourneyDate();

const here = computed(() => ({
  institution: props.institution.name,
  // While it is revised, the sender's step says so.
  status: props.item.status === 'revising' ? undefined : agendaHandoffStatuses[props.item.status],
  detail: props.item.status === 'waiting' && props.item.notified_at
    ? $t('pending_agenda.next_notified', { date: journeyDate(props.item.notified_at) })
    : null,
}));
const openThread = Number(new URL(usePage().url, 'http://localhost').searchParams.get('thread')) || null;

const facts = computed(() => (props.item.template_schema?.fields ?? []).flatMap((field) => {
  const value = props.item.template_data[field.key];

  return value ? [{ key: field.key, label: field.label, value: field.kind === 'select' ? optionLabel(field, value) ?? value : value }] : [];
}));

const record: RecordAction = { key: 'record', label: $t('pending_agenda.record'), icon: CalendarPlus };
const primaryAction = computed<RecordAction | undefined>(() => {
  if (props.item.status === 'dismissed') return { key: 'restore', label: $t('pending_agenda.restore'), icon: Undo2 };
  if (props.item.status === 'revising') return undefined;

  return props.upcomingMeeting
    ? {
        key: 'add',
        label: $t('pending_agenda.add_to_meeting', { date: formatDate(props.upcomingMeeting.start_time, { format: 'short' }) }),
        icon: ListPlus,
        href: route('meetings.show', { meeting: props.upcomingMeeting.id, action: 'add', pending: props.item.id }),
      }
    : record;
});
const overflowActions = computed<RecordAction[]>(() => (props.item.status === 'waiting'
  ? [
      ...(props.upcomingMeeting ? [{ ...record, group: 'work' as const }] : []),
      { key: 'dismiss', group: 'change' as const, label: $t('pending_agenda.dismiss'), icon: X },
    ]
  : []));

const handleAction = (key: string) => {
  const parameters = { institution: props.institution.id, agendaItem: props.item.id };

  if (key === 'record') {
    actionWindow.open({
      flow: 'meeting.create',
      pendingItemId: props.item.id,
      institution: { id: props.institution.id, name: props.institution.name, isInternal: props.institution.governance_scope === InstitutionScope.Vusa },
    });
  }
  if (key === 'dismiss') router.post(route('institutions.pendingAgendaItems.dismiss', parameters), {}, { preserveScroll: true });
  if (key === 'restore') router.delete(route('institutions.pendingAgendaItems.restore', parameters), { preserveScroll: true });
};
</script>
