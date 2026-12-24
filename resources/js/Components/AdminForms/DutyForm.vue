<template>
  <FormPage
    :title="dutyTitle"
    :bar-title
    :head-title="barTitle"
    :lead="isEditing ? (duty?.institution?.short_name ?? duty?.institution?.name) : undefined"
    :entity-type="ModelEnum.DUTY"
    :required-note="canEditDuty"
    :activity-subject="duty?.id ? { type: 'duty', id: duty.id } : undefined"
    :created-at="duty?.created_at"
    :updated-at="duty?.updated_at"
    :back-href="backHref ?? (isEditing && duty?.id ? route('duties.show', duty.id) : route('duties.index'))"
    :back-label="$t('Pareigybės')"
    :processing="form.processing"
    :dirty="form.isDirty"
    :errors="form.errors"
    :field-ids
    :mode="!canEditDuty ? 'view' : isEditing ? 'edit' : 'create'"
    :locale="activeLocale"
    :available-locales="canEditDuty ? ['lt', 'en'] : []"
    :missing-locale-counts
    @update:locale="activeLocale = $event"
    @submit="emit('submit:form', form)"
  >
    <template v-if="isEditing" #title-status>
      <StatusBadge :status="operatingStatuses[(duty.is_active ?? true) ? 'active' : 'inactive']" />
    </template>

    <template #title>
      <InflectedDutyName :name="dutyTitle" :locale="activeLocale" />
    </template>

    <!-- Cross tenant duty alert -->
    <div
      v-if="!canEditDuty"
      class="rounded-md border border-status-attention-border bg-status-attention-surface p-4 text-xs text-status-attention"
    >
      {{ $t('forms.fields.cross_tenant_duty_notice') }}
    </div>

    <template v-if="canEditDuty">
      <!-- Title input -->
      <FormFieldWrapper
        id="duty-name"
        :label="$t('Pavadinimas')"
        required
        :error="form.errors[`name.${activeLocale}`]"
        :hint="$t('forms.helpers.duty_name_inflected_hint')"
      >
        <Input
          id="duty-name"
          v-model="form.name[activeLocale]"
          :placeholder="FIELD_EXAMPLES.duty[activeLocale]"
        />
      </FormFieldWrapper>

      <DutyFormerNamesField
        v-if="showFormerNames"
        v-model:open="formerNamesOpen"
        :rows="form.former_names"
        :error="formerNamesError"
        @add="addFormerName"
        @remove="removeFormerName"
      />

      <!-- Duplicate Duty Warning -->
      <DuplicateDutyWarning
        :matches="duplicateMatches"
        :current-duty-id="duty?.id ?? null"
        class="mt-2"
      />

      <!-- Email -->
      <FormFieldWrapper
        id="duty-email"
        :label="$t('Pareigybės el. paštas')"
        :error="form.errors.email"
      >
        <Input
          id="duty-email"
          v-model="form.email"
          type="email"
          placeholder="vusa@vusa.lt"
        />
      </FormFieldWrapper>

      <!-- Institution -->
      <FormFieldWrapper
        id="institution_id"
        :label="$t('Institucija')"
        required
        :error="form.errors.institution_id"
      >
        <InstitutionSelectDialog
          v-model:open="institutionDialogOpen"
          :institutions="assignableInstitutions"
          :initial-hits="institutionInitialHits"
          @confirm="onInstitutionConfirm"
        >
          <template #trigger>
            <Button
              id="institution_id"
              type="button"
              variant="field"
              class="w-full"
            >
              <span class="truncate" :class="{ 'text-muted-foreground': !selectedInstitution }">
                {{ selectedInstitution?.name ?? $t('Pasirinkti instituciją…') }}
              </span>
              <span class="flex shrink-0 items-center gap-2">
                <InactiveInstitutionBadge :active="selectedInstitution?.is_active" />
                <span
                  v-if="selectedInstitution?.tenant?.shortname"
                  class="rounded-sm border border-border bg-secondary px-1.5 py-0.5 text-xs font-medium text-muted-foreground"
                >
                  {{ selectedInstitution.tenant.shortname }}
                </span>
                <ChevronsUpDown class="size-4 opacity-50" />
              </span>
            </Button>
          </template>
        </InstitutionSelectDialog>
      </FormFieldWrapper>

      <!-- Description -->
      <FormFieldWrapper
        id="duty-description"
        :label="$t('Aprašymas')"
        :hint="$t('Aprašymas rodomas viešame puslapyje prie pareigybės.')"
        :error="form.errors[`description.${activeLocale}`]"
      >
        <TiptapEditor :key="activeLocale" v-model="form.description[activeLocale]" tools="description" html />
      </FormFieldWrapper>
    </template>

    <DutyAssignableTenantsSection
      v-if="showAssignableTenants"
      v-model:rows="form.assignable_tenants"
      :tenants="assignableTenants"
      :can-edit-duty
      :acting-tenant-ids="actingAssignableTenantIds"
      :picked-users="assignableTenantUsers"
      :ex-officio-members
      :holders="duty.current_users"
      :manage-href="duty.id ? route('duties.show', duty.id) : undefined"
      @clear="clearAssignableTenants"
    />

    <SpotlightPopover
      v-if="fillActions.length"
      :title="$t('Retesni laukai – formos apačioje')"
      :description="$t('Ankstesnius pavadinimus ir kitų padalinių atstovus pridėsi šiais mygtukais, kai jų prireiks.')"
      :is-dismissed="fillSpotlight.isDismissed.value"
      @dismiss="fillSpotlight.dismiss()"
    >
      <FormFillActions :actions="fillActions" />
    </SpotlightPopover>

    <!-- Aside Slot -->
    <template v-if="canEditDuty" #aside>
      <FormPanel
        :title="$t('Nustatymai')"
        :icon="Building2"
        collapsible
        :open="true"
        :invalid="Boolean(form.errors.is_active || form.errors.types || form.errors.contacts_grouping)"
      >
        <ActivityStatusField
          v-if="isEditing"
          id="duty-active"
          v-model="form.is_active"
          :error="form.errors.is_active"
          :hint="$t('Nebeveikianti pareigybė lieka su istorija, bet nebesiūloma priskiriant narius.')"
          data-testid="toggle-duty-active"
        />

        <FormFieldWrapper
          v-if="dutyTypes && dutyTypes.length > 0"
          id="duty-types"
          :label="$t('forms.fields.duty_type')"
          :error="form.errors.types"
        >
          <TypeTreeMultiSelect
            id="duty-types"
            v-model="selectedTypeIds"
            :types="dutyTypes"
            :placeholder="$t('forms.placeholders.select_category')"
          />
        </FormFieldWrapper>
        <div v-if="readonlyTypes.length" class="space-y-2 text-sm" data-testid="duty-readonly-types">
          <p class="text-xs font-semibold text-muted-foreground uppercase">
            {{ $t('forms.fields.duty_type') }}
          </p>
          <p v-for="type in readonlyTypes" :key="type.id">
            {{ type.title }}
          </p>
          <p class="text-xs text-muted-foreground">
            {{ $t('types.assignment_readonly') }}
          </p>
        </div>

        <!-- Contacts grouping -->
        <FormFieldWrapper
          id="contacts_grouping"
          :label="$t('Kontaktų rikiavimas')"
          :error="form.errors.contacts_grouping"
        >
          <FormSegmentedControl
            v-model="form.contacts_grouping"
            :options="contactsGroupingOptions"
            :label="$t('Kontaktų rikiavimas')"
            test-id-prefix="contacts-grouping"
          />
        </FormFieldWrapper>
      </FormPanel>

      <FormPanel
        v-model:open="extrasOpen"
        :title="$t('Papildomi nustatymai')"
        :icon="SlidersHorizontal"
        collapsible
        :summary="extrasSummary"
        :invalid="Boolean(form.errors.places_to_occupy)"
        data-testid="duty-extras-panel"
      >
        <!-- Ex-officio Target Duties -->
        <FormFieldWrapper
          v-if="assignableDuties && assignableDuties.length > 0"
          id="ex_officio_duties"
          :label="$t('forms.fields.ex_officio_duties')"
        >
          <CollectionSelectDialog
            v-model:open="exOfficioDialogOpen"
            collection="duties"
            multiple
            allow-empty
            :base-filter-by="exOfficioBaseFilterBy"
            :disabled-ids="exOfficioDisabledIds"
            :initial-hits="exOfficioInitialHits"
            :title="$t('forms.fields.ex_officio_duties')"
            :confirm-label="$t('Pasirinkti')"
            :search-placeholder="$t('Ieškoti pareigų pagal pavadinimą…')"
            @confirm="onExOfficioConfirm"
          >
            <template #trigger>
              <Button
                id="ex_officio_duties"
                type="button"
                variant="field"
                class="w-full"
              >
                <span class="truncate" :class="{ 'text-muted-foreground': selectedExOfficioDuties.length === 0 }">
                  {{ selectedExOfficioDuties.length > 0
                    ? selectedExOfficioDuties.map(d => d.name).join(', ')
                    : $t('forms.fields.ex_officio_duties') }}
                </span>
                <span class="flex shrink-0 items-center gap-2">
                  <span
                    v-if="selectedExOfficioDuties.length > 0"
                    class="rounded-sm border border-border bg-secondary px-1.5 py-0.5 text-xs font-semibold text-muted-foreground"
                  >
                    {{ selectedExOfficioDuties.length }}
                  </span>
                  <ChevronsUpDown class="size-4 opacity-50" />
                </span>
              </Button>
            </template>
          </CollectionSelectDialog>
        </FormFieldWrapper>

        <div ref="seatCountControls">
          <FormFieldWrapper
            v-if="seatCountExpanded || form.places_to_occupy != null || form.errors.places_to_occupy"
            id="places_to_occupy"
            :label="$t('Vietų skaičius')"
            :hint="$t('Informacinis skaičius, pvz., Parlamento vietos. Narių priskyrimo neriboja.')"
            :error="form.errors.places_to_occupy"
          >
            <NumberField
              id="places_to_occupy"
              v-model="form.places_to_occupy"
              :min="1"
              @update:model-value="seatCountSpotlight.dismiss()"
            />
            <Button
              type="button"
              variant="link"
              voice="sentence"
              class="justify-start px-0 text-xs text-muted-foreground"
              data-testid="duty-seats-clear"
              @click="clearSeatCount"
            >
              {{ $t('Išvalyti') }}
            </Button>
          </FormFieldWrapper>
          <SpotlightPopover
            v-else
            :title="$t('forms.fields.duty_seats_spotlight_title')"
            :description="$t('forms.fields.duty_seats_spotlight_body')"
            :is-dismissed="!extrasOpen || seatCountSpotlight.isDismissed.value"
            @dismiss="seatCountSpotlight.dismiss()"
          >
            <Button
              type="button"
              variant="outline"
              voice="sentence"
              data-testid="duty-seats-add"
              @click="addSeatCount"
            >
              <Plus class="size-4" aria-hidden="true" />
              {{ $t('forms.fields.add_duty_seats') }}
            </Button>
          </SpotlightPopover>
        </div>
      </FormPanel>
    </template>

    <!-- Danger Zone Slot -->
    <template v-if="isEditing && canEditDuty" #danger-zone>
      <FormDangerZone
        :label="$t('Ištrinti pareigybę')"
        :title="$t('Ištrinti pareigybę?')"
        :description="$t('Pareigybė bus visiškai pašalinta iš sistemos.')"
        @confirm="emit('delete')"
      />
    </template>
  </FormPage>
