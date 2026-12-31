<template>
  <div>
    <SheetForm
      :created-at="dutiable?.created_at"
      :updated-at="dutiable?.updated_at"
      :open
      size="wide"
      :title="sheetTitle"
      :description="sheetDescription"
      :save-label
      :processing="form.processing || checkingBaseTerm"
      :dirty="form.isDirty"
      required-note
      @update:open="emit('update:open', $event)"
      @submit="submit"
    >
      <div
        class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-start lg:gap-8"
      >
        <div class="min-w-0 space-y-6">
          <div v-if="dutyContext" class="flex items-start gap-3 u-inset border border-border p-3">
            <div
              class="flex size-10 shrink-0 items-center justify-center rounded-md border border-border bg-card text-muted-foreground"
            >
              <Briefcase class="size-5" />
            </div>
            <div class="min-w-0 flex-1">
              <p class="text-xs font-medium tracking-wider text-muted-foreground uppercase">
                {{ $t('Pareigybė') }}
              </p>
              <p class="truncate text-sm font-semibold text-foreground">
                <InflectedDutyName :name="getTranslatedValue(dutyContext.name)" />
              </p>
              <p
                v-if="dutyContext.institution?.name"
                class="truncate text-xs text-muted-foreground"
              >
                {{ dutyContext.institution.name }}
              </p>
            </div>
            <Button
              v-if="isEditing && !isExOfficio"
              type="button"
              variant="outline"
              size="sm"
              class="shrink-0 u-touch"
              :aria-expanded="moving"
              data-testid="change-duty"
              @click="toggleMove"
            >
              {{ moving ? $t('common.cancel') : $t('common.change') }}
            </Button>
          </div>

          <div v-if="moving" class="space-y-2" data-testid="move-duty">
            <DutySearchField
              v-model="targetDuty"
              :error="form.errors.duty_id || form.errors.tenant_id"
            />
            <FormCallout v-if="targetDuty">{{ $t('dutiables.assign.move_hint') }}</FormCallout>
          </div>

          <DutySearchField v-if="pickDuty" v-model="chosenDuty" :error="form.errors.duty_id" />

          <!-- Searching all units lets a member join another unit through a new duty. -->
          <UserSearchField
            v-if="pickMember"
            v-model="member"
            :label="$t('Narys')"
            purpose="duty-member"
            :taken-ids="takenInRange"
            :allow-create="canCreateMember"
            :error="
              form.errors.user_id || form.errors['new_user.name'] || form.errors['new_user.email']
            "
          />
          <div v-else-if="member" class="flex items-center gap-3 u-inset border border-border p-3">
            <UserAvatar :user="member" :size="40" class="shrink-0" />
            <div class="min-w-0 flex-1">
              <p class="text-xs font-medium tracking-wider text-muted-foreground uppercase">
                {{ $t('Narys') }}
              </p>
              <p class="truncate text-sm font-semibold text-foreground">
                {{ member.name }}
              </p>
              <p v-if="member.email" class="truncate text-xs text-muted-foreground">
                {{ member.email }}
              </p>
            </div>
          </div>

          <div
            v-if="isExOfficio"
            class="flex items-start gap-3 rounded-md border border-status-attention-border bg-status-attention-surface p-3 text-status-attention"
          >
            <Sparkles class="mt-0.5 size-4 shrink-0" />
            <div class="text-xs">
              <p class="font-semibold">
                {{ $t('Pareigos pagal pareigas (ex-officio)') }}
              </p>
              <p class="mt-0.5">
                {{ $t('Šio laikotarpio datas valdo pagrindinės pareigos.') }}
              </p>
            </div>
          </div>

          <FormFieldWrapper
            v-if="cadenceOptions.length > 0 && !isExOfficio"
            id="assign-cadence"
            :label="$t('Kadencija')"
            :hint="cadenceHint"
            data-testid="assign-cadence"
          >
            <NativeSelect
              id="assign-cadence"
              :model-value="selectedCadence"
              :options="cadenceOptions"
              @update:model-value="selectCadence"
            />
          </FormFieldWrapper>

          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <FormFieldWrapper
              id="assign-start-date"
              :label="$t('Pradžios data')"
              required
              :error="form.errors.start_date"
            >
              <DatePicker id="assign-start-date" v-model="startDate" :disabled="isExOfficio" />
            </FormFieldWrapper>

            <FormFieldWrapper
              id="assign-end-date"
              :label="$t('Pabaigos data')"
              :error="form.errors.end_date"
            >
              <DatePicker
                id="assign-end-date"
                v-model="endDate"
                :disabled="isExOfficio"
                clearable
              />
            </FormFieldWrapper>
          </div>

          <div
            v-if="baseTermMissing || form.errors.add_base_term"
            class="space-y-2"
            aria-live="polite"
          >
            <div v-if="baseTermMissing && canAddBaseTerm" class="flex items-start gap-2.5">
              <Checkbox
                id="add_base_term"
                class="mt-0.5"
                :model-value="form.add_base_term"
                @update:model-value="setAddBaseTerm($event === true)"
              />
              <Label for="add_base_term" class="cursor-pointer text-sm font-normal">
                {{ $t('dutiables.nesting.add_base_term', { duty: baseTermMissing.name }) }}
              </Label>
            </div>
            <p v-else-if="baseTermMissing" class="text-sm text-status-attention">
              {{ $t('dutiables.nesting.base_term_missing', { duty: baseTermMissing.name }) }}
            </p>
            <p v-if="form.errors.add_base_term" class="text-sm text-destructive">
              {{ form.errors.add_base_term }}
            </p>
          </div>

          <FormFieldWrapper
            v-if="showQuotaTenant"
            id="assign-quota-tenant"
            :label="$t('Kieno kvotai skaičiuojama')"
            :hint="$t('Deleguota vieta skaičiuojama pasirinkto padalinio kvotai.')"
            :error="form.errors.tenant_id"
            data-testid="assign-quota-tenant"
          >
            <NativeSelect
              id="assign-quota-tenant"
              v-model="form.tenant_id"
              :options="quotaTenantOptions"
              :placeholder="$t('Pareigybės padalinio vieta (ne kvota)')"
              :placeholder-value="null"
              placeholder-selectable
              :disabled="isExOfficio"
              :error="!!form.errors.tenant_id"
            />
          </FormFieldWrapper>

          <div class="border-t border-border pt-5 lg:hidden">
            <AssignDutyPublicPreview v-bind="previewProps" />
          </div>

          <section
            data-testid="assign-public-section"
            class="space-y-4 border-t border-border pt-5"
          >
            <h3 class="text-sm font-semibold text-foreground">
              {{ $t('dutiables.assign.public_section') }}
            </h3>

            <FormFieldWrapper
              v-if="mayBeCurator && showStudyProgram"
              id="study_programs"
              :label="$t('Studijų programos')"
              :hint="$t('Galima pasirinkti kelias programas arba visą pakopą.')"
              :error="studyScopeError"
              data-testid="assign-study-program"
            >
              <StudyScopeSelect
                id="study_programs"
                v-model:program-ids="form.study_program_ids"
                v-model:degrees="form.study_degrees"
                :programs="programOptions"
              />
            </FormFieldWrapper>

            <FormFieldWrapper
              v-if="mayBeCurator && showLanguages"
              id="assign-languages"
              :label="$t('Kuravimo kalba')"
              :hint="form.languages?.length ? undefined : languageFallback"
              :error="form.errors.languages"
              data-testid="assign-languages"
            >
              <StudyLanguageTags
                v-model="form.languages"
                :options="MENTORING_LANGUAGES"
                :label="$t('Kuravimo kalba')"
              />
            </FormFieldWrapper>

            <FormFieldWrapper
              id="photo_media"
              :label="$t('Papildoma nuotrauka')"
              :hint="$t('Rodoma vietoj nario profilio nuotraukos.')"
              :error="form.errors.photo_media ?? form.errors['photo_media.id']"
            >
              <PersonPhotoField
                v-model:image="form.photo_media"
                :user-id="form.user_id || null"
                :title="$t('Papildoma nuotrauka')"
                :clear-label="form.user_id ? $t('person_photos.use_profile') : undefined"
              />
            </FormFieldWrapper>

            <FormFieldWrapper
              v-if="takesCuratorLeadPhoto"
              id="curator_lead_photo_media"
              :label="$t('person_photos.curator_lead_photo')"
              :hint="$t('person_photos.curator_lead_photo_hint')"
              :error="
                form.errors.curator_lead_photo_media ??
                form.errors['curator_lead_photo_media.id' as 'curator_lead_photo_media']
              "
            >
              <PersonPhotoField
                v-model:image="form.curator_lead_photo_media"
                :user-id="form.user_id || null"
                :title="$t('person_photos.curator_lead_photo')"
                :clear-label="$t('person_photos.use_usual')"
              />
            </FormFieldWrapper>

            <FormFieldWrapper
              v-if="!mayBeCurator"
              id="additional_email"
              :label="$t('Papildomas el. paštas')"
              :hint="$t('Rodomas prie šio nario kontaktų.')"
              :error="form.errors.additional_email"
            >
              <Input
                id="additional_email"
                v-model="form.additional_email"
                type="email"
                placeholder="vardas.pavarde@vusa.lt"
              />
            </FormFieldWrapper>

            <FormFieldWrapper
              v-if="mayBeCurator && showStudyProgram"
              id="study_program_note"
              :label="$t('Studijų programos pastaba')"
              :hint="$t('Rodoma skliaustuose po pareigybės pavadinimo.')"
              :error="form.errors['study_program_note.lt'] || form.errors['study_program_note.en']"
            >
              <template #label-end>
                <FormLocaleSwitch v-model:locale="descriptionLocale" compact />
              </template>
              <Input
                id="study_program_note"
                v-model="form.study_program_note[descriptionLocale]"
                maxlength="100"
                :placeholder="$t('pvz. 1 grupė')"
              />
            </FormFieldWrapper>

            <FormFieldWrapper
              id="term-description"
              :label="$t('Papildomas aprašymas')"
              :hint="$t('Rodomas viešame kontaktų sąraše vietoj pareigybės aprašymo.')"
              :error="form.errors.description"
            >
              <template #label-end>
                <FormLocaleSwitch v-model:locale="descriptionLocale" compact />
              </template>
              <TiptapEditor
                :key="descriptionLocale"
                v-model="form.description[descriptionLocale]"
                :lang="descriptionLocale"
                tools="description"
                html
              />
            </FormFieldWrapper>

            <FormFieldWrapper
              v-if="mayBeCurator"
              id="additional_email"
              :label="$t('Papildomas el. paštas')"
              :hint="$t('Rodomas prie šio nario kontaktų.')"
              :error="form.errors.additional_email"
            >
              <Input
                id="additional_email"
                v-model="form.additional_email"
                type="email"
                placeholder="vardas.pavarde@vusa.lt"
              />
            </FormFieldWrapper>

            <div class="flex items-start gap-2.5">
              <Checkbox
                id="use_original_duty_name"
                class="mt-0.5"
                :model-value="form.use_original_duty_name"
                @update:model-value="form.use_original_duty_name = $event === true"
              />
              <Label for="use_original_duty_name" class="cursor-pointer text-sm font-normal">
                {{ $t('Viešame puslapyje naudoti originalų pareigybės pavadinimą') }}
              </Label>
            </div>

            <FormFieldWrapper
              v-if="!mayBeCurator && showStudyProgram"
              id="study_programs"
              :label="$t('Studijų programos')"
              :hint="$t('Galima pasirinkti kelias programas arba visą pakopą.')"
              :error="studyScopeError"
              data-testid="assign-study-program"
            >
              <StudyScopeSelect
                id="study_programs"
                v-model:program-ids="form.study_program_ids"
                v-model:degrees="form.study_degrees"
                :programs="programOptions"
              />
            </FormFieldWrapper>

            <FormFieldWrapper
              v-if="!mayBeCurator && showLanguages"
              id="assign-languages"
              :label="$t('Kuravimo kalba')"
              :hint="form.languages?.length ? undefined : languageFallback"
              :error="form.errors.languages"
              data-testid="assign-languages"
            >
              <StudyLanguageTags
                v-model="form.languages"
                :options="MENTORING_LANGUAGES"
                :label="$t('Kuravimo kalba')"
              />
            </FormFieldWrapper>

            <FormFieldWrapper
              v-if="!mayBeCurator && showStudyProgram"
              id="study_program_note"
              :label="$t('Studijų programos pastaba')"
              :hint="$t('Rodoma skliaustuose po pareigybės pavadinimo.')"
              :error="form.errors['study_program_note.lt'] || form.errors['study_program_note.en']"
            >
              <template #label-end>
                <FormLocaleSwitch v-model:locale="descriptionLocale" compact />
              </template>
              <Input
                id="study_program_note"
                v-model="form.study_program_note[descriptionLocale]"
                maxlength="100"
                :placeholder="$t('pvz. 1 grupė')"
              />
            </FormFieldWrapper>
          </section>
        </div>

        <aside class="hidden lg:sticky lg:top-0 lg:block">
          <AssignDutyPublicPreview v-bind="previewProps" />
        </aside>
      </div>

      <template v-if="isEditing && !isExOfficio" #danger-zone>
        <div class="space-y-4">
          <div v-if="canEndTerm" class="flex items-start justify-between gap-3">
            <div>
              <p class="text-sm font-semibold text-foreground">
                {{ $t('Užbaigti pareigas šiandien') }}
              </p>
              <p class="text-xs text-muted-foreground">
                {{ $t('dutiables.assign.last_day_notice') }}
              </p>
            </div>
            <Button
              type="button"
              variant="outline"
              size="sm"
              class="shrink-0 u-touch"
              :disabled="form.processing"
              @click="endTermOpen = true"
            >
              <CalendarCheck class="size-4" />
              {{ $t('Užbaigti pareigas') }}
            </Button>
          </div>

          <div class="flex items-start justify-between gap-3">
            <div>
              <p class="text-sm font-semibold text-destructive">
                {{ $t('Ištrinti priskyrimą') }}
              </p>
              <p class="text-xs text-muted-foreground">
                {{
                  $t(
                    'Pareigybės laikotarpis bus pašalintas. Jei narys tik baigė eiti pareigas, verčiau jas užbaik.',
                  )
                }}
              </p>
            </div>
            <Button
              type="button"
              variant="ghost"
              size="sm"
              class="shrink-0 text-destructive u-touch hover:bg-destructive/10 hover:text-destructive dark:hover:bg-destructive/10"
              :disabled="form.processing"
              @click="deleteOpen = true"
            >
              <Trash2 class="size-4" />
              {{ $t('common.delete') }}
            </Button>
          </div>
        </div>
      </template>
    </SheetForm>

    <ConfirmDialog
      v-model:open="endTermOpen"
      :title="$t('Užbaigti pareigas šiandien?')"
      :description="$t('dutiables.assign.last_day_notice')"
      :confirm-label="$t('Užbaigti pareigas')"
      @confirm="endTerm"
    />
    <ConfirmDialog
      v-model:open="deleteOpen"
      :title="$t('Ištrinti priskyrimą?')"
      :description="$t('Pareigybės laikotarpis bus pašalintas.')"
      :confirm-label="$t('common.delete')"
      destructive
      @confirm="deleteOccupancy"
    />

    <AccessChangeWarningDialog
      :open="accessWarningOpen"
      :report="accessWarningReport"
      @update:open="accessWarningOpen = $event"
      @confirm="accessWarningConfirm"
      @cancel="accessWarningCancel"
    />
  </div>
