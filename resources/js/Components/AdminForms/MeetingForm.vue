<template>
  <SheetForm
    required-note
    :created-at="meeting.created_at"
    :updated-at="meeting.updated_at"
    :open
    :title="entityText('edit', 'meeting')"
    :processing="form.processing"
    :dirty="form.isDirty"
    initial-focus="meeting-start-time"
    @update:open="emit('update:open', $event)"
    @cancel="resetForm"
    @submit="save"
  >
    <FormFieldWrapper
      id="meeting-type"
      :label="$tChoice('forms.fields.type', 0)"
      :error="form.errors.type"
    >
      <FormSegmentedControl
        v-model="form.type"
        :options="typeOptions"
        :label="$tChoice('forms.fields.type', 0)"
        test-id-prefix="meeting-type"
        stack-when-narrow
        class="[&>button]:px-1.5"
      />
    </FormFieldWrapper>

    <FormFieldWrapper
      id="meeting-start-time"
      :label="isEmail ? $t('forms.fields.date') : $t('meetings.form.when')"
      :hint="isEmail ? $t('meetings.form.email_hint') : undefined"
      :error="form.errors.start_time"
      required
    >
      <DatePicker
        v-if="isEmail"
        id="meeting-start-time"
        :model-value="emailDay"
        @update:model-value="setEmailDay"
      />
      <DateTimePicker
        v-else
        id="meeting-start-time"
        :model-value="form.start_time"
        :hour-range="[7, 22]"
        :minute-step="5"
        @update:model-value="form.start_time = $event ?? undefined"
      />
      <p
        v-if="isWeekendTime(form.start_time)"
        class="flex items-center gap-1.5 text-xs font-medium text-status-attention"
        data-testid="meeting-weekend"
      >
        <CalendarClock class="size-3.5 shrink-0" aria-hidden="true" />
        {{ $t('meetings.form.weekend') }}
      </p>
    </FormFieldWrapper>

    <FormFieldWrapper
      v-if="!isEmail"
      id="meeting-kind"
      :label="$t('forms.fields.meeting_kind_override')"
      :hint="$t('forms.helpers.meeting_kind_meeting_hint')"
      :error="form.errors.meeting_kind"
    >
      <NativeSelect
        id="meeting-kind"
        v-model="meetingKind"
        :options="meetingKindChoices"
        select-class="rounded-md"
      />
    </FormFieldWrapper>

    <FormFieldWrapper id="meeting-description" :label="$t('Aprašymas')" :error="descriptionError">
      <template #label-end>
        <FormLocaleSwitch
          v-model:locale="locale"
          compact
          :missing-locale-counts="missingTranslationCounts([form.description])"
        />
      </template>
      <Textarea
        id="meeting-description"
        v-model="form.description[locale]"
        maxlength="1000"
        rows="5"
      />
    </FormFieldWrapper>
  </SheetForm>
</template>

<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { CalendarClock, CircleDashed } from '@lucide/vue';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { computed, ref, watch } from 'vue';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import { meetingTypeIcons } from '@/Components/Meetings/meetingTypeIcons';
import { FormSegmentedControl, SheetForm, type FormSegmentOption } from '@/Components/Patterns';
import FormLocaleSwitch from '@/Components/Patterns/FormLocaleSwitch.vue';
import { DatePicker, DateTimePicker } from '@/Components/ui/date-picker';
import { NativeSelect } from '@/Components/ui/native-select';
import { Textarea } from '@/Components/ui/textarea';
import { useMeetingForm } from '@/Composables/useMeetingForm';
import { meetingKindLabel, meetingKindOptions } from '@/Constants/meetingKinds';
import { MeetingKind } from '@/Types/enums';
import { MeetingType, type MeetingTypeValue } from '@/Types/MeetingType';
import { fromNaiveDateTimeString, toIsoDay, toNaiveDateTimeString } from '@/Utils/dateTime';
import { entityText } from '@/Utils/entityText';
import { missingTranslationCounts } from '@/Utils/formLocale';

