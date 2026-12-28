<template>
  <article class="max-h-(--reka-popover-content-available-height) overflow-y-auto p-4">
    <div class="flex items-center justify-between gap-2">
      <p class="text-xs text-muted-foreground">
        {{ formatRecordDate(meeting.date)
        }}<template v-if="meeting.format">
          · {{ $t(`visak.statistics.formats.${meeting.format}`) }}
        </template>
      </p>
      <span class="flex shrink-0 gap-1"><slot /></span>
    </div>
    <h3 class="text-base font-semibold">
      {{ meeting.institution }}
    </h3>
    <ol class="mt-3 divide-y divide-border">
      <li
        v-for="(item, index) in items"
        :key="index"
        class="flex animate-in items-center gap-3 py-2.5 duration-500 fill-mode-backwards fade-in slide-in-from-left-2 motion-reduce:animate-none"
        :style="{ animationDelay: `${index * 80}ms` }"
      >
        <svg v-if="item.state" viewBox="-7 -7 14 14" class="size-5.5 shrink-0" aria-hidden="true">
          <StateMark :state="item.state" square :size="13" />
        </svg>
        <MessagesSquare
          v-else
          class="size-5.5 shrink-0 p-0.5 text-muted-foreground"
          aria-hidden="true"
        />
        <span class="min-w-0">
          <span v-if="item.title" class="line-clamp-2 text-sm">{{ item.title }}</span>
          <span class="block text-xs text-muted-foreground">{{ item.note }}</span>
        </span>
      </li>
    </ol>
    <Link
      v-if="meeting.id"
      :href="route('meetings.show', meeting.id)"
      class="mt-3 inline-flex items-center text-sm underline underline-offset-4 pointer-coarse:min-h-11"
    >
      {{ $t('visak.statistics.term.meeting.open') }}
    </Link>
  </article>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { MessagesSquare } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, watch } from 'vue';

import type { MarkState } from '@/Components/Statistics/charts/plotTones';
import StateMark from '@/Components/Statistics/charts/StateMark.vue';
import {
  getAgendaItemStatus,
  type AgendaItem,
  type AgendaItemStatus,
} from '@/Composables/useAgendaItemStyling';
import { apiRequest } from '@/Composables/useApi';
import { agendaItemStatuses } from '@/Constants/statuses';
import { formatRecordDate } from '@/Utils/dateTime';

import type { TermMeeting } from './termStory';

/** One meeting's agenda, so the reader knows what a square stands for before seeing hundreds. */
const props = defineProps<{ meeting: TermMeeting; tenantIds: number[] }>();

const SHOWN = 4;
const agenda = ref<Array<AgendaItem & { is_private?: boolean }>>([]);

const stateOf: Partial<Record<AgendaItemStatus, MarkState>> = {
  consensus: 'good',
  student_aligned: 'good',
  mixed: 'mid',
  neutral_decided: 'mid',
  student_misaligned: 'bad',
  no_vote: 'open',
  unset: 'open',
};

/** Until the agenda arrives, or when it can't be read, the votes stand without their titles. */
const items = computed<Array<{ title?: string; state: MarkState | null; note: string }>>(() => {
  const read = agenda.value
    .filter((item) => !item.is_private && item.type !== 'break' && item.type !== 'withdrawn')
    .map((item) => {
      const status = getAgendaItemStatus(item);
      const state = stateOf[status] ?? null;

      return {
        title: item.title,
        state,
        note: $t(
          state ? `visak.statistics.panels.votes.${state}` : agendaItemStatuses[status].label,
        ),
      };
    });

  return read.length > 0
    ? read
    : props.meeting.votes
        .slice(0, SHOWN)
        .map((state) => ({ state, note: $t(`visak.statistics.panels.votes.${state}`) }));
});

watch(
  () => props.meeting.id,
  async (id, _, onCleanup) => {
    agenda.value = [];
    if (!id) {
      return;
    }
    const controller = new AbortController();
    onCleanup(() => controller.abort());
    const { data } = await apiRequest<{ agenda_items?: typeof agenda.value }>(
      route('api.v1.admin.atstovavimas.meetings.agenda', {
        meeting: id,
        institution_id: props.meeting.institutionId,
        tenant_ids: props.tenantIds,
      }),
      { signal: controller.signal },
    ).catch(() => ({ data: null }));
    if (!controller.signal.aborted && Array.isArray(data?.agenda_items)) {
      agenda.value = data.agenda_items;
    }
  },
  { immediate: true },
);
</script>