</template>

<script setup lang="ts">
import { router, useForm, usePage } from '@inertiajs/vue3';
import { Briefcase, CalendarCheck, Sparkles, Trash2 } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, watch } from 'vue';

import AccessChangeWarningDialog from '@/Components/AdminForms/AccessChangeWarningDialog.vue';
import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import PersonPhotoField from '@/Components/AdminForms/PersonPhotoField.vue';
import StudyLanguageTags from '@/Components/AdminForms/StudyLanguageTags.vue';
import StudyScopeSelect from '@/Components/AdminForms/StudyScopeSelect.vue';
import UserAvatar from '@/Components/Avatars/UserAvatar.vue';
import InflectedDutyName from '@/Components/Duties/InflectedDutyName.vue';
import ConfirmDialog from '@/Components/Patterns/ConfirmDialog.vue';
import FormCallout from '@/Components/Patterns/FormCallout.vue';
import FormLocaleSwitch from '@/Components/Patterns/FormLocaleSwitch.vue';
import SheetForm from '@/Components/Patterns/SheetForm.vue';
import UserSearchField, { type MemberHit } from '@/Components/Pickers/UserSearchField.vue';
import TiptapEditor from '@/Components/TipTap/TiptapEditor.vue';
import { Button } from '@/Components/ui/button';
import { Checkbox } from '@/Components/ui/checkbox';
import { DatePicker } from '@/Components/ui/date-picker';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { NativeSelect, type NativeSelectOption } from '@/Components/ui/native-select';
import { useAccessChangeGuard } from '@/Composables/useAccessChangeGuard';
import { cadenceStartFor, useDutyCadences, type DutyCadence } from '@/Composables/useDutyCadences';
import { useLiveValidation } from '@/Composables/useLiveValidation';
import { getTranslatedValue } from '@/Composables/useTranslatedTitle';
import type {
  AssignmentDuty,
  AssignmentTerm,
  AssignmentUser,
  ExistingTerm,
} from '@/Types/DutyAssignment';
import type { ImageData } from '@/Types/media';
import { formatDate, todayIso } from '@/Utils/dateTime';
import { entityText } from '@/Utils/entityText';
import { isCuratorDuty, termStatus } from '@/Utils/occupancy';
import {
  inheritedLanguages,
  MENTORING_LANGUAGES,
  offersMentoringLanguage,
  studyLanguagesLabel,
  type StudyLanguage,
} from '@/Utils/studyLanguages';

