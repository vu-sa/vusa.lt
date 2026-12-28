<template>
  <FormPage
    :title="calendarTitle || (isCreate ? entityText('new', 'calendar') : $t('Renginys'))"
    :bar-title
    entity-type="calendar"
    required-note
    :back-href="route('calendar.index')"
    :back-label="$t('Kalendorius')"
    :processing="form.processing"
    :disabled="readOnly"
    :dirty="form.isDirty"
    :errors="form.errors"
    :field-ids
    :mode="readOnly ? 'view' : isCreate ? 'create' : 'edit'"
    :locale="activeLocale"
    :available-locales="['lt', 'en']"
    :missing-locale-counts
    :public-url="publicCalendarUrl"
    :activity-subject="calendar?.id ? { type: 'calendar', id: calendar.id } : undefined"
    :created-at="isCreate ? undefined : calendar?.created_at"
    :updated-at="isCreate ? undefined : calendar?.updated_at"
    @update:locale="activeLocale = $event as 'lt' | 'en'"
    @submit="!readOnly && emit('submit:form', form)"
  >
    <template v-if="!isCreate" #title-status>
      <StatusBadge
        :status="calendar.is_draft ? contentStatuses.draft : contentStatuses.published"
      />
    </template>

    <template v-if="!isCreate && (meeting || canAddMeeting)" #locale-addon>
      <Button v-if="meeting" as-child variant="outline">
        <a
          :href="route('meetings.show', { meeting: meeting.id })"
          target="_blank"
          rel="noopener noreferrer"
          :title="$t('Peržiūrėti posėdį naujame lange')"
        >
          <CalendarClock class="size-4" aria-hidden="true" />
          {{ $t('Susietas su posėdžiu') }}
          <ArrowUpRight class="size-4 text-muted-foreground" aria-hidden="true" />
        </a>
      </Button>
      <Button
        v-if="!meeting && canAddMeeting"
        type="button"
        variant="outline"
        @click="openMeetingCreation"
      >
        <CalendarClock class="size-4" />
        {{ $t('meetings.announce.create_from_event') }}
      </Button>
    </template>

    <!-- Title -->
    <FormFieldWrapper
      id="title"
      :label="$t('forms.fields.title')"
      :required="activeLocale === 'lt' || form.is_international"
      :char-count="form.title?.[activeLocale]?.length || 0"
      :error="form.errors[`title.${activeLocale}`]"
      v-bind="fieldState(`title.${activeLocale}`)"
    >
      <Input
        id="title"
        v-model="form.title[activeLocale]"
        type="text"
        :placeholder="FIELD_EXAMPLES.event[activeLocale]"
        :disabled="readOnly"
        @change="check(`title.${activeLocale}`)"
      />
      <PermalinkPreviewHint v-if="isCreate" :preview="permalinkPreview" />
    </FormFieldWrapper>

    <!-- Date & Time + All-day toggle -->
    <div class="flex flex-col gap-3">
      <div class="grid gap-4 sm:grid-cols-2">
        <FormFieldWrapper
          id="date"
          :label="showEndDate ? $t('Renginio pradžia') : $t('Renginio laikas')"
          required
          :error="form.errors.date"
          :hint="isTimingLocked ? $t('meetings.announce.timing_locked') : undefined"
          v-bind="fieldState('date')"
        >
          <DateTimePicker
            id="date"
            v-model="startDate"
            :disabled="readOnly || isTimingLocked"
            @update:model-value="check('date')"
          />
        </FormFieldWrapper>

        <FormFieldWrapper
          v-if="showEndDate"
          id="end_date"
          :label="$t('Renginio pabaiga')"
          :error="form.errors.end_date"
        >
          <DateTimePicker
            id="end_date"
            v-model="endDate"
            clearable
            :disabled="readOnly || isTimingLocked"
          />
        </FormFieldWrapper>
        <!-- Clears the start date's label and matches its height, so the two line up. -->
        <div v-else-if="!readOnly && !isTimingLocked" class="flex items-start sm:mt-7">
          <FillActionButton
            :label="$t('Pridėti pabaigą')"
            class="h-10"
            data-testid="calendar-add-end"
            @click="reveal('end_date')"
          />
        </div>
      </div>

      <label
        for="is_all_day"
        class="flex items-center gap-2 text-sm text-muted-foreground select-none"
      >
        <Checkbox
          id="is_all_day"
          v-model="form.is_all_day"
          :disabled="readOnly"
          @update:model-value="isAllDayTouched = true"
        />
        <span>{{ $t('Visos dienos renginys') }}</span>
      </label>
    </div>

    <!-- Permalink & URL history -->
    <div v-if="!isCreate" class="flex flex-col gap-2">
      <PermalinkField
        v-model:keep-old-url="form.keep_old_url"
        :permalink="form.permalink?.[activeLocale]"
        :base-url="calendarBaseUrl"
        :view-url="publicCalendarUrl"
        :disabled="readOnly"
        :changed="permalinkChanged"
        :keep-old-url-label="$t('Sena nuoroda ir toliau nukreips į šį renginį')"
        v-bind="fieldState(`permalink.${activeLocale}`)"
        :invalid="
          fieldState(`permalink.${activeLocale}`).invalid ||
          Boolean(form.errors[`permalink.${activeLocale}`])
        "
        @update:permalink="form.permalink = { ...form.permalink, [activeLocale]: $event }"
        @change="check(`permalink.${activeLocale}`)"
      />
      <PublicUrlHistoryCard :urls="combinedPublicUrls" :destroy-route="destroyPublicUrl" />
    </div>

    <!-- Main photo -->
    <FormFieldWrapper
      v-if="!readOnly || existingMainImageUrl"
      id="main_image_media"
      :label="$t('Pagrindinė nuotrauka')"
      :error="form.errors['main_image_media.id']"
    >
      <ImageUpload
        v-if="!readOnly"
        v-model:image="form.main_image_media"
        mode="media"
        cropper
        :compress="false"
        focal-point
      />
      <img
        v-else-if="existingMainImageUrl"
        :src="existingMainImageUrl"
        :alt="$t('Pagrindinė nuotrauka')"
        class="aspect-video w-full border border-border object-cover"
      />
    </FormFieldWrapper>

    <!-- Place -->
    <FormFieldWrapper
      id="location"
      :label="$t('Renginio vieta')"
      :hint="
        form.is_remote
          ? $t('Prisijungimo nuorodą įrašyk žemiau, prie renginio nuorodos.')
          : undefined
      "
    >
      <FormSegmentedControl
        v-model="isRemote"
        :options="placeOptions"
        :disabled="readOnly"
        :label="$t('Renginio vieta')"
        test-id-prefix="calendar-place"
      />
      <Input
        v-if="!form.is_remote"
        id="location"
        v-model="form.location[activeLocale]"
        type="text"
        :placeholder="$t('pvz. Universiteto g. 3, Vilnius arba Teatro salė')"
        :disabled="readOnly"
      />
    </FormFieldWrapper>

    <FormFieldWrapper
      v-if="showCtoUrl"
      id="cto_url"
      :label="$t('Renginio nuoroda')"
      :hint="$t('Nuoroda į pagrindinį renginio puslapį arba registracijos formą')"
      :error="form.errors[`cto_url.${activeLocale}`]"
    >
      <InputWithIcon
        id="cto_url"
        v-model="form.cto_url[activeLocale]"
        :icon="ExternalLink"
        type="url"
        placeholder="https://..."
        :disabled="readOnly"
      />
    </FormFieldWrapper>

    <!-- Description -->
    <FormFieldWrapper
      id="description"
      :label="$t('Aprašymas')"
      :required="activeLocale === 'en' && needsEnglishDescription"
      :error="form.errors[`description.${activeLocale}`]"
    >
      <TiptapEditor
        id="description"
        :key="activeLocale"
        v-model="form.description[activeLocale]"
        :lang="activeLocale"
        tools="description"
        html
        :disabled="readOnly"
      />
    </FormFieldWrapper>

    <!-- Optional fields, revealed by the buttons below -->
    <div v-if="showGallery" ref="galleryField">
      <CalendarGalleryField
        v-model:files="newGalleryImages"
        :calendar-id="calendar.id"
        :images="calendar.images"
        :read-only
      />
    </div>

    <FormFieldWrapper
      v-if="showFacebookUrl"
      id="facebook_url"
      :label="$t('forms.fields.facebook_url')"
      :error="form.errors.facebook_url"
      v-bind="fieldState('facebook_url')"
    >
      <InputWithIcon
        id="facebook_url"
        v-model="form.facebook_url"
        :icon="ISimpleIconsFacebook"
        icon-class="text-[#1877F2]"
        type="url"
        :disabled="readOnly"
        placeholder="https://www.facebook.com/events/..."
        @change="check('facebook_url')"
      />
    </FormFieldWrapper>

    <FormFillActions :actions="fillActions" />

    <!-- Aside column -->
    <template #aside>
      <ContentPublishPanel
        :published="!form.is_draft"
        hide-publish-time
        :callout="statusCallout"
        :disabled="readOnly"
        test-id-prefix="calendar"
        @update:published="form.is_draft = !$event"
      >
        <TenantSelectField
          v-if="isCreate || assignableTenants.length > 1"
          v-model="form.tenant_id"
          :tenants="assignableTenants"
          :error="form.errors.tenant_id"
          v-bind="fieldState('tenant_id')"
          :disabled="readOnly"
          @update:model-value="check('tenant_id')"
        />

        <FormFieldWrapper
          id="event_type"
          :label="$t('Renginio tipas')"
          :error="form.errors.event_type_id"
          v-bind="fieldState('event_type_id')"
        >
          <NativeSelect
            id="event_type"
            :key="eventTypeFlashKey"
            v-model="form.event_type_id"
            :options="eventTypeOptions"
            :placeholder="$t('Be tipo')"
            :placeholder-value="null"
            placeholder-selectable
            :select-class="
              eventTypeFlashKey > 0 && isEventTypeSuggested
                ? 'motion-safe:animate-autofill-flash'
                : undefined
            "
            :disabled="readOnly"
            @update:model-value="onEventTypePicked"
          />
          <p
            v-if="isEventTypeSuggested"
            class="flex items-center gap-1.5 text-xs text-muted-foreground"
            data-testid="event-type-suggested"
          >
            <WandSparkles class="size-3.5 shrink-0" aria-hidden="true" />
            {{ $t('Parinkta automatiškai pagal pavadinimą') }}
          </p>
        </FormFieldWrapper>

        <FormFieldWrapper
          id="audience"
          :label="$t('Viešinimo auditorija')"
          :error="form.errors.is_international"
        >
          <FormSegmentedControl
            v-model="form.is_international"
            :options="audienceOptions"
            :disabled="readOnly"
            :label="$t('Viešinimo auditorija')"
            test-id-prefix="calendar-audience"
          />
        </FormFieldWrapper>
      </ContentPublishPanel>

      <ContentAnalyticsCard v-if="!isCreate && calendar?.id" :id="calendar.id" type="calendar" />

      <CalendarMeetingPicker
        v-if="showMeetingPicker"
        v-model="pickedMeeting"
        v-model:open="isMeetingDialogOpen"
        :is-draft="Boolean(form.is_draft)"
        :error="form.errors.meeting_id"
      />
      <CalendarRelatedMeetingPanel v-if="meeting" :meeting :is-draft="Boolean(form.is_draft)" />

      <FormPanel
        :title="$t('Renginio nustatymai')"
        :icon="SlidersHorizontal"
        collapsible
        :summary="settingsSummary"
        :invalid="hasErrorIn('organizer')"
      >
        <FormFieldWrapper
          id="organizer"
          :label="$t('Organizatorius')"
          :hint="`${$t('Organizatorius')}, ${$t('jeigu neįrašytas, bus')} ${defaultOrganizer}`"
        >
          <Input
            id="organizer"
            v-model="form.organizer[activeLocale]"
            type="text"
            :placeholder="defaultOrganizer"
            :disabled="readOnly"
          />
        </FormFieldWrapper>
      </FormPanel>

      <FormPanel
        :title="$t('Papildomi nustatymai')"
        :icon="LayoutTemplate"
        collapsible
        :summary="additionalSummary"
        :invalid="hasErrorIn('tags', 'hero_style')"
      >
        <TagMultiSelect
          v-model="form.tags"
          :available-tags="props.availableTags"
          :disabled="readOnly"
        />

        <div class="flex flex-col gap-2" data-slot="form-field">
          <Label class="text-sm font-semibold text-foreground">{{ $t('Renginio vaizdas') }}</Label>
          <VisualOptionSelect
            v-model="heroStyle"
            :options="heroStyleOptions"
            :columns="3"
            :disabled="readOnly"
          />
        </div>
      </FormPanel>
    </template>

    <!-- Danger Zone Slot -->
    <template v-if="!isCreate && enableDelete && !readOnly" #danger-zone>
      <FormDangerZone entity="calendar" :name="calendarTitle" @confirm="emit('delete')" />
    </template>
  </FormPage>
