<template>
  <MeetingRow
    :href="meetingUrl"
    :date="new Date(meeting.start_time * 1000)"
    :title="institutionName || null"
    :title-href="institutionUrl"
    :questions="meeting.agenda_items_count ?? 0"
    :agreed="meeting.vote_matches ?? 0"
    :decided
  />
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

import MeetingRow from '@/Components/Public/Meetings/MeetingRow.vue';

/** A search hit from the meetings index. */
interface MeetingSearchDocument {
  id: string | number;
  /** Unix timestamp in seconds. */
  start_time: number;
  institution_id?: string | number;
  institution_name_lt?: string;
  institution_name_en?: string;
  agenda_items_count?: number;
  vote_matches?: number;
  vote_mismatches?: number;
  outcome_mixed?: number;
  vote_alignment_status?: 'all_match' | 'mixed' | 'all_mismatch' | 'neutral';
  [key: string]: unknown;
}

const props = defineProps<{
  meeting: MeetingSearchDocument;
}>();

const page = usePage();
const locale = computed(() => page.props.app?.locale || 'lt');
const subdomain = computed(() => (page.props.tenant?.subdomain ? { subdomain: page.props.tenant.subdomain } : {}));

// `neutral` covers bodies without a student position, whose mixed votes say nothing about students.
const decided = computed(() => (props.meeting.vote_alignment_status === 'neutral'
  ? 0
  : (props.meeting.vote_matches ?? 0) + (props.meeting.vote_mismatches ?? 0) + (props.meeting.outcome_mixed ?? 0)));

const institutionName = computed(() => (locale.value === 'en' && props.meeting.institution_name_en)
  || props.meeting.institution_name_lt || props.meeting.institution_name_en || '');

const meetingUrl = computed(() => route('publicMeetings.show', { meeting: props.meeting.id, ...subdomain.value }));

const institutionUrl = computed(() => (props.meeting.institution_id
  ? route('contacts.institution', { institution: props.meeting.institution_id, lang: locale.value, ...subdomain.value })
  : null));
</script>