import AssignDutyPublicPreview from './AssignDutyPublicPreview.vue';
import DutySearchField, { type DutyHit } from './DutySearchField.vue';

/** A padalinys the duty offers seats to, with its current count. */
export interface QuotaTenant {
  id: number;
  shortname: string;
  quota: number | null;
  occupied: number;
}

interface DescriptionText {
  lt: string;
  en: string;
}

const CUSTOM_DATES = 'custom';

const props = withDefaults(
  defineProps<{
    open: boolean;
    /** Fixed duty. Omit (with no `dutiable`) and the sheet asks which duty — the user-record entry point. */
    duty?: AssignmentDuty | null;
    /** The term being edited; omit to assign a new member. */
    dutiable?: AssignmentTerm | null;
    /** Pre-selected member. Without a fixed duty it is the fixed side and the sheet asks for the duty. */
    user?: AssignmentUser | MemberHit | null;
    /** Offered programmes; narrowed to the chosen duty's tenant when the duty is picked in the sheet. */
    studyPrograms?: {
      id: string;
      name: unknown;
      degree?: string | null;
      tenant_id?: number | null;
      languages?: string[] | null;
    }[];
    existingTerms?: ExistingTerm[];
    delegatedSeatTenants?: Record<string, number> | null;
    /** Padaliniai the seat may count toward; the picker shows only with `canAssignQuota`. */
    quotaTenants?: QuotaTenant[];
    canAssignQuota?: boolean;
  }>(),
  {
    duty: null,
    dutiable: null,
    user: null,
    studyPrograms: () => [],
    existingTerms: () => [],
    delegatedSeatTenants: null,
    quotaTenants: () => [],
    canAssignQuota: false,
  },
);

