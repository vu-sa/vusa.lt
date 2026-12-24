<template>
  <FormPanel :title="$t('Susietas posėdis')" :icon="CalendarClock">
    <div class="flex flex-col gap-3 text-sm">
      <div class="flex items-start justify-between gap-2">
        <a
          :href="route('meetings.show', { meeting: meeting.id })"
          target="_blank"
          rel="noopener noreferrer"
          class="group font-semibold text-foreground hover:text-brand hover:underline"
        >
          {{ titleWords.slice(0, -1).join(' ') }}
          <!-- Keeps the arrow from wrapping onto a line of its own. -->
          <span class="whitespace-nowrap">{{ titleWords.at(-1) }}<ArrowUpRight class="ml-1 inline size-3.5 text-muted-foreground group-hover:text-brand" aria-hidden="true" /></span>
        </a>
        <span v-if="meeting.trashed" class="border border-destructive/30 bg-destructive/10 px-1.5 py-0.5 text-xs font-semibold text-destructive">
          {{ $t('meetings.announce.form_alert_trashed') }}
        </span>
      </div>

      <p v-if="meeting.is_joint" class="text-muted-foreground">
        {{ meeting.institution_name }}
      </p>

      <ul class="list-disc space-y-1 pl-5 marker:text-muted-foreground">
        <li>{{ $tChoice('meetings.announce.agenda_items_count', meeting.agenda_items_count) }}</li>
        <li>{{ $tChoice('meetings.announce.documents_count', meeting.documents_count) }}</li>
      </ul>

      <FormCallout>
        {{ isDraft ? $t('meetings.announce.form_alert_draft') : $t('meetings.announce.form_alert_published') }}
      </FormCallout>
    </div>
  </FormPanel>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { ArrowUpRight, CalendarClock } from '@lucide/vue';

import { meetingRecordTitle } from '@/Components/Meetings/meetingRecordTitle';
import { FormCallout, FormPanel } from '@/Components/Patterns';

export interface CalendarRelatedMeeting {
  id: string;
  start_time: string;
  type: string | null;
  /** "posėdis", "jungtinis posėdis" … */
  title_noun: string;
  is_joint: boolean;
  trashed: boolean;
  agenda_items_count: number;
  /** Documents the event's public page lists. */
  documents_count: number;
  /** Every institution of a joint meeting, comma-separated. */
  institution_name: string | null;
}

/** The meeting this event publicly announces; its date follows the meeting. */
const { meeting } = defineProps<{
  meeting: CalendarRelatedMeeting;
  isDraft: boolean;
}>();

const titleWords = computed(() => meetingRecordTitle({
  ...meeting,
  noun: meeting.title_noun,
  institution: meeting.is_joint ? null : meeting.institution_name,
}).split(' '));
</script>
