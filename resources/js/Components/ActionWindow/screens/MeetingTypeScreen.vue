<template>
  <ActionWindowScreen
    :title="$t('action_window.meeting.type.title')"
    :subtitle="$t('action_window.meeting.type.subtitle')"
  >
    <ActionChoiceList>
      <ActionChoiceButton
        v-for="option in options"
        :key="option.key"
        :title="option.label"
        :description="option.description"
        :icon="option.icon"
        indicator="check"
        :selected="draft.meeting.type === option.value"
        @click="pick(option.value)"
      />
    </ActionChoiceList>
  </ActionWindowScreen>
</template>

<script setup lang="ts">
import { CircleDashed } from '@lucide/vue';
import { trans as $t, getActiveLanguage } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { meetingTypeIcons } from '@/Components/Meetings/meetingTypeIcons';
import { useActionWindow } from '@/Composables/useActionWindow';
import {
  getMeetingTypeOptions,
  isDateOnlyMeetingType,
  MeetingType,
  type MeetingTypeValue,
} from '@/Types/MeetingType';

import ActionChoiceButton from '../ActionChoiceButton.vue';
import ActionChoiceList from '../ActionChoiceList.vue';
import ActionWindowScreen from '../ActionWindowScreen.vue';

const { current, draft, advance, goTo, isDateLocked, updateMeeting } = useActionWindow();

/**
 * "Gyvas posėdis" and "Nuotolinis posėdis" say everything already; only the
 * two that carry a consequence — a date-only deadline, or no type at all — explain
 * themselves.
 */
const TYPE_DESCRIPTIONS: Record<string, string> = {
  [MeetingType.Email]: 'action_window.meeting.type.email',
  other: 'action_window.meeting.type.other',
};

const options = computed(() =>
  getMeetingTypeOptions(getActiveLanguage() === 'en' ? 'en' : 'lt').map((option) => {
    const descriptionKey = TYPE_DESCRIPTIONS[option.value ?? 'other'];

    return {
      key: option.value ?? 'other',
      value: option.value,
      label: option.label,
      description: descriptionKey ? $t(descriptionKey) : undefined,
      icon: option.value ? meetingTypeIcons[option.value] : CircleDashed,
    };
  }),
);

const pick = (type: MeetingTypeValue) => {
  const wasDateOnly = isDateOnlyMeetingType(draft.meeting.type ?? null);
  updateMeeting({ type });

  // The announcement already fixed when this happens, so there is nothing to ask.
  if (isDateLocked.value) {
    advance('meeting.agenda');
    return;
  }

  // Leaving email behind on the review would otherwise keep its 23:59 deadline marker as
  // if it were a real meeting hour, so ask for one — and carry the return frame so the
  // amendment still lands back on the review rather than walking the rest of the flow.
  if (wasDateOnly && !isDateOnlyMeetingType(type) && draft.meeting.start_time) {
    goTo('meeting.time', { returnTo: current.value.params?.returnTo });
    return;
  }

  advance('meeting.when');
};
</script>