const emit = defineEmits<{
  (e: 'update:open', value: boolean): void;
  (e: 'success'): void;
}>();

const {
  report: accessWarningReport,
  open: accessWarningOpen,
  guardedSubmit,
  confirm: accessWarningConfirm,
  cancel: accessWarningCancel,
} = useAccessChangeGuard();

const isEditing = computed(() => !!props.dutiable);
const pickDuty = computed(() => !props.duty && !props.dutiable);
const pickMember = computed(() => !isEditing.value && !(pickDuty.value && props.user));
const chosenDuty = ref<DutyHit | null>(null);
/** Another duty this term is being moved to; its dates and texts stay. */
const moving = ref(false);
const targetDuty = ref<DutyHit | null>(null);
const isExOfficio = computed(() => !!props.dutiable?.via_dutiable_id);
const dutyContext = computed(() => props.duty ?? props.dutiable?.duty ?? null);
const canEndTerm = computed(
  () => !!props.dutiable && termStatus(props.dutiable ?? {}) === 'current',
);

const sheetTitle = computed(() => {
  if (isEditing.value) {
    return entityText('edit', 'dutiable');
  }

  return pickDuty.value ? entityText('add', 'duty') : $t('Priskirti');
});
const sheetDescription = computed(() => {
  if (isEditing.value) {
    return $t('Pakeisk laikotarpį ar papildomą informaciją apie šį priskyrimą.');
  }

  return pickDuty.value
    ? $t('Pasirink pareigybę ir kadenciją, kurią narys ją ėjo ar eina.')
    : $t('Pasirink narį ir kadenciją — dabartinę ar ankstesnę.');
});