</template>

<script setup lang="ts">
import { useForm, usePage, useRemember } from '@inertiajs/vue3';
import {
  ArrowUpRight,
  CalendarClock,
  ExternalLink,
  Globe,
  Images,
  LayoutTemplate,
  MapPin,
  SlidersHorizontal,
  Video,
  WandSparkles,
} from '@lucide/vue';
import { addHours } from 'date-fns';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, nextTick, ref, useTemplateRef, watch, type Ref } from 'vue';
import ISimpleIconsFacebook from '~icons/simple-icons/facebook';

import VisualOptionSelect from '@/Components/AdminForms/VisualOptionSelect.vue';
import ContentAnalyticsCard from '@/Components/Analytics/ContentAnalyticsCard.vue';
import ImageUpload from '@/Components/FileUpload/ImageUpload.vue';
import FormPage from '@/Components/Layouts/FormPage.vue';
import {
  FillActionButton,
  FormDangerZone,
  FormFillActions,
  FormPanel,
  FormSegmentedControl,
  StatusBadge,
  type FormFillAction,
  type FormSegmentOption,
} from '@/Components/Patterns';
import type { NormalizedSearchHit } from '@/Components/Search/adminSearchCollections';
import TiptapEditor from '@/Components/TipTap/TiptapEditor.vue';
import { Button } from '@/Components/ui/button';
import { Checkbox } from '@/Components/ui/checkbox';
import { DateTimePicker } from '@/Components/ui/date-picker';
import { Input, InputWithIcon } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { NativeSelect } from '@/Components/ui/native-select';
import { useActionWindow } from '@/Composables/useActionWindow';
import { useLiveValidation } from '@/Composables/useLiveValidation';
import { resolveTenantPublicHost } from '@/Composables/useTenantSubdomain';
import { FIELD_EXAMPLES } from '@/Constants/I18n/Placeholders';
import { contentStatuses } from '@/Constants/statusIcons';
import type { ImageData } from '@/Types/media';
import {
  fromNaiveDateTimeString,
  getZonedParts,
  parseDate,
  toNaiveDateTimeString,
} from '@/Utils/dateTime';
import { entityText } from '@/Utils/entityText';
import { guessEventTypeSlug } from '@/Utils/eventTypeFromTitle';
import { hasVisibleContent } from '@/Utils/html';
import { localizedRoute, localizedSlug } from '@/Utils/LocalizedRoutes';
import { generateSlug } from '@/Utils/String';