const props = defineProps<{
  open: boolean;
  meeting: {
    id: string;
    start_time: string;
    type: MeetingTypeValue;
    meeting_kind: MeetingKind | null;
    inherited_meeting_kind: MeetingKind;
    description: { lt: string; en: string };
    created_at: string;
    updated_at: string;
  };
}>();

const emit = defineEmits<{
  'update:open': [value: boolean];
}>();

/** A segment needs a value; the server stores no type as null. */
const NO_TYPE = '__null__';
type TypeChoice = NonNullable<MeetingTypeValue> | typeof NO_TYPE;

const { isEmailMeeting, isWeekendTime, formatMeetingData, getInitialValues } = useMeetingForm();
const initial = getInitialValues(props.meeting);
const form = useForm({
  start_time: initial.start_time as Date | undefined,
  type: (initial.type ?? NO_TYPE) as TypeChoice,
  description: initial.description,
  meeting_kind: (props.meeting.meeting_kind ?? null) as MeetingKind | null,
});
const isEmail = computed(() => isEmailMeeting(form.type));

// DatePicker counts days in UTC, while start_time holds the picked time in local fields.
const emailDay = computed(() =>
  form.start_time ? toNaiveDateTimeString(form.start_time).slice(0, 10) : undefined,
);
const setEmailDay = (date: Date | undefined) => {
  form.start_time = fromNaiveDateTimeString(date && `${toIsoDay(date)} 12:00:00`) ?? undefined;
};

const typeOptions = computed<FormSegmentOption<TypeChoice>[]>(() => [
  {
    value: MeetingType.InPerson,
    label: $t('meetings.form.type_in_person'),
    icon: meetingTypeIcons[MeetingType.InPerson],
  },
  {
    value: MeetingType.Remote,
    label: $t('meetings.form.type_remote'),
    icon: meetingTypeIcons[MeetingType.Remote],
  },
  {
    value: MeetingType.Email,
    label: $t('meetings.form.type_email'),
    icon: meetingTypeIcons[MeetingType.Email],
  },
  { value: NO_TYPE, label: $t('meetings.form.type_other'), icon: CircleDashed },
]);

const locale = ref<'lt' | 'en'>('lt');
const descriptionError = computed(
  () => form.errors[`description.${locale.value}`] ?? form.errors.description,
);

const FROM_INSTITUTION = '__institution__';
const meetingKindChoices = computed(() => [
  {
    value: FROM_INSTITUTION,
    label: $t('forms.options.meeting_kind_from_institution', {
      kind: meetingKindLabel(props.meeting.inherited_meeting_kind ?? MeetingKind.Sitting),
    }),
  },
  ...meetingKindOptions(),
]);
const meetingKind = computed({
  get: () => form.meeting_kind ?? FROM_INSTITUTION,
  set: (value: string | number | null | undefined) => {
    form.meeting_kind = value === FROM_INSTITUTION ? null : (value as MeetingKind);
  },
});

function resetForm(): void {
  form.reset();
  form.clearErrors();
  locale.value = 'lt';
}

watch(
  () => props.open,
  (open) => {
    if (!open) return;
    const values = getInitialValues(props.meeting);
    form.defaults({
      start_time: values.start_time,
      type: values.type ?? NO_TYPE,
      description: values.description,
      meeting_kind: props.meeting.meeting_kind ?? null,
    });
    resetForm();
  },
);

function save(): void {
  if (!form.start_time) {
    form.setError('start_time', $t('validation.required', { attribute: $t('forms.fields.date') }));
    return;
  }

  form
    .transform((data) => ({
      ...formatMeetingData({
        ...data,
        start_time: data.start_time!,
        type: data.type === NO_TYPE ? null : data.type,
      }),
      meeting_kind: data.meeting_kind,
    }))
    .patch(route('meetings.update', props.meeting.id), {
      preserveScroll: true,
      onSuccess: () => emit('update:open', false),
      onError: (errors) => {
        if (errors['description.en'] && !errors['description.lt']) locale.value = 'en';
        else if (errors['description.lt']) locale.value = 'lt';
      },
    });
}
</script>