const page = usePage();
const canCreateMember = computed(() =>
  Boolean(
    (page.props.auth as { can?: { create?: { user?: boolean } } } | undefined)?.can?.create?.user,
  ),
);

/** Duty types are known on the duty record and from search; elsewhere the old behaviour stays. */
const dutyTypeIds = computed<number[] | null>(() => {
  if (pickDuty.value) {
    return chosenDuty.value?.typeIds ?? null;
  }
  if (targetDuty.value) {
    return targetDuty.value.typeIds ?? null;
  }

  const types = dutyContext.value?.types;

  return Array.isArray(types)
    ? types.map((type) => Number(type.id)).filter((id): id is number => Number.isInteger(id))
    : null;
});

const availableStudyPrograms = computed(() => {
  const tenantId = chosenDuty.value?.homeTenantId;

  if (!pickDuty.value || !tenantId) {
    return props.studyPrograms;
  }

  return props.studyPrograms.filter((program) => program.tenant_id === tenantId);
});
// Hidden when the duty is picked in the sheet: its padaliniai are not known there.
const showQuotaTenant = computed(
  () =>
    props.canAssignQuota && !pickDuty.value && !targetDuty.value && props.quotaTenants.length > 0,
);
const quotaTenantOptions = computed<NativeSelectOption[]>(() =>
  props.quotaTenants.map((tenant) => ({
    value: tenant.id,
    label:
      tenant.quota === null
        ? tenant.shortname
        : `${tenant.shortname} · ${tenant.occupied}/${tenant.quota}`,
  })),
);

const saveLabel = computed(() => (isEditing.value ? $t('common.save') : $t('Priskirti')));

// A programme only means something on a curator's term; one already set is never hidden.
const mayBeCurator = computed(
  () =>
    dutyTypeIds.value === null ||
    isCuratorDuty(dutyTypeIds.value, (page.props.curatorDutyTypeIds as number[] | undefined) ?? []),
);
const takesCuratorLeadPhoto = computed(() =>
  isCuratorDuty(
    dutyTypeIds.value,
    (page.props.integrationCoordinatorTypeIds as number[] | undefined) ?? [],
  ),
);
const languagePrograms = computed(() =>
  availableStudyPrograms.value.filter((program) =>
    form.study_program_ids.includes(String(program.id)),
  ),
);
const offersLanguage = computed(() =>
  offersMentoringLanguage(languagePrograms.value, form.study_degrees),
);
/** A language saved earlier stays visible, so it can still be removed. */
const showLanguages = computed(
  () => !!props.dutiable?.languages?.length || (mayBeCurator.value && offersLanguage.value),
);
const showStudyProgram = computed(
  () =>
    availableStudyPrograms.value.length > 0 &&
    (mayBeCurator.value ||
      !!props.dutiable?.study_programs?.length ||
      !!props.dutiable?.study_degrees?.length ||
      hasText(asNote(props.dutiable?.study_program_note))),
);

const asDescription = (value: unknown): DescriptionText => {
  // A localized string means the payload was not the full translation map; keep it rather than blanking it on save.
  if (typeof value === 'string') {
    return { lt: value, en: '' };
  }

  const text = (value && typeof value === 'object' ? value : {}) as Partial<DescriptionText>;

  return { lt: text.lt ?? '', en: text.en ?? '' };
};

const asNote = (value: unknown): DescriptionText => asDescription(value);