import CalendarGalleryField from './Calendar/CalendarGalleryField.vue';
import { calendarHeroStyleOptions } from './Calendar/calendarHeroStyles';
import CalendarMeetingPicker from './Calendar/CalendarMeetingPicker.vue';
import CalendarRelatedMeetingPanel, {
  type CalendarRelatedMeeting,
} from './Calendar/CalendarRelatedMeetingPanel.vue';
import ContentPublishPanel from './ContentPublishPanel.vue';
import FormFieldWrapper from './FormFieldWrapper.vue';
import PermalinkField from './PermalinkField.vue';
import PermalinkPreviewHint from './PermalinkPreviewHint.vue';
import PublicUrlHistoryCard, { type PublicUrlRow } from './PublicUrlHistoryCard.vue';
import TagMultiSelect from './TagMultiSelect.vue';
import TenantSelectField, { pickDefaultTenantId } from './TenantSelectField.vue';

const props = withDefaults(
  defineProps<{
    calendar: CalendarEventForm;
    eventTypes: App.Entities.EventType[];
    availableTags?: App.Entities.Tag[];
    assignableTenants: App.Entities.Tenant[];
    /** Set when this event is the public announcement of a meeting. */
    meeting?: CalendarRelatedMeeting | null;
    rememberKey?: string;
    submitUrl: string;
    submitMethod: 'post' | 'patch';
    enableDelete?: boolean;
    readOnly?: boolean;
  }>(),
  {
    availableTags: () => [],
    meeting: null,
    rememberKey: undefined,
  },
);

