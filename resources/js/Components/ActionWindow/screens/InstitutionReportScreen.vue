<template>
  <ActionWindowScreen :title="$t('action_window.report.title')" :subtitle="draft.institution?.name">
    <ScreenLoading v-if="isPending" />
    <EmptyState
      plain
      v-else-if="!canRecordMeeting && !canReportActivity"
      :title="$t('action_window.report.none')"
      :icon="CalendarOff"
    />
    <ActionChoiceList v-else>
      <ActionChoiceButton
        v-if="canRecordMeeting"
        :title="$t('action_window.report.meeting.title')"
        :description="$t('action_window.report.meeting.description')"
        :icon="CalendarPlus"
        @click="goTo('meeting.type')"
      />
      <ActionChoiceButton
        v-if="canReportActivity"
        :title="$t('action_window.report.no_meeting.title')"
        :description="$t('action_window.report.no_meeting.description')"
        :icon="CalendarOff"
        @click="goTo('checkin.until')"
      />
    </ActionChoiceList>
  </ActionWindowScreen>
</template>

<script setup lang="ts">
import { CalendarOff, CalendarPlus } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { EmptyState } from '@/Components/Patterns';
import { useActionWindow } from '@/Composables/useActionWindow';
import { useApi } from '@/Composables/useApi';

import ActionChoiceButton from '../ActionChoiceButton.vue';
import ActionChoiceList from '../ActionChoiceList.vue';
import ActionWindowScreen from '../ActionWindowScreen.vue';
import ScreenLoading from '../ScreenLoading.vue';

// The institution is already known (a periodicity task names it), so both answers skip its picker.
const { draft, goTo } = useActionWindow();

const { data, error, isFinished } = useApi<
  Record<string, { recordMeeting?: boolean; reportActivity?: boolean }>
>(route('api.v1.admin.recordAbilities', { type: 'institutions', ids: [draft.institution?.id] }), {
  showErrorToast: false,
});
const isPending = computed(() => !isFinished.value);

// When the check itself fails, offer both and let the server decide on submit.
const abilities = computed(() =>
  error.value
    ? { recordMeeting: true, reportActivity: true }
    : data.value?.[draft.institution?.id ?? ''],
);
const canRecordMeeting = computed(() => abilities.value?.recordMeeting === true);
const canReportActivity = computed(() => abilities.value?.reportActivity === true);
</script>