const initialValues = () => ({
  duty_id: String(dutyContext.value?.id ?? props.dutiable?.duty_id ?? ''),
  user_id: String(props.user?.id ?? props.dutiable?.dutiable_id ?? ''),
  start_date: props.dutiable?.start_date
    ? String(props.dutiable.start_date).slice(0, 10)
    : todayIso(),
  end_date: props.dutiable?.end_date
    ? String(props.dutiable.end_date).slice(0, 10)
    : (null as string | null),
  study_program_ids: (props.dutiable?.study_programs ?? []).map((program) => String(program.id)),
  study_degrees: [...(props.dutiable?.study_degrees ?? [])],
  languages: (props.dutiable?.languages ?? null) as StudyLanguage[] | null,
  additional_email: props.dutiable?.additional_email ?? '',
  photo_media: props.dutiable?.photo_media ?? null,
  curator_lead_photo_media: props.dutiable?.curator_lead_photo_media ?? null,
  study_program_note: asNote(props.dutiable?.study_program_note),
  description: asDescription(props.dutiable?.description),
  use_original_duty_name: Boolean(props.dutiable?.use_original_duty_name),
  tenant_id: (props.dutiable?.tenant_id ?? null) as number | null,
  new_user: null as { name: string; email: string | null } | null,
  acknowledge_access_change: false,
  add_base_term: false,
});

const hasText = (text: DescriptionText) => text.lt.trim() !== '' || text.en.trim() !== '';

const form = useForm(initialValues()).withPrecognition(() =>
  isEditing.value
    ? { method: 'patch', url: route('dutiables.update', props.dutiable!.id) }
    : { method: 'post', url: route('dutiables.store') },
);
const { check } = useLiveValidation(form);

type AssignmentOptions = {
  base_term_missing: { duty_id: string; name: string } | null;
  can_add_base_term: boolean;
};

const baseTermMissing = ref<AssignmentOptions['base_term_missing']>(null);
const canAddBaseTerm = ref(false);
const checkingBaseTerm = ref(false);
let previewVersion = 0;
const addBaseTermByDefault = ref(true);

function setAddBaseTerm(value: boolean) {
  addBaseTermByDefault.value = value;
  form.add_base_term = value;
}

/** Resending an untouched photo would undo a focal point changed elsewhere since this sheet opened. */
const sendsPhoto = (field: 'photo_media' | 'curator_lead_photo_media', photo: ImageData | null) =>
  !props.dutiable || JSON.stringify(photo) !== JSON.stringify(props.dutiable[field] ?? null);

form.transform(
  ({ new_user: newUser, tenant_id: tenantId, photo_media, curator_lead_photo_media, ...data }) => ({
    ...data,
    ...(sendsPhoto('photo_media', photo_media) ? { photo_media } : {}),
    ...(takesCuratorLeadPhoto.value &&
    sendsPhoto('curator_lead_photo_media', curator_lead_photo_media)
      ? { curator_lead_photo_media }
      : {}),
    ...(newUser ? { new_user: newUser } : {}),
    ...(showQuotaTenant.value && !isExOfficio.value ? { tenant_id: tenantId } : {}),
    description: hasText(data.description) ? data.description : null,
    study_program_note: hasText(data.study_program_note) ? data.study_program_note : null,
  }),
);

const descriptionLocale = ref<'lt' | 'en'>('lt');

const member = ref<MemberHit | null>(null);

const initialMember = (): MemberHit | null => {
  const known = props.user ?? props.dutiable?.user ?? props.dutiable?.dutiable ?? null;

  return known && typeof known.name === 'string'
    ? { ...known, id: String(known.id), name: known.name, email: known.email ?? undefined }
    : null;
};

watch(member, (hit) => {
  const userId = hit && !hit.isNew ? String(hit.id) : '';
  const previous = form.user_id || form.new_user?.name;
  if (previous && previous !== (userId || hit?.name)) {
    // Photos belong to one person.
    form.photo_media = null;
    form.curator_lead_photo_media = null;
  }
  form.user_id = userId;
  form.new_user = hit?.isNew ? { name: hit.name, email: hit.email ?? null } : null;
});

watch(chosenDuty, (hit) => {
  form.duty_id = hit ? hit.id : '';
  // A programme belongs to one tenant, so a previous choice may no longer be on offer.
  form.study_program_ids = [];
  form.study_degrees = [];
});

watch(targetDuty, (hit) => {
  form.duty_id = hit?.id ?? initialValues().duty_id;
  form.clearErrors('duty_id', 'tenant_id');
});

const toggleMove = () => {
  moving.value = !moving.value;
  targetDuty.value = null;
};

const selectedCadence = ref<string>(CUSTOM_DATES);
// A new term defaults to the current cadence once the list arrives.
const awaitingDefaultCadence = ref(false);

// Reset chosenDuty before cadenceDutyId evaluates on reopen so a prior selection never refetches.
watch(
  () => props.open,
  (isOpen) => {
    if (!isOpen) {
      return;
    }

    form.defaults(initialValues());
    form.reset();
    form.clearErrors();
    member.value = initialMember();
    chosenDuty.value = null;
    targetDuty.value = null;
    moving.value = false;
    descriptionLocale.value = 'lt';
    selectedCadence.value = CUSTOM_DATES;
    awaitingDefaultCadence.value = !isEditing.value;
  },
  { immediate: true },
);