const emit = defineEmits<{
  (event: 'submit:form', form: unknown): void;
  (event: 'delete'): void;
}>();

const isCreate = computed(() => !!props.rememberKey);
const canCreateMeeting = computed(() => Boolean(usePage().props.auth?.can?.create?.meeting));
const canAddMeeting = computed(() => canCreateMeeting.value && !props.readOnly);
const { open: openActionWindow } = useActionWindow();

function openMeetingCreation(): void {
  openActionWindow({
    flow: 'meeting.create',
    calendarEvent: {
      id: Number(props.calendar.id),
      title: calendarTitle.value,
      date: String(props.calendar.date),
    },
  });
}

const activeLocale = ref<'lt' | 'en'>('lt');

const fieldIds: Record<string, string> = {
  'title.lt': 'title',
  'title.en': 'title',
  'description.lt': 'description',
  'description.en': 'description',
  tenant_id: 'tenant',
  date: 'date',
  end_date: 'end_date',
  event_type_id: 'event_type',
  is_international: 'audience',
  'location.lt': 'location',
  'location.en': 'location',
  'organizer.lt': 'organizer',
  'organizer.en': 'organizer',
  'cto_url.lt': 'cto_url',
  'cto_url.en': 'cto_url',
  facebook_url: 'facebook_url',
  meeting_id: 'meeting_id',
  'permalink.lt': 'permalink',
  'permalink.en': 'permalink',
};

