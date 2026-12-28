<template>
  <ActionWindowScreen
    :title="$t('action_window.check_in.review.title')"
    :subtitle="$t('action_window.check_in.review.subtitle')"
  >
    <dl class="divide-y divide-border border-y border-border">
      <ReviewRow
        :label="$t('action_window.meeting.review.institution')"
        :value="draft.institution?.name"
        :editable="isOnStack('checkin.institution')"
        @edit="editFromHere('checkin.institution')"
      />
      <ReviewRow
        :label="$t('action_window.check_in.review.period')"
        :value="periodLabel"
        @edit="editFromHere('checkin.until')"
      />
    </dl>

    <div class="mt-4 space-y-2">
      <Label :for="`${uid}-note`">{{ $t('action_window.check_in.review.note') }}</Label>
      <Textarea
        :id="`${uid}-note`"
        :model-value="draft.checkIn.note"
        :placeholder="$t('action_window.check_in.review.note_placeholder')"
        rows="3"
        @update:model-value="(value) => updateCheckIn({ note: String(value) })"
      />
    </div>

    <template #footer>
      <ActionWindowPrimaryButton :loading="submitting" @click="submit">
        {{
          submitting
            ? $t('action_window.check_in.review.submitting')
            : $t('action_window.check_in.review.submit')
        }}
      </ActionWindowPrimaryButton>
    </template>
  </ActionWindowScreen>
</template>

<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed, useId } from 'vue';

import { Label } from '@/Components/ui/label';
import { Textarea } from '@/Components/ui/textarea';
import { useActionWindow, useScreenState, type ScreenId } from '@/Composables/useActionWindow';
import { invalidateActionWindowData } from '@/Composables/useActionWindowData';

import ActionWindowPrimaryButton from '../ActionWindowPrimaryButton.vue';
import ActionWindowScreen from '../ActionWindowScreen.vue';
import ReviewRow from '../ReviewRow.vue';
import { useWindowDates } from '../useWindowDates';

const uid = useId();
const { draft, stack, editFromHere, close, updateCheckIn } = useActionWindow();

const dates = useWindowDates();
const submitting = useScreenState('submitting', () => false);

const isOnStack = (id: ScreenId) => stack.some((frame) => frame.id === id);

const periodLabel = computed(() => {
  const { startDate, endDate } = draft.checkIn;
  if (!startDate || !endDate) {
    return undefined;
  }

  return dates.range(startDate, endDate);
});

const submit = () => {
  if (submitting.value || !draft.institution) {
    return;
  }

  submitting.value = true;

  router.post(
    route('institutions.check-ins.store', draft.institution.id),
    {
      start_date: draft.checkIn.startDate,
      end_date: draft.checkIn.endDate,
      note: draft.checkIn.note || undefined,
    },
    {
      preserveScroll: true,
      onSuccess: () => {
        invalidateActionWindowData();
        close();
        // The check-in changes what the page behind the window is showing.
        router.reload();
      },
      onFinish: () => {
        submitting.value = false;
      },
    },
  );
};
</script>
