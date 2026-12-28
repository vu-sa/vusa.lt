<template>
  <form method="POST" :action class="mt-8 space-y-3" @submit="onSubmit">
    <input type="hidden" name="_token" :value="csrf" />
    <input type="hidden" name="answer" :value="selected ?? ''" />
    <p
      v-if="topLevelError"
      role="alert"
      class="border border-destructive/40 p-3 text-sm text-destructive"
    >
      {{ topLevelError }}
    </p>
    <template v-for="(choice, choiceIndex) in choices" :key="choice.value">
      <div v-if="choice.secondary && choiceIndex > 0" class="border-t border-border/70 pt-3" />
      <Button
        type="button"
        :variant="choice.secondary ? 'ghost' : 'outline'"
        voice="sentence"
        :class="[
          'w-full justify-between gap-3 px-4 text-left whitespace-normal',
          choice.secondary ? 'min-h-11 text-muted-foreground hover:text-foreground' : 'min-h-14',
          selected === choice.value && !choice.disabled ? 'border-brand bg-secondary' : '',
          choice.disabled ? 'border-dashed text-muted-foreground' : '',
        ]"
        :aria-expanded="selected === choice.value"
        :aria-controls="`answer-${choice.value}`"
        @click="toggleChoice(choice.value)"
      >
        <span class="min-w-0 flex-1">
          <span class="flex flex-wrap items-center gap-x-2 gap-y-0.5">
            <span>{{ choice.label }}</span>
            <span
              v-if="choice.badge"
              :class="[
                'text-xs font-normal',
                choice.disabled ? 'text-status-attention' : 'text-status-success',
              ]"
            >
              · {{ choice.badge }}
            </span>
          </span>
        </span>
        <span
          class="inline-flex shrink-0 items-center gap-1.5 text-muted-foreground"
          aria-hidden="true"
        >
          <Lock v-if="choice.disabled" class="size-4" />
          <ChevronDown
            :class="['size-4 transition-transform', selected === choice.value ? 'rotate-180' : '']"
          />
        </span>
      </Button>
      <div
        v-if="selected === choice.value"
        :id="`answer-${choice.value}`"
        class="space-y-4 border-x border-b border-border p-4"
      >
        <template v-if="choice.disabled">
          <p class="text-sm text-muted-foreground" data-slot="choice-disabled-reason">
            {{ choice.disabledReason }}
          </p>
          <p v-if="activeErrors.answer" class="text-sm text-destructive">
            {{ activeErrors.answer }}
          </p>
          <div class="flex flex-col gap-2 sm:flex-row">
            <Button type="button" voice="sentence" disabled class="flex-1">
              {{ choice.submit }}
            </Button>
            <Button
              v-if="refreshUrl && choice.value === 'complete'"
              as-child
              variant="outline"
              voice="sentence"
            >
              <a :href="refreshUrl">
                <RefreshCw class="size-4 shrink-0" aria-hidden="true" />
                {{ text.recheck_status }}
              </a>
            </Button>
          </div>
        </template>
        <template v-else>
          <template v-if="choice.value === 'met'">
            <p class="text-sm text-muted-foreground">
              {{ text.met_hint }}
            </p>
            <div class="border-l-2 border-border pl-3 text-sm" data-slot="recent-meetings">
              <template v-if="recentMeetings.length">
                <p class="font-medium">
                  {{ text.recent_meetings }}
                </p>
                <ul class="mt-1 space-y-0.5 text-muted-foreground">
                  <li v-for="recent in recentMeetings" :key="`${recent.date} ${recent.detail}`">
                    <span class="text-foreground tabular-nums">{{ recent.date }}</span> ·
                    {{ recent.detail }}
                  </li>
                </ul>
              </template>
              <p v-else class="text-muted-foreground">
                {{ text.no_recent_meetings }}
              </p>
            </div>
            <fieldset
              v-for="(meeting, index) in meetings"
              :key="meeting.key"
              class="space-y-3 border-b border-border pb-4"
            >
              <legend class="sr-only">{{ text.meeting_date }} {{ index + 1 }}</legend>
              <div class="grid gap-3 sm:grid-cols-2">
                <div>
                  <label :for="`date-${meeting.key}`" class="text-sm">{{
                    text.meeting_date
                  }}</label>
                  <DatePicker
                    :id="`date-${meeting.key}`"
                    :model-value="meeting.date"
                    :min-date="parseDate(start)"
                    :max-date="parseDate(end)"
                    :locale
                    required
                    :aria-invalid="!!activeErrors[`meetings.${index}.date`]"
                    :aria-describedby="
                      activeErrors[`meetings.${index}.date`]
                        ? `date-error-${meeting.key}`
                        : sameDayWarning(meeting.date)
                          ? `date-warning-${meeting.key}`
                          : undefined
                    "
                    @update:model-value="meeting.date = toIsoDay($event) ?? ''"
                  />
                  <input type="hidden" :name="`meetings[${index}][date]`" :value="meeting.date" />
                  <p
                    v-if="activeErrors[`meetings.${index}.date`]"
                    :id="`date-error-${meeting.key}`"
                    class="text-sm text-destructive"
                  >
                    {{ activeErrors[`meetings.${index}.date`] }}
                  </p>
                  <p
                    v-if="sameDayWarning(meeting.date)"
                    :id="`date-warning-${meeting.key}`"
                    role="status"
                    class="mt-1 text-sm text-status-attention"
                    data-slot="same-day-warning"
                  >
                    {{ sameDayWarning(meeting.date) }}
                  </p>
                </div>
                <div v-if="meeting.type !== 'email'">
                  <label :for="`time-${meeting.key}`" class="text-sm">{{
                    text.meeting_time
                  }}</label>
                  <TimePicker
                    :id="`time-${meeting.key}`"
                    :model-value="parseTimeValue(meeting.time)"
                    placeholder="HH:mm"
                    :minute-step="15"
                    :suggest-from="{ hour: 8, minute: 0 }"
                    :suggestion-hours="12"
                    required
                    :aria-invalid="!!activeErrors[`meetings.${index}.time`]"
                    :aria-describedby="
                      activeErrors[`meetings.${index}.time`]
                        ? `time-error-${meeting.key}`
                        : undefined
                    "
                    @update:model-value="meeting.time = formatTimeValue($event)"
                  />
                  <input type="hidden" :name="`meetings[${index}][time]`" :value="meeting.time" />
                  <p
                    v-if="activeErrors[`meetings.${index}.time`]"
                    :id="`time-error-${meeting.key}`"
                    class="text-sm text-destructive"
                  >
                    {{ activeErrors[`meetings.${index}.time`] }}
                  </p>
                </div>
              </div>
              <label :for="`type-${meeting.key}`" class="block text-sm">{{
                text.meeting_type
              }}</label>
              <NativeSelect
                :id="`type-${meeting.key}`"
                v-model="meeting.type"
                :options="types"
                :error="activeErrors[`meetings.${index}.type`]"
                :aria-describedby="
                  activeErrors[`meetings.${index}.type`] ? `type-error-${meeting.key}` : undefined
                "
              />
              <input type="hidden" :name="`meetings[${index}][type]`" :value="meeting.type" />
              <p
                v-if="activeErrors[`meetings.${index}.type`]"
                :id="`type-error-${meeting.key}`"
                class="text-sm text-destructive"
              >
                {{ activeErrors[`meetings.${index}.type`] }}
              </p>
              <Button
                v-if="meetings.length > 1"
                type="button"
                variant="ghost"
                voice="sentence"
                @click="meetings.splice(index, 1)"
              >
                {{ text.remove_meeting }}
              </Button>
            </fieldset>
            <Button
              v-if="canAddMeeting"
              type="button"
              variant="ghost"
              voice="sentence"
              data-slot="add-meeting"
              @click="addMeeting"
            >
              <Plus class="size-4 shrink-0" aria-hidden="true" />
              {{ text.add_meeting }}
            </Button>
            <p class="text-xs text-muted-foreground">
              {{ text.date_hint }} {{ text.meeting_time_hint }}
            </p>
          </template>
          <p v-else class="text-sm text-muted-foreground">
            {{ choice.hint }}
          </p>
          <template v-if="choice.value === 'not_met' && until">
            <fieldset v-if="until.canExtend" class="space-y-2">
              <legend class="text-sm font-semibold">
                {{ until.text.title }}
              </legend>
              <RadioGroup v-model="untilChoice" class="gap-0">
                <label
                  v-for="option in [
                    ...until.options,
                    { value: 'custom', label: until.text.custom },
                  ]"
                  :key="option.value"
                  class="flex min-h-11 cursor-pointer items-center gap-3 text-sm"
                >
                  <RadioGroupItem :value="option.value" />
                  {{ option.label }}
                </label>
              </RadioGroup>
              <input type="hidden" name="until" :value="untilChoice" />
              <template v-if="untilChoice === 'custom'">
                <DatePicker
                  id="until-custom"
                  :model-value="untilCustom"
                  :min-date="parseDate(until.options[0]!.value)"
                  :max-date="parseDate(until.max)"
                  :locale
                  required
                  :aria-label="until.text.custom"
                  :aria-invalid="!!activeErrors.until"
                  :aria-describedby="activeErrors.until ? 'until-error' : undefined"
                  @update:model-value="onCustomUntilChange"
                />
                <input type="hidden" name="until_custom" :value="untilCustom" />
              </template>
              <p class="text-xs text-muted-foreground">
                {{ until.text.max_hint }}
              </p>
            </fieldset>
            <p
              v-else-if="until.plannedMeetingNote"
              class="text-xs text-muted-foreground"
              data-slot="planned-meeting-note"
            >
              {{ until.plannedMeetingNote }}
            </p>
            <p
              v-if="activeErrors.until"
              id="until-error"
              role="alert"
              class="text-sm text-destructive"
            >
              {{ activeErrors.until }}
            </p>
          </template>
          <p v-if="activeErrors.answer" class="text-sm text-destructive">
            {{ activeErrors.answer }}
          </p>
          <Button
            type="submit"
            :variant="choice.secondary ? 'outline' : 'default'"
            voice="sentence"
            class="w-full"
          >
            {{ choice.submit }}
          </Button>
        </template>
      </div>
    </template>
  </form>
