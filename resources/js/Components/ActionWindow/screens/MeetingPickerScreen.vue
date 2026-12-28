<template>
  <ActionWindowScreen
    :title="$t('action_window.meeting_picker.title')"
    :subtitle="$t('action_window.meeting_picker.subtitle')"
  >
    <div v-if="isLoading" class="flex flex-col gap-2">
      <Skeleton v-for="n in 3" :key="n" class="h-16 w-full" />
    </div>

    <EmptyState plain v-else-if="meetings.length === 0" :title="emptyTitle" description="">
      <template #icon>
        <CheckCircle2 class="size-10 text-muted-foreground" />
      </template>
    </EmptyState>

    <ActionChoiceList v-else>
      <ActionChoiceButton
        v-for="meeting in meetings"
        :key="meeting.id"
        :title="meeting.institution_name"
        :icon="meeting.completion_status === 'no_items' ? ListX : FileQuestion"
        tone="attention"
        @click="openMeeting(meeting)"
      >
        <template #description>
          {{ dates.fullDay(meeting.start_time) }} · {{ gapLabel(meeting) }}
        </template>
      </ActionChoiceButton>
    </ActionChoiceList>
  </ActionWindowScreen>
</template>

<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { CheckCircle2, FileQuestion, ListX } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, onMounted } from 'vue';

import { EmptyState } from '@/Components/Patterns';
import { Skeleton } from '@/Components/ui/skeleton';
import { useActionWindow } from '@/Composables/useActionWindow';
import { useActionWindowData, type ActionWindowMeeting } from '@/Composables/useActionWindowData';

import ActionChoiceButton from '../ActionChoiceButton.vue';
import ActionChoiceList from '../ActionChoiceList.vue';
import ActionWindowScreen from '../ActionWindowScreen.vue';
import { useWindowDates } from '../useWindowDates';

const { close } = useActionWindow();
const { meetings, isLoading, error, load } = useActionWindowData();

onMounted(load);

const emptyTitle = computed(() =>
  error.value ? $t('action_window.common.error') : $t('action_window.meeting_picker.empty'),
);

const dates = useWindowDates();

const gapLabel = (meeting: ActionWindowMeeting) =>
  meeting.completion_status === 'no_items'
    ? $t('action_window.meeting_picker.missing_agenda')
    : $t('action_window.meeting_picker.missing_decisions');

const openMeeting = (meeting: ActionWindowMeeting) => {
  close();
  router.visit(route('meetings.show', meeting.id));
};
</script>
