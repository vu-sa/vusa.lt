<template>
  <ActionWindowScreen
    :title="$t('action_window.meeting.review.title')"
    :subtitle="$t('action_window.meeting.review.subtitle')"
  >
    <div
      v-if="errorMessage"
      role="alert"
      class="mb-4 flex items-start gap-3 border border-status-danger-border bg-status-danger-surface p-3 text-sm text-status-danger"
    >
      <TriangleAlert class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
      <span>{{ errorMessage }}</span>
    </div>

    <dl class="divide-y divide-border border-y border-border">
      <ReviewRow
        :label="$t('action_window.meeting.review.institution')"
        :value="draft.institution?.name"
        :editable="isOnStack('meeting.institution')"
        @edit="editFromHere('meeting.institution')"
      />
      <ReviewRow
        :label="$t('action_window.meeting.review.type')"
        :value="typeLabel"
        @edit="editFromHere('meeting.type')"
      />
      <ReviewRow
        :label="$t('action_window.meeting.review.when')"
        :value="whenLabel"
        :editable="!isDateLocked"
        @edit="editFromHere('meeting.when')"
      />
      <!-- The announcement this meeting is being created from: it fixed the date, and
           the two are linked on submit, so it is stated rather than offered for change. -->
      <ReviewRow
        v-if="draft.calendarEvent"
        :label="$t('action_window.meeting.review.calendar_event')"
        :value="draft.calendarEvent.title"
        :editable="false"
      />
      <ReviewRow
        :label="$t('action_window.meeting.review.agenda')"
        :value="agendaLabel"
        @edit="editFromHere('meeting.agenda')"
      />
    </dl>

    <!-- Only VU SA's own bodies are announced publicly, so for anything VU SA merely
         delegates into the option is absent rather than offered and refused. -->
    <label
      v-if="canAnnounce"
      class="mt-4 flex cursor-pointer items-start gap-3 u-panel p-4 select-none"
    >
      <Checkbox
        :model-value="!!draft.meeting.announce_in_calendar"
        @update:model-value="(value) => updateMeeting({ announce_in_calendar: Boolean(value) })"
      />
      <span class="flex-1">
        <span class="flex items-center gap-2 text-sm font-medium">
          <CalendarPlus class="size-4 text-muted-foreground" />
          {{ $t('meetings.announce.review_checkbox_label') }}
        </span>
        <span class="mt-0.5 block text-xs text-muted-foreground">
          {{ $t('meetings.announce.review_checkbox_hint') }}
        </span>
      </span>
    </label>

    <FormToggleRow
      v-if="suggestedCadence"
      :model-value="Boolean(draft.meeting.starts_cadence_id)"
      :label="$t('cadences.meeting_starts', { cadence: suggestedCadence.label })"
      :hint="$t('cadences.meeting_starts_hint')"
      class="mt-4 u-panel last:border-b"
      data-testid="starts-cadence"
      @update:model-value="
        (on) => {
          draft.declinedCadenceStart = on ? undefined : offeredStart;
          updateMeeting({ starts_cadence_id: on ? suggestedCadence?.id : undefined });
        }
      "
    />

    <template #footer>
      <ActionWindowPrimaryButton :loading="submitting || checkingCadence" @click="submit">
        {{
          submitting
            ? $t('action_window.meeting.review.submitting')
            : $t('action_window.meeting.review.submit')
        }}
      </ActionWindowPrimaryButton>
    </template>
  </ActionWindowScreen>
</template>

<script setup lang="ts">
import { CalendarPlus, TriangleAlert } from '@lucide/vue';
import { trans as $t, transChoice as $tChoice, getActiveLanguage } from 'laravel-vue-i18n';
import { computed, onMounted, ref, watch } from 'vue';

import FormToggleRow from '@/Components/Patterns/FormToggleRow.vue';
import { Checkbox } from '@/Components/ui/checkbox';
import { useActionWindow, useScreenState, type ScreenId } from '@/Composables/useActionWindow';
import { invalidateActionWindowData, useActionWindowData } from '@/Composables/useActionWindowData';
import { apiRequest } from '@/Composables/useApi';
import { useMeetingCreation } from '@/Composables/useMeetingCreation';
import { getMeetingTypeOptions, isDateOnlyMeetingType } from '@/Types/MeetingType';

