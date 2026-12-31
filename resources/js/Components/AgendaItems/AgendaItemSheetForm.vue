<template>
  <SheetForm
    v-model:locale="locale"
    required-note
    :created-at
    :updated-at
    :open
    :title="$t('meetings.item.edit')"
    :processing="form.processing"
    :dirty
    :initial-focus
    :available-locales="hasTranslatedFields ? ['lt', 'en'] : undefined"
    :missing-locale-counts
    @update:open="emit('update:open', $event)"
    @cancel="load"
    @submit="save"
  >
    <CurrentAgendaTitle v-if="convertedTitle" :title="convertedTitle" />
    <template v-if="templateSchema && draft.template_data">
      <AgendaItemTemplateFields
        v-model="draft.template_data"
        :schema="templateSchema"
        :errors="templateErrors"
        id-prefix="agenda-item-template"
      />
      <p class="-mt-2 text-xs text-muted-foreground">
        {{ templateSchema.title_hint }}
      </p>
    </template>

    <FormFieldWrapper
      v-else
      id="agenda-item-title"
      :label="$t('meetings.item.title_label')"
      :error="titleError"
      required
    >
      <Textarea
        id="agenda-item-title"
        v-model="draft.title[locale]"
        rows="2"
        class="text-base"
        :placeholder="FIELD_EXAMPLES.agendaItem[locale]"
      />
      <StudentNumberWarning
        v-if="!draft.is_private"
        class="mt-1.5"
        :texts="[draft.title.lt, draft.title.en]"
      />
    </FormFieldWrapper>

    <FormFieldWrapper
      id="agenda-item-sheet-type"
      :label="$t('meetings.item.type')"
      :error="form.errors.type"
    >
      <NativeSelect
        id="agenda-item-sheet-type"
        v-model="draftType"
        :options="typeOptions"
        :icon="typeIcon"
        :placeholder="$t('Pasirink')"
        :error="form.errors.type"
      />
    </FormFieldWrapper>

    <FormFieldWrapper
      id="agenda-item-start-time"
      :label="$t('meetings.item.time')"
      :error="form.errors.end_time"
    >
      <div class="flex items-center gap-2">
        <!-- TimePicker, not <input type="time">: the native control shows AM/PM in an English browser. -->
        <TimePicker
          id="agenda-item-start-time"
          :model-value="parseTimeValue(draft.start_time)"
          :minute-step="15"
          :suggest-from="startSuggestionsFrom"
          clearable
          class="w-32 text-sm"
          :aria-label="$t('Kada klausimas pradedamas svarstyti')"
          @update:model-value="(value) => (draft.start_time = formatTimeValue(value) || null)"
        />
        <span class="text-muted-foreground" aria-hidden="true">–</span>
        <TimePicker
          :model-value="parseTimeValue(draft.end_time)"
          :minute-step="15"
          :suggest-from="parseTimeValue(draft.start_time) ?? startSuggestionsFrom"
          clearable
          class="w-32 text-sm"
          :aria-label="$t('Kada klausimo svarstymas baigiamas')"
          @update:model-value="(value) => (draft.end_time = formatTimeValue(value) || null)"
        />
      </div>
    </FormFieldWrapper>

    <label
      v-if="!isFixed('brought_by_students')"
      class="flex cursor-pointer items-center gap-3 text-sm text-foreground pointer-coarse:min-h-11"
    >
      <Checkbox v-model="draft.brought_by_students" />
      {{ $t('meetings.item.brought_by_students') }}
    </label>

    <FormFieldWrapper
      v-if="!replacesField('description')"
      id="agenda-item-description"
      :label="$t('meetings.item.description')"
      :hint="textHint('discussion')"
    >
      <Textarea id="agenda-item-description" v-model="draft.description[locale]" rows="5" />
      <StudentNumberWarning
        v-if="!draft.is_private && !templateSchema?.always_private"
        class="mt-1.5"
        :texts="[draft.description.lt, draft.description.en]"
      />
    </FormFieldWrapper>

    <FormFieldWrapper
      v-if="requiresStudentPerspective && !replacesField('student_position')"
      id="agenda-item-student-position"
      :label="$t('meetings.item.student_position')"
      :hint="textHint('position')"
    >
      <Textarea
        id="agenda-item-student-position"
        v-model="draft.student_position[locale]"
        rows="5"
      />
      <StudentNumberWarning
        v-if="!draft.is_private && !templateSchema?.always_private"
        class="mt-1.5"
        :texts="[draft.student_position.lt, draft.student_position.en]"
      />
    </FormFieldWrapper>

    <p
      v-if="templateSchema?.always_private"
      class="flex gap-2 border-y border-border py-4 text-sm text-muted-foreground"
      data-slot="agenda-item-privacy-locked"
    >
      <Lock class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
      {{ $t('agenda_templates.ui.always_private') }}
    </p>

    <div
      v-else-if="!staysPrivate"
      class="space-y-3 border-y border-border py-4"
      data-slot="agenda-item-privacy"
    >
      <label
        for="agenda-item-private"
        class="flex cursor-pointer items-center gap-3 text-sm pointer-coarse:min-h-11"
      >
        <Checkbox
          id="agenda-item-private"
          v-model="draft.is_private"
          aria-describedby="agenda-item-privacy-lead"
        />
        {{ $t('meetings.privacy.switch_label') }}
      </label>
      <p id="agenda-item-privacy-lead" class="text-sm text-muted-foreground">
        {{
          $t(draft.is_private ? 'meetings.privacy.enabled_lead' : 'meetings.privacy.disabled_lead')
        }}
      </p>
      <details class="group" data-testid="agenda-item-privacy-details">
        <summary
          :class="[
            'inline-flex cursor-pointer items-center gap-1.5 u-touch',
            'text-xs font-semibold tracking-wide text-foreground/80 uppercase transition-colors select-none hover:text-foreground',
          ]"
        >
          <ChevronDown class="size-3.5 transition-transform group-open:rotate-180" />
          {{ $t('meetings.privacy.details_label') }}
        </summary>
        <div class="mt-3 space-y-3 text-sm text-muted-foreground">
          <p v-if="!isPublic">
            {{ $t('meetings.privacy.nonpublic_hint') }}
          </p>
          <p>{{ $t('meetings.privacy.audience') }}</p>
          <p>{{ $t('meetings.privacy.no_personal_data') }}</p>
        </div>
      </details>
      <FormFieldWrapper
        v-if="draft.is_private"
        id="agenda-item-public-title"
        :label="$t('meetings.privacy.public_title')"
        :hint="$t('meetings.privacy.public_title_hint')"
        :error="form.errors[`public_title.${locale}`]"
      >
        <Input id="agenda-item-public-title" v-model="draft.public_title[locale]" maxlength="200" />
      </FormFieldWrapper>
      <div
        v-if="draft.is_private"
        class="border-l-2 border-border pl-3 text-sm"
        data-testid="agenda-item-public-preview"
      >
        <p class="text-xs text-muted-foreground">
          {{ $t('meetings.privacy.public_preview') }}
        </p>
        <p>
          <span v-if="order" class="mr-2 text-muted-foreground tabular-nums">{{ order }}.</span>
          {{
            draft.public_title[locale]?.trim() ||
            draft.public_title.lt?.trim() ||
            $t('meetings.privacy.hidden_title')
          }}
        </p>
      </div>
      <p v-else-if="form.is_private" class="text-sm text-status-attention">
        {{ $t('meetings.privacy.publish_hint') }}
      </p>
    </div>

    <template v-if="canDelete" #danger-zone>
      <Button
        type="button"
        variant="ghost"
        voice="sentence"
        class="text-destructive hover:text-destructive"
        @click="emit('delete')"
      >
        <Trash2 class="size-4" />
        {{ $t('meetings.item.delete') }}
      </Button>
    </template>
  </SheetForm>