const existingMainImageUrl = ref<string | null>(props.calendar.main_image_url ?? null);

interface LocalizedText {
  lt: string;
  en: string;
}

interface CalendarFormData {
  title: LocalizedText;
  permalink: LocalizedText;
  description: LocalizedText;
  location: LocalizedText;
  organizer: LocalizedText;
  cto_url: LocalizedText;
  facebook_url: string;
  date: string | null;
  end_date: string | null;
  tenant_id: number | null;
  event_type_id: number | null;
  meeting_id?: string | null;
  is_draft: boolean;
  is_all_day: boolean;
  is_international: boolean;
  is_remote: boolean;
  hero_style: CalendarEventForm['hero_style'];
  main_image_media: ImageData | null;
  images: File[];
  tags: number[];
  keep_old_url?: boolean;
}

const baseFormData = {
  title: {
    lt: props.calendar.title?.lt ?? '',
    en: props.calendar.title?.en ?? '',
  },
  permalink: {
    lt: props.calendar.permalink?.lt ?? '',
    en: props.calendar.permalink?.en ?? '',
  },
  description: {
    lt: props.calendar.description?.lt ?? '',
    en: props.calendar.description?.en ?? '',
  },
  location: {
    lt: props.calendar.location?.lt ?? '',
    en: props.calendar.location?.en ?? '',
  },
  organizer: {
    lt: props.calendar.organizer?.lt ?? '',
    en: props.calendar.organizer?.en ?? '',
  },
  cto_url: {
    lt: props.calendar.cto_url?.lt ?? '',
    en: props.calendar.cto_url?.en ?? '',
  },
  facebook_url: props.calendar.facebook_url ?? '',
  date: props.calendar.date ?? null,
  end_date: props.calendar.end_date ?? null,
  tenant_id: props.calendar.tenant_id ?? null,
  event_type_id: props.calendar.event_type_id ?? null,
  is_draft: Boolean(props.calendar.is_draft),
  is_all_day: Boolean(props.calendar.is_all_day),
  is_international: Boolean(props.calendar.is_international),
  is_remote: Boolean(props.calendar.is_remote),
  hero_style: props.calendar.hero_style ?? ('card' as CalendarEventForm['hero_style']),
  // Events that predate media-held focal points still carry theirs in the column.
  main_image_media: props.calendar.main_image_media
    ? {
        ...props.calendar.main_image_media,
        focal_point:
          props.calendar.main_image_media.focal_point ??
          props.calendar.main_image_focal_point ??
          null,
      }
    : null,
  images: [] as File[],
  tags: [...(props.calendar.tags ?? [])],
};

// StoreCalendarRequest validates meeting_id; UpdateCalendarRequest validates keep_old_url.
const formData = (props.submitMethod === 'post'
  ? { ...baseFormData, meeting_id: props.meeting?.id ?? null }
  : { ...baseFormData, keep_old_url: true }) as unknown as CalendarFormData;

const form = props.rememberKey
  ? useForm(props.rememberKey, formData).withPrecognition(props.submitMethod, props.submitUrl)
  : useForm(formData).withPrecognition(props.submitMethod, props.submitUrl);

if (isCreate.value && form.tenant_id == null) {
  form.tenant_id = pickDefaultTenantId(props.assignableTenants);
}

const { check, fieldState } = useLiveValidation(form);

// Auto-fill the permalink from the title as the user types, for a new event only.
if (isCreate.value) {
  watch(
    () => form.title?.lt,
    (title) => {
      form.permalink = { ...form.permalink, lt: generateSlug(String(title || '')) };
    },
  );
  watch(
    () => form.title?.en,
    (title) => {
      form.permalink = { ...form.permalink, en: generateSlug(String(title || '')) };
    },
  );
}

