<template>
  <div>
    <SheetForm
      :open
      required-note
      :title="$t('cadences.institution.start')"
      :processing="form.processing"
      :dirty="form.isDirty"
      @update:open="emit('update:open', $event)"
      @submit="save"
    >
      <FormFieldWrapper
        id="cadence-start-cadence"
        :label="$t('Kadencija')"
        :error="form.errors.cadence_id"
        required
      >
        <NativeSelect
          id="cadence-start-cadence"
          :model-value="form.cadence_id"
          :options="cadenceOptions"
          @update:model-value="chooseCadence"
        />
      </FormFieldWrapper>

      <FormFieldWrapper
        id="cadence-start-date"
        :label="$t('Pradžios data')"
        :hint="linked ? $t('cadences.institution.meeting_hint') : undefined"
        :error="form.errors.date || form.errors.meeting_id"
        required
      >
        <DatePicker
          id="cadence-start-date"
          :model-value="form.date"
          :disabled="linked"
          @update:model-value="(date) => (form.date = toIsoDay(date) ?? '')"
        />
      </FormFieldWrapper>

      <div v-if="linked" class="flex items-center gap-3 u-inset border border-border p-3">
        <CalendarClock class="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
        <p class="min-w-0 flex-1 truncate text-sm font-semibold first-letter:uppercase">
          {{ meeting?.title ?? $tChoice('entities.meeting.model', 1) }}
        </p>
        <Button type="button" variant="outline" size="sm" class="u-touch" @click="unlink">
          {{ $t('cadences.actions.unlink_meeting') }}
        </Button>
      </div>
      <FillActionButton
        v-else
        :icon="CalendarClock"
        :label="$t('cadences.actions.link_meeting')"
        @click="picking = true"
      />
    </SheetForm>

    <CollectionSelectDialog
      v-if="picking"
      open
      collection="meetings"
      :title="$t('cadences.actions.link_meeting')"
      @update:open="picking = $event"
      @confirm="link"
    />
  </div>
</template>

<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { CalendarClock } from '@lucide/vue';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { computed, ref, watch } from 'vue';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import { FillActionButton, SheetForm } from '@/Components/Patterns';
import { CollectionSelectDialog, type NormalizedSearchHit } from '@/Components/Pickers';
import { Button } from '@/Components/ui/button';
import { DatePicker } from '@/Components/ui/date-picker';
import { NativeSelect } from '@/Components/ui/native-select';
import type { InstitutionCadence, InstitutionCadenceStart } from '@/Types/ShowInstitutionPage';
import { formatDate, todayIso, toIsoDay } from '@/Utils/dateTime';

const props = defineProps<{
  open: boolean;
  institutionId: string;
  /** The beginning being changed; null records a new one. */
  start: InstitutionCadenceStart | null;
  cadences: InstitutionCadence[];
  reloadOnly?: string[];
}>();

const emit = defineEmits<{ 'update:open': [open: boolean] }>();

const form = useForm({ cadence_id: '', date: '', meeting_id: null as string | null });
const meeting = ref<{ id: string; title: string } | null>(null);
/** Linked to a meeting this person may not see: the link stays unless they remove it. */
const hiddenMeeting = ref(false);
const linked = computed(() => meeting.value !== null || hiddenMeeting.value);
const picking = ref(false);

const cadenceOptions = computed(() =>
  [...props.cadences]
    .sort((a, b) => b.start_date.localeCompare(a.start_date))
    .map((cadence) => ({ value: cadence.id, label: cadence.label })),
);

/** The next cadence is the one a conference usually opens. */
const suggested = () => {
  const ahead = props.cadences
    .filter((cadence) => cadence.end_date >= todayIso())
    .sort((a, b) => a.start_date.localeCompare(b.start_date));

  return ahead.find((cadence) => cadence.start_date > todayIso()) ?? ahead[0] ?? props.cadences[0];
};

watch(
  () => props.open,
  (open) => {
    if (!open) return;
    const cadence = suggested();
    form.defaults({
      cadence_id: props.start?.cadence_id ?? cadence?.id ?? '',
      date: props.start?.date ?? cadence?.start_date ?? '',
      meeting_id: props.start?.start_meeting?.id ?? null,
    });
    form.reset();
    form.clearErrors();
    meeting.value = props.start?.start_meeting ?? null;
    hiddenMeeting.value = Boolean(props.start?.has_meeting) && !meeting.value;
  },
  { immediate: true },
);

function chooseCadence(id: string | number | null | undefined): void {
  form.cadence_id = String(id ?? '');
  if (!linked.value) {
    form.date = props.cadences.find((cadence) => cadence.id === form.cadence_id)?.start_date ?? '';
  }
}

function link(hits: NormalizedSearchHit[]): void {
  const hit = hits[0];
  picking.value = false;
  if (!hit) return;

  const { start_time: startTime } = hit.raw as { start_time?: number };
  meeting.value = { id: hit.recordId, title: hit.title };
  hiddenMeeting.value = false;
  form.meeting_id = hit.recordId;
  // Typesense keeps seconds; the server takes the day from the meeting anyway.
  if (startTime) form.date = formatDate(startTime * 1000);
}

function unlink(): void {
  meeting.value = null;
  hiddenMeeting.value = false;
  form.meeting_id = null;
}

function save(): void {
  const options = {
    preserveScroll: true,
    preserveState: true,
    only: props.reloadOnly,
    onSuccess: () => emit('update:open', false),
  };

  if (props.start) {
    form.transform(({ meeting_id: meetingId, ...data }) =>
      hiddenMeeting.value ? data : { ...data, meeting_id: meetingId },
    );
    form.patch(
      route('institutions.cadenceStarts.update', [props.institutionId, props.start.id]),
      options,
    );
  } else {
    form.transform((data) => data);
    form.post(route('institutions.cadenceStarts.store', props.institutionId), options);
  }
}
</script>