</template>

<script setup lang="ts">
import { parseDate } from '@internationalized/date';
import { ChevronDown, Lock, Plus, RefreshCw } from '@lucide/vue';
import { computed, ref } from 'vue';

import { Button } from '@/Components/ui/button';
import { DatePicker } from '@/Components/ui/date-picker';
import { NativeSelect } from '@/Components/ui/native-select';
import { RadioGroup, RadioGroupItem } from '@/Components/ui/radio-group';
import { formatTimeValue, parseTimeValue, TimePicker } from '@/Components/ui/time-picker';
import { toIsoDay } from '@/Utils/dateTime';

export interface ActivityReplyChoice {
  value: string;
  label: string;
  hint: string;
  submit: string;
  disabled?: boolean;
  disabledReason?: string | null;
  badge?: string | null;
  secondary?: boolean;
}

export interface ActivityReplyMeeting {
  date: string;
  detail: string;
}

export interface ActivityReplyUntil {
  options: Array<{ value: string; label: string }>;
  max: string;
  canExtend: boolean;
  nextMeetingDate?: string | null;
  plannedMeetingNote?: string | null;
  old: string;
  oldCustom: string;
  text: Record<string, string>;
}

const props = defineProps<{
  action: string;
  csrf: string;
  start: string;
  end: string;
  locale: string;
  chosen: string | null;
  choices: ActivityReplyChoice[];
  refreshUrl?: string | null;
  types: Array<{ value: string; label: string }>;
  text: Record<string, string>;
  errors: Record<string, string>;
  knownMeetings: ActivityReplyMeeting[];
  recentMeetings: ActivityReplyMeeting[];
  oldMeetings: Array<{ date?: string; time?: string; type?: string }>;
  until?: ActivityReplyUntil;
}>();