</template>

<script setup lang="ts">
import type { InertiaForm } from '@inertiajs/vue3';
import { ChevronDown, Lock, Trash2 } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, nextTick, reactive, ref, watch } from 'vue';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import AgendaItemTemplateFields from '@/Components/AgendaItems/AgendaItemTemplateFields.vue';
import {
  agendaItemTypeOptions,
  applyAgendaItemType,
  type AgendaItemType,
} from '@/Components/AgendaItems/agendaItemTypes';
import {
  dataFromTitle,
  templateDataFor,
  templateFieldGroups,
  type AgendaTemplateSchema,
} from '@/Components/AgendaItems/agendaTemplates';
import CurrentAgendaTitle from '@/Components/AgendaItems/CurrentAgendaTitle.vue';
import StudentNumberWarning from '@/Components/AgendaItems/StudentNumberWarning.vue';
import { SheetForm } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import { Checkbox } from '@/Components/ui/checkbox';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import { Textarea } from '@/Components/ui/textarea';
import {
  formatTimeValue,
  parseTimeValue,
  TimePicker,
  type TimeValue,
} from '@/Components/ui/time-picker';
import { sameValue } from '@/Composables/mergeAgendaItem';
import type { AgendaItemFormData } from '@/Composables/useAgendaItemAutosave';
import { FIELD_EXAMPLES } from '@/Constants/I18n/Placeholders';