// A meeting chosen for a new event owns its time; the server takes the end from the meeting too.
const rememberedMeeting = useRemember({ hit: null }, 'CreateCalendarMeeting') as Ref<{
  hit: NormalizedSearchHit | null;
}>;
const pickedMeeting = computed({
  get: () => (isCreate.value ? rememberedMeeting.value.hit : null),
  set: (hit) => {
    rememberedMeeting.value.hit = hit;
  },
});
const isMeetingDialogOpen = ref(false);
const isTimingLocked = computed(() => Boolean(props.meeting) || pickedMeeting.value !== null);

watch(pickedMeeting, (hit) => {
  if (props.submitMethod !== 'post') {
    return;
  }

  form.meeting_id = hit?.recordId ?? null;
  form.clearErrors('meeting_id');
  if (!hit) {
    return;
  }

  const { start_time_formatted: start } = hit.raw as { start_time_formatted: string };
  isEndSuggested.value = false;
  form.date = `${start}:00`;
  form.end_date = null;
  revealed.value = revealed.value.filter((field) => field !== 'end_date');
  check('meeting_id');
});

// A newly added end is an hour after the start and follows it until the author sets the end.
const isEndSuggested = ref(false);

function suggestEnd(): void {
  const start = fromNaiveDateTimeString(form.date);
  form.end_date = start ? toNaiveDateTimeString(addHours(start, 1)) : null;
}

watch(
  () => form.date,
  () => {
    if (isEndSuggested.value) {
      suggestEnd();
    }
  },
);

// Two midnights mean no times were given. Inferred only until the author chooses; saved choices stay.
const isAllDayTouched = ref(!isCreate.value);

watch([() => form.date, () => form.end_date], () => {
  // A suggested end past midnight says nothing about the event's length.
  if (isAllDayTouched.value || isEndSuggested.value) {
    return;
  }

  form.is_all_day = [form.date, form.end_date].every((value) =>
    /[ T]00:00(:00)?$/.test(value ?? ''),
  );
});

// Suggest a type from the title until the admin chooses one; an already typed event keeps its type.
const isEventTypeTouched = ref(false);
const suggestedEventTypeId = ref<number | null>(null);
// Bumped per new suggestion; re-keying the select replays its one-shot flash.
const eventTypeFlashKey = ref(0);
const isEventTypeSuggested = computed(
  () =>
    !isEventTypeTouched.value &&
    suggestedEventTypeId.value !== null &&
    form.event_type_id === suggestedEventTypeId.value,
);

watch([() => form.title?.lt, () => form.title?.en], ([titleLt, titleEn]) => {
  if (isEventTypeTouched.value || form.event_type_id !== suggestedEventTypeId.value) {
    return;
  }

  const slug = guessEventTypeSlug([titleLt, titleEn], isTimingLocked.value);
  const suggestion = props.eventTypes.find((type) => type.slug === slug)?.id ?? null;
  if (suggestion !== null && suggestion !== suggestedEventTypeId.value) {
    eventTypeFlashKey.value++;
  }

  suggestedEventTypeId.value = suggestion;
  form.event_type_id = suggestion;
});

function onEventTypePicked(): void {
  isEventTypeTouched.value = true;
  check('event_type_id');
}

const hasErrorIn = (...fields: string[]) =>
  Object.keys(form.errors).some((key) =>
    fields.some((field) => key === field || key.startsWith(`${field}.`)),
  );

// Optional fields wait behind a button while empty; once shown they stay until the page reloads.
type OptionalField = 'end_date' | 'images' | 'facebook_url' | 'meeting_id';

const optionalFieldFilled: Record<OptionalField, () => boolean> = {
  end_date: () => Boolean(form.end_date),
  images: () => Boolean(props.calendar.images?.length),
  facebook_url: () => Boolean(form.facebook_url),
  meeting_id: () => isCreate.value && pickedMeeting.value !== null,
};

const revealed = ref<OptionalField[]>(
  (Object.keys(optionalFieldFilled) as OptionalField[]).filter((field) =>
    optionalFieldFilled[field](),
  ),
);
const isShown = (field: OptionalField) => revealed.value.includes(field) || hasErrorIn(field);