const selected = ref<string | null>(props.chosen);
const untilChoice = ref(props.until?.old ?? '');
const untilCustom = ref(props.until?.oldCustom ?? '');
const clientErrors = ref<Record<string, string>>({});

let nextKey = 0;
const meetings = ref(
  (props.oldMeetings.length ? props.oldMeetings : [{}]).map((row) => ({
    key: nextKey++,
    date: row.date ?? '',
    time: row.time ?? '',
    type: row.type ?? 'in-person',
  })),
);

const activeErrors = computed<Record<string, string>>(() => ({
  ...props.errors,
  ...clientErrors.value,
}));
const selectedChoice = computed(
  () => props.choices.find((choice) => choice.value === selected.value) ?? null,
);

// Only surface a form-top error if an error exists while no panel is open, or for top-level `meetings` errors.
const topLevelError = computed(() => {
  if (activeErrors.value.meetings) return activeErrors.value.meetings;
  if (!selected.value && activeErrors.value.answer) return activeErrors.value.answer;
  return null;
});

const toggleChoice = (value: string) => {
  clientErrors.value = {};
  selected.value = selected.value === value ? null : value;
};

const sameDayWarning = (date: string) => {
  const recorded = props.knownMeetings.filter((meeting) => meeting.date === date);
  return date && recorded.length
    ? props.text.same_day_meeting?.replace(
        ':detail',
        recorded.map((meeting) => meeting.detail).join(', '),
      )
    : undefined;
};
const canAddMeeting = computed(
  () =>
    meetings.value.length < 50 &&
    meetings.value.every((meeting) => meeting.date && (meeting.type === 'email' || meeting.time)),
);
const addMeeting = () =>
  meetings.value.push({ key: nextKey++, date: '', time: '', type: 'in-person' });

const onCustomUntilChange = (value: Date | null | undefined) => {
  untilCustom.value = toIsoDay(value) ?? '';
  if (untilCustom.value && clientErrors.value.until) {
    const { until: _cleared, ...rest } = clientErrors.value;
    clientErrors.value = rest;
  }
};

const onSubmit = (event: Event) => {
  if (!selectedChoice.value || selectedChoice.value.disabled) {
    event.preventDefault();
    return;
  }
  if (
    selected.value === 'not_met' &&
    props.until?.canExtend &&
    untilChoice.value === 'custom' &&
    !untilCustom.value
  ) {
    event.preventDefault();
    clientErrors.value = { ...clientErrors.value, until: props.until.text.custom_required ?? '' };
  }
};
</script>