const props = withDefaults(
  defineProps<{
    open: boolean;
    createdAt?: string | null;
    updatedAt?: string | null;
    /** The live, autosaving form: the sheet edits a draft and writes it back on save. */
    form: InertiaForm<AgendaItemFormData>;
    /** Saves the form, then calls back once the server accepted it. */
    saveThen: (callback: () => void) => void;
    /** Where the time picker opens, e.g. the previous item's end; never saved unless it is picked. */
    defaultStartTime?: string | null;
    /** `HH:MM`; the time suggestions start here when there is no earlier item to follow. */
    meetingStartTime?: string | null;
    requiresStudentPerspective?: boolean;
    isPublic?: boolean;
    canDelete?: boolean;
    order?: number;
    /** Focused on open, when the sheet was opened to fill one field. */
    focusField?: 'description' | 'student_position' | 'time' | 'privacy' | 'details' | null;
    /** Set for a templated item, or one being converted: its fields replace the title, description and student position. */
    templateSchema?: AgendaTemplateSchema | null;
    /** Runs a change that takes a confirmation back, asking first. */
    guard?: (change: () => void) => void;
  }>(),
  {
    createdAt: undefined,
    updatedAt: undefined,
    defaultStartTime: null,
    meetingStartTime: null,
    requiresStudentPerspective: true,
    isPublic: false,
    canDelete: false,
    order: undefined,
    focusField: null,
    templateSchema: null,
    guard: (change: () => void) => change(),
  },
);

const emit = defineEmits<{
  'update:open': [value: boolean];
  delete: [];
}>();

const FIELD_IDS = {
  description: 'agenda-item-description',
  student_position: 'agenda-item-student-position',
  time: 'agenda-item-start-time',
  privacy: 'agenda-item-private',
} as const;

/** Votes are edited in AgendaItemVotesSheetForm, so this sheet stays about the item itself. */
type TextDraft = Pick<
  AgendaItemFormData,
  | 'title'
  | 'type'
  | 'is_private'
  | 'public_title'
  | 'brought_by_students'
  | 'description'
  | 'student_position'
  | 'start_time'
  | 'end_time'
  | 'template'
  | 'template_data'
>;

function clone<T>(value: T): T {
  return JSON.parse(JSON.stringify(value)) as T;
}

const startingType = (): AgendaItemType | null => {
  const { type } = props.form;
  const schema = props.templateSchema;
  return !schema || (type && schema.types.includes(type)) ? type : schema.default_type;
};

const startingData = (schema: AgendaTemplateSchema) =>
  props.form.template
    ? templateDataFor(schema, props.form.template_data)
    : dataFromTitle(schema, props.form.title.lt ?? '');

const fromForm = (): TextDraft =>
  clone({
    title: props.form.title,
    type: startingType(),
    is_private: props.form.is_private ?? false,
    public_title: props.form.public_title ?? { lt: '', en: '' },
    brought_by_students:
      props.templateSchema?.fixed.brought_by_students ?? props.form.brought_by_students,
    description: props.form.description,
    student_position: props.form.student_position,
    start_time: props.form.start_time,
    end_time: props.form.end_time,
    template: props.templateSchema ? props.templateSchema.key : props.form.template,
    template_data: props.templateSchema
      ? startingData(props.templateSchema)
      : props.form.template_data,
  });

const draft = reactive<TextDraft>(fromForm());

const typeOptions = computed(() => agendaItemTypeOptions(props.templateSchema?.types));
const typeIcon = computed(
  () => typeOptions.value.find((option) => option.value === draft.type)?.icon,
);
const draftType = computed<AgendaItemType | ''>({
  get: () => draft.type ?? '',
  set: (value) => {
    draft.type = value || null;
  },
});
const baseline = ref(JSON.stringify(draft));
/** The form as the sheet found it, so saving writes back only what was changed here. */
let opened = clone(props.form.data());
/** The title a newly chosen template will replace; kept while saving writes the template into the form. */
const titleToReplace = () =>
  props.templateSchema && props.templateSchema.key !== props.form.template
    ? (props.form.title.lt ?? null)
    : null;