const showEndDate = computed(() => isShown('end_date'));
const showGallery = computed(() => isShown('images'));
const showCtoUrl = computed(() => !props.readOnly || Boolean(form.cto_url?.lt || form.cto_url?.en));
const showFacebookUrl = computed(() => isShown('facebook_url'));

const showMeetingPicker = computed(() => isCreate.value && isShown('meeting_id'));

const galleryField = useTemplateRef<HTMLElement>('galleryField');

async function reveal(field: OptionalField): Promise<void> {
  if (field === 'end_date' && !form.end_date) {
    isEndSuggested.value = true;
    suggestEnd();
  }

  revealed.value.push(field);
  await nextTick();
  const containers: Partial<Record<OptionalField, HTMLElement | null>> = {
    images: galleryField.value,
  };
  const container = containers[field];
  (container
    ? container.querySelector<HTMLElement>('button, [tabindex="0"]')
    : document.getElementById(field)
  )?.focus();
  if (field === 'meeting_id') {
    document.getElementById(field)?.scrollIntoView({ block: 'center' });
    isMeetingDialogOpen.value = true;
  }
}

const fillActions = computed<FormFillAction[]>(() => {
  if (props.readOnly) {
    return [];
  }

  return [
    {
      key: 'images',
      label: $t('Pridėti galerijos nuotraukų'),
      icon: Images,
      shown: showGallery.value,
    },
    {
      key: 'facebook_url',
      label: $t('Pridėti Facebook nuorodą'),
      icon: ISimpleIconsFacebook,
      shown: showFacebookUrl.value,
    },
    {
      key: 'meeting_id',
      label: $t('Susieti su posėdžiu'),
      icon: CalendarClock,
      shown: !isCreate.value || !canCreateMeeting.value || showMeetingPicker.value,
    },
  ]
    .filter((action) => !action.shown)
    .map(({ key, label, icon }) => ({
      key,
      label,
      icon,
      run: () => void reveal(key as OptionalField),
    }));
});

const isRemote = computed({
  get: () => Boolean(form.is_remote),
  set: (value: boolean) => {
    form.is_remote = value;
  },
});

const placeOptions = computed<FormSegmentOption<boolean>[]>(() => [
  { value: false, label: $t('Vietoje'), icon: MapPin, testId: 'onsite' },
  { value: true, label: $t('Nuotoliniu'), icon: Video, testId: 'remote' },
]);

// An event for all students is also on the English site, so it needs English texts; the server requires the same.
const needsEnglishDescription = computed(
  () => form.is_international && hasVisibleContent(form.description?.lt),
);

const missingLocaleCounts = computed(() => ({
  lt: !form.title?.lt ? 1 : 0,
  en: [
    form.is_international && !form.title?.en,
    needsEnglishDescription.value && !hasVisibleContent(form.description?.en),
  ].filter(Boolean).length,
}));

watch(
  () => form.is_international,
  (isInternational) => {
    if (!isInternational) {
      form.clearErrors('title.en', 'description.en');
    }
  },
);

watch(
  () => form.description?.en,
  () => form.clearErrors('description.en'),
);

const calendarTitle = computed(
  () => form.title?.[activeLocale.value] || form.title?.lt || form.title?.en || '',
);

const savedTitle = computed(
  () =>
    props.calendar.title?.[activeLocale.value] ||
    props.calendar.title?.lt ||
    props.calendar.title?.en ||
    '',
);

// The bar states what is saved; the heading and fields follow the edit. Props refresh after each save.
const barTitle = computed(() =>
  isCreate.value ? entityText('new', 'calendar') : savedTitle.value || $t('Renginys'),
);

// The year the event's URL is nested under — same value the backend derives from `date`.
const eventYear = computed(() => getZonedParts(parseDate(form.date) ?? new Date()).year);

const calendarBaseUrl = computed(() => {
  const lang = activeLocale.value;
  return `${resolveTenantPublicHost(props.calendar?.tenant?.id)}/${lang}/${localizedSlug('calendarString', lang)}/${eventYear.value}`;
});

const savedPermalink = computed(() => props.calendar?.permalink?.[activeLocale.value]);
const savedYear = computed(() => getZonedParts(parseDate(props.calendar?.date) ?? new Date()).year);

const publicCalendarUrl = computed(() => {
  if (!props.calendar?.id || props.calendar.is_draft) return undefined;
  const permalink = savedPermalink.value;
  if (!permalink) return undefined;

  return localizedRoute('calendar.show', { year: savedYear.value, permalink }, activeLocale.value);
});