import ActionWindowPrimaryButton from '../ActionWindowPrimaryButton.vue';
import ActionWindowScreen from '../ActionWindowScreen.vue';
import ReviewRow from '../ReviewRow.vue';
import { useWindowDates } from '../useWindowDates';

const { draft, stack, editFromHere, close, isDateLocked, updateMeeting } = useActionWindow();

// A screen the flow skipped (a caller-supplied institution) is not on the stack,
// so offering "change" on it would be a dead button.
const isOnStack = (id: ScreenId) => stack.some((frame) => frame.id === id);
const { submitting, errors, submitMeeting } = useMeetingCreation(
  useScreenState('submitting', () => false),
);
// A field error (a template row's name) has no field on this screen, so it is shown here rather than lost.
const errorMessage = computed(() => errors.value.general ?? Object.values(errors.value)[0]);

const { institutions, load } = useActionWindowData();
const dates = useWindowDates();

onMounted(load);

/**
 * The seeded value when a caller knew it; otherwise resolved from the window's own
 * institution list. Unknown stays false — the server refuses it either way.
 */
const canAnnounce = computed(() => {
  // Already created from an announcement — a second one would double-list the meeting.
  if (draft.calendarEvent) {
    return false;
  }

  return (
    draft.institution?.isInternal ??
    institutions.value.find((institution) => institution.id === draft.institution?.id)
      ?.is_internal ??
    false
  );
});

const suggestedCadence = ref<{ id: string; label: string } | null>(null);
const checkingCadence = ref(false);
const offeredStart = computed(() => `${draft.institution?.id}:${suggestedCadence.value?.id}`);

// Offered by the server only for an institution somebody's cadence follows, near a cadence's start.
watch(
  () => [draft.institution?.id, draft.meeting.start_time] as const,
  async ([institutionId, startTime], _, onCleanup) => {
    let stale = false;
    onCleanup(() => {
      stale = true;
    });
    suggestedCadence.value = null;
    updateMeeting({ starts_cadence_id: undefined });
    if (!institutionId || !startTime) {
      checkingCadence.value = false;
      return;
    }

    checkingCadence.value = true;
    const { data } = await apiRequest<{ suggested_cadence: { id: string; label: string } | null }>(
      route('api.v1.admin.institutions.meetingCadenceSuggestion', {
        institution: institutionId,
        start_time: startTime,
      }),
    );
    if (stale) return;
    checkingCadence.value = false;
    if (!data?.suggested_cadence) return;
    suggestedCadence.value = data.suggested_cadence;
    if (draft.declinedCadenceStart !== offeredStart.value) {
      updateMeeting({ starts_cadence_id: data.suggested_cadence.id });
    }
  },
  { immediate: true },
);

const typeLabel = computed(() => {
  const options = getMeetingTypeOptions(getActiveLanguage() === 'en' ? 'en' : 'lt');
  return options.find((option) => option.value === (draft.meeting.type ?? null))?.label;
});

const whenLabel = computed(() => {
  if (!draft.meeting.start_time) {
    return undefined;
  }

  // An email meeting is a deadline, not an appointment: the time would be noise.
  return isDateOnlyMeetingType(draft.meeting.type ?? null)
    ? dates.dayWithWeekday(draft.meeting.start_time)
    : dates.dayWithTime(draft.meeting.start_time);
});

const agendaLabel = computed(() => {
  if (draft.meeting.open_bulk_agenda) {
    return $t('action_window.meeting.review.agenda_bulk');
  }

  return $tChoice('action_window.meeting.review.agenda_count', draft.agendaItems.length, {
    count: String(draft.agendaItems.length),
  });
});

const submit = () => {
  submitMeeting(
    { meeting: draft.meeting, agendaItems: draft.agendaItems },
    {
      onSuccess: () => {
        // The new meeting changes both lists the window offers, so drop the cache
        // before the window closes rather than showing stale advice next time.
        invalidateActionWindowData();
        close();
      },
    },
  );
};
</script>