const convertedTitle = ref(titleToReplace());
/** The server keeps a private item private while it moves to another template. */
const keepsPrivate = () =>
  Boolean(props.form.template && props.form.is_private && titleToReplace() !== null);
const staysPrivate = ref(keepsPrivate());
const locale = ref<'lt' | 'en'>('lt');

const load = () => {
  opened = clone(props.form.data());
  Object.assign(draft, fromForm());
  convertedTitle.value = titleToReplace();
  staysPrivate.value = keepsPrivate();
  baseline.value = JSON.stringify(draft);
  locale.value = 'lt';
};

watch(
  () => props.open,
  (open) => {
    if (open) {
      load();
    }
  },
);

const dirty = computed(() => JSON.stringify(draft) !== baseline.value);

const initialFocus = computed(() => {
  if (props.focusField === 'details') {
    const fields = props.templateSchema ? templateFieldGroups(props.templateSchema).identity : [];
    const field =
      fields.find((candidate) => candidate.required && !draft.template_data?.[candidate.key]) ??
      fields.find((candidate) => candidate.kind !== 'select');
    return field ? `agenda-item-template-${field.key}` : undefined;
  }

  return props.focusField ? FIELD_IDS[props.focusField] : undefined;
});

const templateErrors = computed(() => props.form.errors as Partial<Record<string, string>>);

const replacesField = (field: string) => props.templateSchema?.replaces.includes(field) ?? false;
const isFixed = (field: string) => field in (props.templateSchema?.fixed ?? {});
const hasTranslatedFields = computed(
  () =>
    !props.templateSchema ||
    !props.templateSchema.always_private ||
    !replacesField('description') ||
    (props.requiresStudentPerspective && !replacesField('student_position')),
);

const missingLocaleCounts = computed(() =>
  props.templateSchema
    ? undefined
    : { lt: draft.title.lt?.trim() ? 0 : 1, en: draft.title.en?.trim() ? 0 : 1 },
); // A templated title has no translations to miss.

const titleError = computed(
  () =>
    props.form.errors[`title.${locale.value}` as keyof typeof props.form.errors] ??
    props.form.errors.title,
);

// Items are discussed during the meeting, so the list opens there rather than at midnight.
const startSuggestionsFrom = computed<TimeValue>(
  () =>
    parseTimeValue(props.defaultStartTime) ??
    parseTimeValue(props.meetingStartTime) ?? { hour: 8, minute: 0 },
);

const publicHint = computed(() =>
  draft.is_private
    ? $t('meetings.privacy.internal_only')
    : props.isPublic
      ? $t('meetings.record.visible_public')
      : undefined,
);

const textHint = (field: 'discussion' | 'position') =>
  [$t(`meetings.item.texts.${field}`), publicHint.value].filter(Boolean).join(' · ');

/** What a colleague or the page itself saved meanwhile stays as it is. */
const changedFrom = (before: object, after: object) =>
  Object.fromEntries(
    Object.entries(after).filter(
      ([key, value]) => !sameValue(value, (before as Record<string, unknown>)[key]),
    ),
  );

const apply = async () => {
  const { template_data: data, ...fields } = clone(draft);
  // eslint-disable-next-line vue/no-mutating-props -- Commit the draft to the parent-owned Inertia form on save.
  Object.assign(props.form, changedFrom(opened, fields), {
    template_data:
      data && draft.template === opened.template
        ? { ...props.form.template_data, ...changedFrom(opened.template_data ?? {}, data) }
        : data,
  });
  if (draft.type && draft.type !== opened.type) {
    applyAgendaItemType(props.form, draft.type);
  }
  // Inertia recalculates isDirty through a watcher before saveThen decides whether to submit.
  await nextTick();

  // A rejected save never calls back, so the sheet stays open on its errors.
  props.saveThen(() => {
    baseline.value = JSON.stringify(draft);
    emit('update:open', false);
  });
};

const save = () => {
  const reopens =
    draft.type !== opened.type ||
    draft.template !== opened.template ||
    Object.keys(changedFrom(opened.template_data ?? {}, draft.template_data ?? {})).length > 0;
  if (reopens) props.guard(() => void apply());
  else void apply();
};
</script>