// The year is part of the address too.
const permalinkChanged = computed(
  () =>
    Boolean(savedPermalink.value) &&
    (form.permalink?.[activeLocale.value] !== savedPermalink.value ||
      eventYear.value !== savedYear.value),
);

// A choice made for one save must not silently apply to a later one.
watch(
  () => props.calendar?.updated_at,
  () => {
    if (props.submitMethod !== 'patch') {
      return;
    }

    form.keep_old_url = true;
    form.defaults({ keep_old_url: true });
  },
);

const permalinkPreview = computed(() => {
  const slug = form.permalink?.[activeLocale.value];
  if (!slug) return null;
  return {
    permalink: slug,
    url: `${calendarBaseUrl.value}/${slug}`,
  };
});

const legacyDateUrlLt = computed(() => props.calendar.legacy_date_urls?.lt ?? null);
const legacyDateUrlEn = computed(() => props.calendar.legacy_date_urls?.en ?? null);

const combinedPublicUrls = computed<PublicUrlRow[]>(() => {
  const urls: PublicUrlRow[] = [...(props.calendar.public_urls ?? [])];
  if (legacyDateUrlLt.value) {
    urls.push({ url: legacyDateUrlLt.value, locale: 'lt' });
  }
  if (legacyDateUrlEn.value) {
    urls.push({ url: legacyDateUrlEn.value, locale: 'en' });
  }
  return urls;
});

const destroyPublicUrl = (id: number) =>
  props.calendar.id ? route('calendar.publicUrls.destroy', [props.calendar.id, id]) : '';

const statusCallout = computed(() => {
  if (!form.is_international) {
    return form.is_draft
      ? $t(
          'Juodraštį matai tik sistemoje. Paskelbtas renginys bus rodomas tik lietuviškos svetainės kalendoriuje.',
        )
      : $t(
          'Renginys rodomas tik lietuviškos svetainės kalendoriuje. Angliškoje svetainėje jo nėra.',
        );
  }

  const visibility = form.is_draft
    ? $t(
        'Juodraštį matai tik sistemoje. Paskelbtas renginys bus rodomas lietuviškos ir angliškos svetainės kalendoriuose.',
      )
    : $t('Renginys rodomas lietuviškos ir angliškos svetainės kalendoriuose.');

  return missingLocaleCounts.value.en === 0
    ? visibility
    : `${visibility} ${$t('Įrašyk pavadinimą anglų kalba, o jei yra lietuviškas aprašymas – ir jį.')}`;
});

const heroStyleOptions = calendarHeroStyleOptions();

const heroStyle = computed({
  get: () => form.hero_style ?? 'card',
  set: (val: string) => {
    form.hero_style = val as CalendarEventForm['hero_style'];
  },
});

const defaultOrganizer = computed(() => {
  return props.calendar.tenant?.shortname ?? usePage().props.auth?.user?.tenants?.[0]?.shortname;
});

const eventTypeOptions = computed(() =>
  props.eventTypes.map((type) => ({
    value: type.id,
    label: type.name,
  })),
);

const audienceOptions = computed<FormSegmentOption<boolean>[]>(() => [
  { value: true, label: $t('Visi studentai'), icon: Globe, testId: 'audience-all' },
  { value: false, label: $t('Tik LT'), testId: 'audience-lt' },
]);

const settingsSummary = computed(
  () => form.organizer?.[activeLocale.value] || defaultOrganizer.value,
);

const additionalSummary = computed(() =>
  [
    form.tags?.length ? `${$t('Žymos')}: ${form.tags.length}` : null,
    heroStyleOptions.find((option) => option.value === heroStyle.value)?.label,
  ]
    .filter(Boolean)
    .join(' · '),
);

// Date pickers compatibility - convert string to Date
const startDate = computed({
  get: () => fromNaiveDateTimeString(form.date) ?? undefined,
  set: (val: Date | null | undefined) => {
    if (!val) {
      form.date = null;
      return;
    }
    form.date = toNaiveDateTimeString(val);
  },
});

const endDate = computed({
  get: () => fromNaiveDateTimeString(form.end_date) ?? undefined,
  set: (val: Date | null | undefined) => {
    isEndSuggested.value = false;
    if (!val) {
      form.end_date = null;
      return;
    }
    form.end_date = toNaiveDateTimeString(val);
  },
});

// New gallery files go out with the form.
const newGalleryImages = ref<File[]>([]);
watch(
  newGalleryImages,
  (files) => {
    form.images = files;
  },
  { deep: true },
);
</script>