</template>

<script setup lang="ts">
import { computed, nextTick, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { Building2, ChevronsUpDown, History, Plus, SlidersHorizontal, Users } from '@lucide/vue';

import { operatingStatuses } from '@/Constants/statusIcons';
import StatusBadge from '@/Components/Patterns/StatusBadge.vue';
import InactiveInstitutionBadge from '@/Components/Institutions/InactiveInstitutionBadge.vue';
import FormPage from '@/Components/Layouts/FormPage.vue';
import { FormDangerZone, FormFillActions, FormPanel, type FormFillAction } from '@/Components/Patterns';
import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import { Input } from '@/Components/ui/input';
import { Button } from '@/Components/ui/button';
import { NumberField } from '@/Components/ui/number-field';
import FormSegmentedControl, { type FormSegmentOption } from '@/Components/Patterns/FormSegmentedControl.vue';
import { TypeTreeMultiSelect } from '@/Components/AdminForms/TypeTree';
import InstitutionSelectDialog from '@/Components/Pickers/InstitutionSelectDialog.vue';
import CollectionSelectDialog from '@/Components/Pickers/CollectionSelectDialog.vue';
import TiptapEditor from '@/Components/TipTap/TiptapEditor.vue';
import InflectedDutyName from '@/Components/Duties/InflectedDutyName.vue';
import DuplicateDutyWarning from '@/Components/AdminForms/DuplicateDutyWarning.vue';
import { useDuplicateDutyCheck } from '@/Components/AdminForms/useDuplicateDutyCheck';
import { getTranslatedValue } from '@/Composables/useTranslatedTitle';
import { ModelEnum } from '@/Types/enums';
import type { UserWithPivot } from '@/Types/DutyAssignment';
import { normalizeHit, type NormalizedSearchHit } from '@/Components/Search/adminSearchCollections';
import { formatDate, todayIso } from '@/Utils/dateTime';
import SpotlightPopover from '@/Components/Patterns/SpotlightPopover.vue';
import { useFeatureSpotlight } from '@/Composables/useFeatureSpotlight';
import { FIELD_EXAMPLES } from '@/Constants/I18n/Placeholders';

import ActivityStatusField from './ActivityStatusField.vue';
import DutyAssignableTenantsSection from './Duty/DutyAssignableTenantsSection.vue';
import DutyFormerNamesField from './Duty/DutyFormerNamesField.vue';
import { visibleAssignableTenantRows, type AssignableTenantRow, type FormerNameRow } from './Duty/dutyFormRows';

interface DutyPropType {
  id?: string;
  name?: { lt?: string; en?: string } | string;
  description?: { lt?: string; en?: string } | string;
  email?: string | null;
  institution_id?: string | null;
  places_to_occupy?: number | null;
  contacts_grouping?: string;
  is_active?: boolean;
  former_names?: Array<{ name: { lt?: string; en?: string }; used_until: string }>;
  types?: Array<{ id: number; title?: string }>;
  ex_officio_target_duties?: Array<{ id: string; name?: string }>;
  assignable_tenants?: Array<{ id: number; shortname?: string; pivot?: { quota?: number | null } }>;
  created_at?: string | null;
  updated_at?: string | null;
  institution?: { id?: string; name?: string; short_name?: string } | null;
  current_users?: UserWithPivot[];
}

const props = withDefaults(defineProps<{
  duty?: DutyPropType;
  dutyTypes?: App.Entities.DutyType[];
  assignableInstitutions?: App.Entities.Institution[];
  assignableTenants?: { id: number; shortname: string; type?: string }[];
  assignableDuties?: Array<{ id: string; name: string; institution?: App.Entities.Institution | Record<string, unknown> }>;
  assignableTenantUsers?: Record<number, string[]>;
  exOfficioMembers?: Array<{
    dutiable_id: string;
    user_id: string;
    name: string;
    profile_photo_path?: string | null;
    tenant_id: number | null;
    source_duty_name?: string | null;
  }>;
  actingAssignableTenantIds?: number[];
  canEditDuty?: boolean;
  rememberKey?: string;
  backHref?: string;
}>(), {
  duty: () => ({
    name: { lt: '', en: '' },
    description: { lt: '', en: '' },
    email: null,
    institution_id: null,
    places_to_occupy: null,
    contacts_grouping: 'none',
    types: [],
    ex_officio_target_duties: [],
    assignable_tenants: [],
  }),
  dutyTypes: () => [],
  assignableInstitutions: () => [],
  assignableTenants: () => [],
  assignableDuties: () => [],
  assignableTenantUsers: () => ({}),
  exOfficioMembers: () => [],
  actingAssignableTenantIds: () => [],
  // eslint-disable-next-line vue/no-boolean-default
  canEditDuty: true,
  rememberKey: undefined,
  backHref: undefined,
});

const emit = defineEmits<{
  (e: 'submit:form', form: ReturnType<typeof useForm>): void;
  (e: 'delete'): void;
}>();

const isEditing = computed(() => !!props.duty?.id);

const activeLocale = ref<'lt' | 'en'>('lt');

// Error keys that are not the id of the field they belong to.
const fieldIds = {
  'name.lt': 'duty-name',
  'name.en': 'duty-name',
  'description.lt': 'duty-description',
  'description.en': 'duty-description',
  'email': 'duty-email',
  'institution_id': 'institution_id',
  'places_to_occupy': 'places_to_occupy',
  'contacts_grouping': 'contacts_grouping',
  'types': 'duty-types',
  'former_names': 'duty-former-names',
};

// Form Initialization
const form = useForm({
  name: {
    lt: (typeof props.duty?.name === 'object' ? props.duty?.name?.lt : props.duty?.name) ?? '',
    en: (typeof props.duty?.name === 'object' ? props.duty?.name?.en : '') ?? '',
  },
  email: props.duty?.email ?? '',
  institution_id: props.duty?.institution_id ?? null,
  places_to_occupy: props.duty?.places_to_occupy ?? null,
  contacts_grouping: props.duty?.contacts_grouping ?? 'none',
  is_active: props.duty?.is_active ?? true,
  former_names: (props.duty?.former_names ?? []).map(former => ({
    name: { lt: former.name?.lt ?? '', en: former.name?.en ?? '' },
    used_until: String(former.used_until).slice(0, 10),
  })) as FormerNameRow[],
  description: {
    lt: (typeof props.duty?.description === 'object' ? props.duty?.description?.lt : props.duty?.description) ?? '',
    en: (typeof props.duty?.description === 'object' ? props.duty?.description?.en : '') ?? '',
  },
  types: (props.duty?.types?.map((t: { id: number }) => t.id) ?? []) as number[],
  ex_officio_target_duty_ids: (props.duty?.ex_officio_target_duties?.map((d: { id: string }) => d.id) ?? []) as string[],
  assignable_tenants: (props.duty?.assignable_tenants?.map((t: { id: number; pivot?: { quota?: number | null } }) => ({
    tenant_id: t.id,
    quota: t.pivot?.quota ?? null,
  })) ?? []) as AssignableTenantRow[],
});

const seatCountExpanded = ref(form.places_to_occupy != null);
const seatCountControls = ref<HTMLElement | null>(null);
const seatCountSpotlight = useFeatureSpotlight('duty-seat-count-v1');

async function addSeatCount() {
  seatCountExpanded.value = true;
  form.places_to_occupy = 1;
  void seatCountSpotlight.dismiss();
  await nextTick();
  seatCountControls.value?.querySelector<HTMLInputElement>('input')?.focus();
}

async function clearSeatCount() {
  form.places_to_occupy = null;
  form.clearErrors('places_to_occupy');
  seatCountExpanded.value = false;
  void seatCountSpotlight.dismiss();
  await nextTick();
  seatCountControls.value?.querySelector<HTMLButtonElement>('[data-testid="duty-seats-add"]')?.focus();
}

const barTitle = computed(() => isEditing.value
  ? getTranslatedValue(props.duty.name, undefined, $t('Pareigybė'))
  : $t('Nauja pareigybė'));

const dutyTitle = computed(() => form.name[activeLocale.value].trim()
  || (isEditing.value ? $t('Pareigybė') : $t('Nauja pareigybė')));

// Missing translation counts
const missingLocaleCounts = computed(() => ({
  lt: !form.name.lt ? 1 : 0,
  en: !form.name.en ? 1 : 0,
}));

// Renaming keeps the old name for the terms that ran under it; removing that row opts out.
const originalName = {
  lt: (typeof props.duty?.name === 'object' ? props.duty?.name?.lt : props.duty?.name) ?? '',
  en: (typeof props.duty?.name === 'object' ? props.duty?.name?.en : '') ?? '',
};
const keepFormerName = ref(true);
const renamedFrom = computed(() => (isEditing.value && originalName.lt.trim() !== '' && form.name.lt.trim() !== originalName.lt.trim()
  ? originalName.lt
  : null));

const yesterdayIso = () => {
  const date = new Date(`${todayIso()}T12:00:00Z`);
  date.setUTCDate(date.getUTCDate() - 1);

  return formatDate(date);
};

const formerNamesOpen = ref(false);
const formerNamesRevealed = ref(false);
const showFormerNames = computed(() => isEditing.value && props.canEditDuty && (form.former_names.length > 0 || formerNamesRevealed.value));
const formerNamesError = computed(() => Object.entries(form.errors as Record<string, string>)
  .find(([key]) => key.startsWith('former_names'))?.[1]);

watch(renamedFrom, () => {
  keepFormerName.value = true;
});

watch([renamedFrom, keepFormerName], ([from, keep]) => {
  const manual = form.former_names.filter(former => !former.auto);

  form.former_names = from && keep
    ? [{ name: { ...originalName }, used_until: yesterdayIso(), auto: true }, ...manual]
    : manual;
  if (from && keep) {
    formerNamesOpen.value = true;
  }
});

const addFormerName = async () => {
  formerNamesRevealed.value = true;
  formerNamesOpen.value = true;
  form.former_names.push({ name: { lt: '', en: '' }, used_until: yesterdayIso() });
  await nextTick();
  document.getElementById(`former-name-lt-${form.former_names.length - 1}`)?.focus();
};

const removeFormerName = (index: number) => {
  if (form.former_names[index]?.auto) {
    keepFormerName.value = false;
    return;
  }
  form.former_names.splice(index, 1);
};

// Duplicate duty check composable
const { matches: duplicateMatches } = useDuplicateDutyCheck(
  () => form.name.lt,
  () => form.institution_id,
  () => props.duty?.id ?? null,
);

// Institution selection
const institutionDialogOpen = ref(false);
const selectedInstitution = computed(() => {
  if (!form.institution_id) return null;
  return props.assignableInstitutions?.find(i => String(i.id) === String(form.institution_id)) ?? null;
});

const institutionInitialHits = computed<NormalizedSearchHit[]>(() => {
  if (!selectedInstitution.value) return [];
  const inst = selectedInstitution.value;
  return [normalizeHit('institutions', {
    id: String(inst.id),
    name_lt: inst.name,
    tenant_shortname: inst.tenant?.shortname,
    is_active: inst.is_active === undefined ? true : Boolean(inst.is_active),
  })];
});

// Hits carry a collection-prefixed `id`; the record's own id is `recordId`.
const onInstitutionConfirm = (hits: NormalizedSearchHit[]) => {
  if (hits.length > 0) {
    form.institution_id = hits[0].recordId;
  }
};

// Holders only carry a unit when other units delegate them; a saved choice stays visible until changed.
const contactsGroupingOptions = computed<FormSegmentOption<string>[]>(() => [
  { value: 'none', label: $t('Numatytasis') },
  { value: 'study_program', label: $t('Pagal studijų programą') },
  ...(form.assignable_tenants.length > 0 || form.contacts_grouping === 'tenant'
    ? [{ value: 'tenant', label: $t('Pagal padalinį') }]
    : []),
]);

const readonlyTypes = computed(() => (props.duty?.types ?? []).filter(type =>
  !(props.dutyTypes ?? []).some(option => Number(option.id) === Number(type.id))));

const selectedTypeIds = computed({
  get: () => (form.types ?? []).map(Number),
  set: (ids: Array<number | string>) => {
    form.types = [...new Set([
      ...readonlyTypes.value.map(type => Number(type.id)),
      ...ids.map(Number),
    ])];
  },
});

// Ex-officio Target Duties
const exOfficioDialogOpen = ref(false);
const exOfficioBaseFilterBy = computed(() => {
  if (!props.duty?.id) return '';
  return `id:!=${props.duty.id}`;
});
const exOfficioDisabledIds = computed(() => new Set(props.duty?.id ? [`duties-${props.duty.id}`] : []));

const selectedExOfficioDuties = computed(() => {
  const ids = new Set(form.ex_officio_target_duty_ids.map(String));
  return (props.assignableDuties ?? []).filter(d => ids.has(String(d.id)));
});

const extrasOpen = ref(false);
/** What the closed panel holds. */
const extrasSummary = computed(() => [
  ...selectedExOfficioDuties.value.map(duty => duty.name),
  ...(form.places_to_occupy == null ? [] : [`${$t('Vietų skaičius')}: ${form.places_to_occupy}`]),
].join(' · '));

const exOfficioInitialHits = computed<NormalizedSearchHit[]>(() =>
  selectedExOfficioDuties.value.map(d => normalizeHit('duties', {
    id: String(d.id),
    name_lt: d.name,
    institution_name_lt: d.institution?.name,
    institution_is_active: d.institution?.is_active === undefined ? undefined : Boolean(d.institution.is_active),
  })));

const onExOfficioConfirm = (hits: NormalizedSearchHit[]) => {
  form.ex_officio_target_duty_ids = hits.map(h => h.recordId);
};

// Assignable Tenants (Delegated Seats): rare, so hidden until offered; stays open until save once revealed.
const assignableTenantsRevealed = ref(false);
const showAssignableTenants = computed(() => (props.assignableTenants?.length ?? 0) > 0 && (props.canEditDuty
  ? form.assignable_tenants.length > 0 || assignableTenantsRevealed.value
  : visibleAssignableTenantRows(form.assignable_tenants, false, props.actingAssignableTenantIds).length > 0));

const revealAssignableTenants = async () => {
  assignableTenantsRevealed.value = true;
  await nextTick();
  document.getElementById('assignable-tenants')?.focus();
};

const clearAssignableTenants = () => {
  form.assignable_tenants = [];
  assignableTenantsRevealed.value = false;
  if (form.contacts_grouping === 'tenant') {
    form.contacts_grouping = 'none';
  }
};

const fillSpotlight = useFeatureSpotlight('duty-form-fill-actions-v1');

const fillActions = computed<FormFillAction[]>(() => {
  if (!props.canEditDuty) {
    return [];
  }

  const actions: FormFillAction[] = [];
  if (isEditing.value && !showFormerNames.value) {
    actions.push({ key: 'former-names', label: $t('Pridėti ankstesnį pavadinimą'), icon: History, run: () => {
      void fillSpotlight.dismiss();
      void addFormerName();
    } });
  }
  if ((props.assignableTenants?.length ?? 0) > 0 && !showAssignableTenants.value) {
    actions.push({ key: 'assignable-tenants', label: $t('Leisti kitiems padaliniams skirti atstovus'), icon: Users, run: () => {
      void fillSpotlight.dismiss();
      void revealAssignableTenants();
    } });
  }

  return actions;
});
</script>