const cadenceDutyId = computed(() => {
  if (!props.open || isExOfficio.value) {
    return null;
  }

  return (
    (pickDuty.value ? chosenDuty.value?.id : (targetDuty.value?.id ?? dutyContext.value?.id)) ??
    null
  );
});

const { cadences, dutyMeta } = useDutyCadences(cadenceDutyId);

watch(cadenceDutyId, (dutyId) => {
  if (dutyId) {
    selectedCadence.value = CUSTOM_DATES;
    awaitingDefaultCadence.value = !isEditing.value;
  }
});

/** Joining mid-term starts today; a past or future term is recorded in full. */
const presetFor = (cadence: DutyCadence) => ({
  start: cadenceStartFor(cadence, todayIso()),
  end: cadence.end_date,
});

const matchingCadence = () =>
  cadences.value.find((cadence) => {
    const preset = presetFor(cadence);
    const exact = form.start_date === cadence.start_date && form.end_date === cadence.end_date;

    return exact || (form.start_date === preset.start && form.end_date === preset.end);
  });

watch(cadences, (list) => {
  if (list.length === 0) {
    return;
  }

  if (awaitingDefaultCadence.value) {
    awaitingDefaultCadence.value = false;
    const current = list.find((cadence) => cadence.is_current);

    if (current) {
      applyCadence(current);
      return;
    }
  }

  selectedCadence.value = matchingCadence()?.id ?? CUSTOM_DATES;
});

function applyCadence(cadence: DutyCadence) {
  const preset = presetFor(cadence);
  selectedCadence.value = cadence.id;
  form.start_date = preset.start;
  form.end_date = preset.end;
}

function selectCadence(value: string | number | null | undefined) {
  selectedCadence.value = String(value ?? CUSTOM_DATES);
  const cadence = cadences.value.find((option) => option.id === selectedCadence.value);

  if (cadence) {
    applyCadence(cadence);
  }
}

const cadenceOptions = computed<NativeSelectOption[]>(() =>
  cadences.value.length === 0
    ? []
    : [
        ...cadences.value.map((cadence) => ({
          value: cadence.id,
          label: cadence.is_current ? `${cadence.label} (${$t('dabartinė')})` : cadence.label,
        })),
        { value: CUSTOM_DATES, label: $t('Kitos datos') },
      ],
);

const cadenceHint = computed(() => {
  const cadence = cadences.value.find((option) => option.id === selectedCadence.value);

  if (!cadence) {
    return $t('Nurodyk datas pats.');
  }

  if (cadence.start_meeting) {
    return $t('cadences.begins_with', {
      meeting: cadence.start_meeting.title,
      date: cadence.start_date,
    });
  }
  if (cadence.projected) {
    return $t('cadences.projected', { start: cadence.start_date, end: cadence.end_date });
  }

  return cadenceStartFor(cadence, todayIso()) !== cadence.start_date
    ? $t('Nuo šiandien iki kadencijos pabaigos.')
    : $t('Visa kadencija: :start – :end.', { start: cadence.start_date, end: cadence.end_date });
});

const takenInRange = computed(() => {
  if (dutyContext.value?.contacts_grouping === 'study_program') {
    return [];
  }
  const start = form.start_date || todayIso();
  const end = form.end_date;
  const selectedTenant = form.tenant_id ? Number(form.tenant_id) : null;

  return props.existingTerms
    .filter((term) => {
      const tenant =
        !showQuotaTenant.value && props.delegatedSeatTenants
          ? props.delegatedSeatTenants[term.user_id]
          : selectedTenant;

      const termStart = term.start_date?.slice(0, 10) ?? '';
      const termEnd = term.end_date?.slice(0, 10);

      return (
        !term.via_dutiable_id &&
        (term.tenant_id ?? null) === tenant &&
        (!end || termStart <= end) &&
        (!termEnd || (termEnd >= termStart && termEnd >= start))
      );
    })
    .map((term) => term.user_id);
});

// The picker speaks UTC-noon Dates; the API and the form speak YYYY-MM-DD.
const syncCadenceToDates = () => {
  selectedCadence.value = matchingCadence()?.id ?? CUSTOM_DATES;
};
const startDate = computed({
  get: () => form.start_date,
  set: (value: Date | undefined) => {
    form.start_date = value ? formatDate(value) : '';
    syncCadenceToDates();
  },
});
const endDate = computed({
  get: () => form.end_date,
  set: (value: Date | undefined) => {
    form.end_date = value ? formatDate(value) : null;
    syncCadenceToDates();
  },
});

const programOptions = computed(() =>
  availableStudyPrograms.value.map((program) => ({
    value: String(program.id),
    name: getTranslatedValue(program.name),
    degree: program.degree,
  })),
);
const studyScopeError = computed(
  () =>
    Object.entries(form.errors).find(([field]) => /^study_(program_ids|degrees)/.test(field))?.[1],
);

watch(showLanguages, (shown) => {
  if (!shown) form.languages = null;
});
const languageFallback = computed(() => {
  const chosen = languagePrograms.value;
  const language = studyLanguagesLabel(inheritedLanguages(chosen)).toLowerCase();

  return chosen.length === 0
    ? $t('Nepasirinkus laikoma, kad kuruojama :language kalba.', { language })
    : $t('Nepasirinkus nustatoma pagal studijų programas: :language.', { language });
});

const selectedPreviewPrograms = computed(() => {
  const byId = new Map(
    availableStudyPrograms.value.map((program) => [String(program.id), program]),
  );
  const savedById = new Map(
    (props.dutiable?.study_programs ?? []).map((program) => [String(program.id), program]),
  );

  return form.study_program_ids
    .map((id) => {
      const program = byId.get(id) ?? savedById.get(id);
      if (!program) {
        return null;
      }

      return {
        id: String(program.id),
        name: getTranslatedValue(program.name),
        degree: program.degree,
        languages: program.languages,
      };
    })
    .filter((program): program is NonNullable<typeof program> => program !== null);
});

const previewProps = computed(() => ({
  member: member.value ?? props.user ?? props.dutiable?.user ?? props.dutiable?.dutiable ?? null,
  dutyId: targetDuty.value?.id ?? dutyContext.value?.id ?? chosenDuty.value?.id ?? '',
  dutyName: targetDuty.value?.name ?? dutyContext.value?.name ?? chosenDuty.value?.name ?? '',
  dutyEmail:
    (targetDuty.value ?? dutyContext.value)?.email ??
    chosenDuty.value?.email ??
    dutyMeta.value?.email ??
    null,
  dutyDescription:
    (targetDuty.value ? null : dutyContext.value?.description) ??
    dutyMeta.value?.description ??
    null,
  photoMedia: form.photo_media,
  additionalEmail: form.additional_email,
  useOriginalDutyName: form.use_original_duty_name,
  selectedPrograms: selectedPreviewPrograms.value,
  studyDegrees: form.study_degrees,
  studyProgramNote: form.study_program_note,
  languages: form.languages,
  mayBeCurator: mayBeCurator.value,
  termDescription: form.description,
  locale: descriptionLocale.value,
}));

watch(
  () => [props.open, form.duty_id, form.user_id, form.new_user],
  () => {
    addBaseTermByDefault.value = true;
  },
);

watch(
  () => [
    props.open,
    form.duty_id,
    form.user_id,
    form.new_user,
    form.start_date,
    form.end_date,
    form.tenant_id,
  ],
  () => {
    const version = ++previewVersion;
    baseTermMissing.value = null;
    canAddBaseTerm.value = false;
    form.add_base_term = false;
    checkingBaseTerm.value = false;
    form.clearErrors('add_base_term');

    if (
      !props.open ||
      form.processing ||
      isExOfficio.value ||
      !form.duty_id ||
      !(form.user_id || form.new_user) ||
      !form.start_date
    ) {
      return;
    }

    const fields = ['user_id', 'new_user.email', 'start_date', 'end_date', 'tenant_id'] as const;
    if (isEditing.value) {
      if (form.isDirty) {
        check(targetDuty.value ? ['duty_id', ...fields] : [...fields]);
      }
      return;
    }

    checkingBaseTerm.value = true;
    form.validate({
      only: fields,
      onPrecognitionSuccess: ({ headers }) => {
        if (version !== previewVersion || !headers['duty-assignment-options']) {
          return;
        }

        const options = JSON.parse(headers['duty-assignment-options']) as AssignmentOptions;
        baseTermMissing.value = options.base_term_missing;
        canAddBaseTerm.value = options.can_add_base_term;
        form.add_base_term = options.can_add_base_term && addBaseTermByDefault.value;
      },
      onFinish: () => {
        if (version === previewVersion) {
          checkingBaseTerm.value = false;
        }
      },
    });
  },
  { immediate: true },
);

const endTermOpen = ref(false);
const deleteOpen = ref(false);

/** A self-lockout warning comes back as a flash on a *successful* visit; nothing was saved. */
const wasBlockedByAccessWarning = () =>
  !!(usePage().props.flash as { access_change_warning?: unknown } | undefined)
    ?.access_change_warning;

const finish = () => {
  if (wasBlockedByAccessWarning()) {
    return;
  }

  emit('update:open', false);
  emit('success');
};

const submit = () => {
  if (checkingBaseTerm.value) {
    return;
  }

  guardedSubmit((acknowledge) => {
    form.acknowledge_access_change = acknowledge;

    const options = { preserveScroll: true, onSuccess: finish };

    if (isEditing.value) {
      form.patch(route('dutiables.update', props.dutiable!.id), options);
    } else {
      form.post(route('dutiables.store'), options);
    }
  });
};

const endTerm = () => {
  form.end_date = todayIso();
  submit();
};

const deleteOccupancy = () => {
  if (!props.dutiable) {
    return;
  }

  guardedSubmit((acknowledge) => {
    router.delete(route('dutiables.destroy', props.dutiable!.id), {
      data: { acknowledge_access_change: acknowledge, stay: true },
      preserveScroll: true,
      onSuccess: finish,
    });
  });
};
</script>
